/**
 * TSC TE244 QZ Tray Direct TSPL Print Manager
 * Replaces WebUSB with QZ Tray so the Windows TSC TE244 driver (usbprint.sys)
 * stays intact and raw TSPL prints directly without Chrome Print Preview.
 */
(function (global) {
    'use strict';

    const STORAGE_PRINTER_KEY = 'grm_tsc_qz_printer_name';
    const TSC_CFG_STORAGE_KEY = 'grm_tsc_label_config_v1';
    const QZ_CDN_URL = 'https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.min.js';
    let isPrinting = false;
    let qzLoadPromise = null;

    function sanitizeTsplText(str) {
        return String(str || '')
            .replace(/\u20B9/g, 'Rs.')
            .replace(/\u00B7/g, '-')
            .replace(/\u00D7/g, 'x')
            .replace(/[\u2013\u2014]/g, '-')
            .replace(/"/g, "'")
            .replace(/[\r\n]+/g, ' ')
            .replace(/[^\x20-\x7E]/g, ' ')
            .replace(/\s{2,}/g, ' ')
            .trim();
    }

    function getDefaultConfig() {
        return {
            widthMm: 40,
            heightMm: 25,
            columns: 2,
            gapMm: 2,
            col2Shift: 0,
            qrX: 12,
            qrY: 35,
            qrSize: 3,
            subX: 12,
            subY: 125,
            textX: 115,
            fontSize: 2,
            titleY: 35,
            varY: 62,
            mrpY: 90,
            spY: 118
        };
    }

    function getSavedConfig() {
        const def = getDefaultConfig();
        try {
            const raw = global.localStorage ? global.localStorage.getItem(TSC_CFG_STORAGE_KEY) : null;
            if (!raw) return def;
            return Object.assign({}, def, JSON.parse(raw));
        } catch (err) {
            return def;
        }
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

    const LOCAL_HELPER_RAW_URL = 'http://127.0.0.1:9191/print-raw';
    const TSC_VENDOR_ID = 0x1203;
    let cachedUsbDevice = null;

    async function tryLocalHelperPrint(tspl) {
        const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const timer = controller ? setTimeout(() => controller.abort(), 3000) : null;
        try {
            const resp = await fetch(LOCAL_HELPER_RAW_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tspl }),
                signal: controller ? controller.signal : undefined
            });
            const data = await resp.json().catch(() => ({}));
            if (resp.ok && data && data.success) {
                return { handled: true };
            }
            const errMsg = (data && data.message) ? data.message : ('Local Print Helper error (' + resp.status + ')');
            return { handled: true, error: new Error(errMsg) };
        } catch (err) {
            return { handled: false, error: err };
        } finally {
            if (timer) clearTimeout(timer);
        }
    }

    async function tryPairedWebUsbPrint(tspl) {
        if (!global.navigator || !global.navigator.usb) {
            return { handled: false };
        }
        try {
            let device = (cachedUsbDevice && cachedUsbDevice.opened) ? cachedUsbDevice : null;
            if (!device) {
                const paired = await global.navigator.usb.getDevices();
                device = paired.find(d => d.vendorId === TSC_VENDOR_ID) || null;
            }
            if (!device) {
                return { handled: false };
            }
            if (!device.opened) {
                await device.open();
            }
            if (device.configuration === null) {
                await device.selectConfiguration(1);
            }
            const iface = device.configuration.interfaces[0];
            await device.claimInterface(iface.interfaceNumber);
            cachedUsbDevice = device;

            const alt = iface.alternates[0];
            const outEndpoint = alt.endpoints.find(ep => ep.direction === 'out' && ep.type === 'bulk')
                || alt.endpoints.find(ep => ep.direction === 'out');
            if (!outEndpoint) {
                return { handled: true, error: new Error('No USB OUT endpoint found on TSC printer.') };
            }
            const data = new TextEncoder().encode(tspl);
            const chunkSize = 4096;
            for (let offset = 0; offset < data.length; offset += chunkSize) {
                await device.transferOut(outEndpoint.endpointNumber, data.slice(offset, offset + chunkSize));
            }
            return { handled: true };
        } catch (err) {
            return { handled: true, error: err };
        }
    }

    async function connect() {
        const qz = await loadQzScript();
        configureSecurity(qz);

        if (qz.websocket.isActive()) {
            return qz;
        }

        try {
            await qz.websocket.connect({ retries: 0, delay: 0 });
            return qz;
        } catch (err) {
            throw new Error(
                'Direct printer service is not running on this PC.\n' +
                '1. Start "printer_service/start_helper.bat" (recommended for Windows TSC TE244), OR\n' +
                '2. Start QZ Tray and try again.'
            );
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
        const mergedCfg = Object.assign({}, getSavedConfig(), cfg || {});
        const widthMm = Number(mergedCfg.widthMm || 40);
        const heightMm = Number(mergedCfg.heightMm || 25);
        const heightDots = Math.round(heightMm * 8);
        const columns = parseInt(mergedCfg.columns || 2, 10) === 2 ? 2 : 1;
        const gapMm = Number(mergedCfg.gapMm ?? 2);
        const rightShiftDots = parseInt(mergedCfg.col2Shift ?? mergedCfg.rightShiftDots ?? 0, 10);
        const qrX = parseInt(mergedCfg.qrX ?? 12, 10);
        const qrY = parseInt(mergedCfg.qrY ?? 35, 10);
        const qrSize = parseInt(mergedCfg.qrSize ?? 3, 10);
        const subX = parseInt(mergedCfg.subX ?? mergedCfg.subtitleX ?? 12, 10);
        const subY = parseInt(mergedCfg.subY ?? mergedCfg.subtitleY ?? 125, 10);
        const textX = parseInt(mergedCfg.textX ?? 115, 10);
        const font = String(mergedCfg.fontSize || '2');
        const titleY = parseInt(mergedCfg.titleY ?? 35, 10);
        const varY = parseInt(mergedCfg.varY ?? 62, 10);
        const mrpY = parseInt(mergedCfg.mrpY ?? 90, 10);
        const spY = parseInt(mergedCfg.spY ?? 118, 10);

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
                const code = sanitizeTsplText(item.code || item.qrCode);
                if (!code) continue;
                const subtitle = sanitizeTsplText(item.subtitle || item.vid || code);
                const isRollOnly = String(item.itemType || '').toUpperCase() === 'FABRIC_ROLL';

                const concernLine = sanitizeTsplText(item.concern || '');
                const brandOrTitle = sanitizeTsplText(
                    item.brand
                        ? (item.productName ? `${item.brand} ${item.productName}` : item.brand)
                        : (item.title || item.productName || '')
                );
                const attrLine = sanitizeTsplText(item.attributes || item.meta || '');
                const dateLine = sanitizeTsplText(item.dateCaption || '');
                const mrpRaw = sanitizeTsplText(item.mrp || '');
                const spRaw = sanitizeTsplText(item.sellingPrice || '');
                const hasRightText = !isRollOnly && Boolean(brandOrTitle || attrLine || dateLine || mrpRaw || spRaw);

                if (hasRightText) {
                    if (concernLine && qrY >= 24 && titleY >= 24) {
                        lines.push(`TEXT ${qrX + offsetX},8,"1",0,1,1,"${concernLine.slice(0, 28)}"`);
                    }
                    lines.push(`QRCODE ${qrX + offsetX},${qrY},M,${qrSize},A,0,"${code}"`);
                    lines.push(`TEXT ${subX + offsetX},${subY},"1",0,1,1,"${subtitle.slice(0, 16)}"`);

                    if (brandOrTitle) {
                        lines.push(`TEXT ${textX + offsetX},${titleY},"${font}",0,1,1,"${brandOrTitle.slice(0, 18)}"`);
                    }
                    if (attrLine) {
                        lines.push(`TEXT ${textX + offsetX},${varY},"${font}",0,1,1,"${attrLine.slice(0, 18)}"`);
                    }
                    if (mrpRaw) {
                        const mrpText = /^mrp/i.test(mrpRaw) ? mrpRaw : `MRP: ${mrpRaw}`;
                        lines.push(`TEXT ${textX + offsetX},${mrpY},"1",0,1,1,"${mrpText.slice(0, 22)}"`);
                    }
                    if (spRaw) {
                        const spText = /^(disc|price)/i.test(spRaw) ? spRaw : `Disc: ${spRaw}`;
                        lines.push(`TEXT ${textX + offsetX},${spY},"${font}",0,1,1,"${spText.slice(0, 18)}"`);
                    }
                    if (dateLine) {
                        const dateY = Math.min(Math.max(0, heightDots - 16), Math.max(subY, spY) + 26);
                        lines.push(`TEXT ${qrX + offsetX},${dateY},"1",0,1,1,"${dateLine.slice(0, 30)}"`);
                    }
                } else {
                    lines.push(`QRCODE ${qrX + offsetX},${qrY},M,${qrSize},A,0,"${code}"`);
                    lines.push(`TEXT ${subX + offsetX},${subY},"${font}",0,1,1,"${subtitle.slice(0, 28)}"`);
                }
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
            const resolvedCfg = cfg || getSavedConfig();
            const chunkSize = 50;
            const tsplChunks = [];
            for (let i = 0; i < labels.length; i += chunkSize) {
                tsplChunks.push(buildTspl(labels.slice(i, i + chunkSize), resolvedCfg));
            }

            // 1. Try Windows Local Print Helper Service (http://127.0.0.1:9191) first
            const localFirst = await tryLocalHelperPrint(tsplChunks[0]);
            if (localFirst.handled) {
                if (localFirst.error) throw localFirst.error;
                for (let i = 1; i < tsplChunks.length; i++) {
                    const nextRes = await tryLocalHelperPrint(tsplChunks[i]);
                    if (nextRes.error) throw nextRes.error;
                }
                return;
            }

            // 2. Try already-paired WebUSB TSC printer
            const usbFirst = await tryPairedWebUsbPrint(tsplChunks[0]);
            if (usbFirst.handled) {
                if (usbFirst.error) throw usbFirst.error;
                for (let i = 1; i < tsplChunks.length; i++) {
                    const nextRes = await tryPairedWebUsbPrint(tsplChunks[i]);
                    if (nextRes.error) throw nextRes.error;
                }
                return;
            }

            // 3. Fall back to QZ Tray (if running on localhost:8181)
            const qz = await connect();
            const printerName = await detectPrinter(qz);
            const config = qz.configs.create(printerName);
            for (const tspl of tsplChunks) {
                await qz.print(config, [{ type: 'raw', format: 'command', data: tspl }]);
            }
        } finally {
            isPrinting = false;
        }
    }

    async function printDirect(labels, cfg) {
        try {
            await printLabels(labels, cfg);
            return true;
        } catch (err) {
            alert('TSC TE244 Direct Print Error: ' + (err?.message || err));
            return false;
        }
    }

    function selectPrinter() {
        localStorage.removeItem(STORAGE_PRINTER_KEY);
        return connect().then(detectPrinter);
    }

    const api = {
        getDefaultConfig,
        getSavedConfig,
        connect,
        detectPrinter,
        selectPrinter,
        buildTspl,
        printLabels,
        printDirect
    };

    global.TscQzPrint = api;
    global.TscWebUsb = api; // Compatibility alias for existing callers
})(window);
