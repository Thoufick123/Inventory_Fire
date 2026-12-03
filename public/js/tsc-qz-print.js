/**
 * TSC TE244 QZ Tray Direct TSPL Print Manager
 * Replaces WebUSB with QZ Tray so the Windows TSC TE244 driver (usbprint.sys)
 * stays intact and raw TSPL prints directly without Chrome Print Preview.
 */
(function (global) {
    'use strict';

    const STORAGE_PRINTER_KEY = 'grm_tsc_qz_printer_name';
    const QZ_CDN_URL = 'https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.min.js';
    let isPrinting = false;
    let qzLoadPromise = null;

    function sanitizeTsplText(str) {
        return String(str || '').replace(/"/g, "'").replace(/[\r\n]+/g, ' ').trim();
    }

    function loadQzScript() {
        if (global.qz) return Promise.resolve(global.qz);
        if (qzLoadPromise) return qzLoadPromise;

        qzLoadPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = QZ_CDN_URL;
            script.async = true;
            script.onload = () => {
                if (global.qz) resolve(global.qz);
                else reject(new Error('QZ Tray script loaded but window.qz is unavailable.'));
            };
            script.onerror = () => reject(new Error('Failed to load QZ Tray client library. Check internet connection.'));
            document.head.appendChild(script);
        });
        return qzLoadPromise;
    }

    function configureSecurity(qz) {
        if (qz._grmSecurityConfigured) return;
        qz._grmSecurityConfigured = true;

        // Certificate & signature endpoints for HTTPS production (no private keys in frontend)
        if (global.QZ_CERT_URL) {
            qz.security.setCertificatePromise(function (resolve, reject) {
                fetch(global.QZ_CERT_URL, { cache: 'no-store' })
                    .then(r => r.ok ? r.text() : Promise.reject(new Error('Certificate fetch failed')))
                    .then(resolve)
                    .catch(reject);
            });
        }
        if (global.QZ_SIGN_URL) {
            qz.security.setSignatureAlgorithm('SHA512');
            qz.security.setSignaturePromise(function (toSign) {
                return function (resolve, reject) {
                    fetch(global.QZ_SIGN_URL, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ request: toSign })
                    })
                        .then(r => r.ok ? r.text() : Promise.reject(new Error('Signature request failed')))
                        .then(resolve)
                        .catch(reject);
                };
            });
        }
    }

    async function connect() {
        const qz = await loadQzScript();
        configureSecurity(qz);

        if (qz.websocket.isActive()) {
            return qz;
        }

        try {
            await qz.websocket.connect({ retries: 2, delay: 1 });
            return qz;
        } catch (err) {
            throw new Error('QZ Tray is not running on this PC. Please start QZ Tray and try again.');
        }
    }

    async function detectPrinter(qz) {
        const saved = localStorage.getItem(STORAGE_PRINTER_KEY);
        const printers = await qz.printers.find();
        if (!printers || !printers.length) {
            throw new Error('No printers found in Windows. Please check your TSC TE244 USB connection.');
        }

        if (saved && printers.includes(saved)) {
            return saved;
        }

        const tscMatch = printers.find(p => /tsc|te244/i.test(p));
        if (tscMatch) {
            localStorage.setItem(STORAGE_PRINTER_KEY, tscMatch);
            return tscMatch;
        }

        if (printers.length === 1) {
            localStorage.setItem(STORAGE_PRINTER_KEY, printers[0]);
            return printers[0];
        }

        const listText = printers.map((p, i) => `${i + 1}. ${p}`).join('\n');
        const choice = global.prompt(`Select your TSC TE244 printer (enter number 1-${printers.length}):\n\n${listText}`, '1');
        const idx = parseInt(choice || '', 10) - 1;
        if (isNaN(idx) || idx < 0 || idx >= printers.length) {
            throw new Error('Printer selection cancelled.');
        }
        localStorage.setItem(STORAGE_PRINTER_KEY, printers[idx]);
        return printers[idx];
    }

    function buildTspl(labels, cfg) {
        const widthMm = Number(cfg.widthMm || 40);
        const heightMm = Number(cfg.heightMm || 25);
        const columns = parseInt(cfg.columns || 2, 10) === 2 ? 2 : 1;
        const gapMm = Number(cfg.gapMm ?? 2);
        const rightShiftDots = parseInt(cfg.rightShiftDots || 0, 10);
        const qrX = parseInt(cfg.qrX || 12, 10);
        const qrY = parseInt(cfg.qrY || 35, 10);
        const qrSize = parseInt(cfg.qrSize || 3, 10);
        const subX = parseInt(cfg.subtitleX || 12, 10);
        const subY = parseInt(cfg.subtitleY || 125, 10);
        const font = String(cfg.fontSize || '2');

        const totalWidthMm = columns === 2 ? (widthMm * 2 + gapMm) : widthMm;
        const col2OffsetDots = Math.round((widthMm + gapMm) * 8) + rightShiftDots;

        const lines = [
            `SIZE ${totalWidthMm} mm, ${heightMm} mm`,
            `GAP ${gapMm} mm, 0 mm`,
            `DIRECTION 1`,
            `REFERENCE 0,0`,
            `SET TEAR ON`
        ];

        for (let i = 0; i < labels.length; i += columns) {
            lines.push('CLS');
            for (let c = 0; c < columns; c++) {
                const item = labels[i + c];
                if (!item) continue;

                const offsetX = c === 1 ? col2OffsetDots : 0;
                const code = sanitizeTsplText(item.code);
                const subtitle = sanitizeTsplText(item.subtitle || item.code);

                lines.push(`QRCODE ${qrX + offsetX},${qrY},M,${qrSize},A,0,"${code}"`);
                lines.push(`TEXT ${subX + offsetX},${subY},"${font}",0,1,1,"${subtitle}"`);
            }
            lines.push('PRINT 1,1');
        }

        return lines.join('\r\n') + '\r\n';
    }

    async function printLabels(labels, cfg) {
        if (!labels || !labels.length) {
            throw new Error('No labels to print.');
        }
        if (isPrinting) {
            throw new Error('A print job is already in progress. Please wait.');
        }

        isPrinting = true;
        try {
            const qz = await connect();
            const printerName = await detectPrinter(qz);
            const config = qz.configs.create(printerName);

            // Sequential chunked printing for large batches (50 labels per chunk)
            const chunkSize = 50;
            for (let i = 0; i < labels.length; i += chunkSize) {
                const chunk = labels.slice(i, i + chunkSize);
                const tspl = buildTspl(chunk, cfg || {});
                await qz.print(config, [{ type: 'raw', format: 'command', data: tspl }]);
            }
        } finally {
            isPrinting = false;
        }
    }

    function selectPrinter() {
        localStorage.removeItem(STORAGE_PRINTER_KEY);
        return connect().then(detectPrinter);
    }

    const api = {
        connect,
        detectPrinter,
        selectPrinter,
        buildTspl,
        printLabels
    };

    global.TscQzPrint = api;
    global.TscWebUsb = api; // Compatibility alias for existing callers
})(window);
