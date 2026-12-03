/**
 * TSC TE244 QZ Tray Direct TSPL Print Manager
 * Replaces WebUSB with QZ Tray so the Windows TSC TE244 driver (usbprint.sys)
 * stays intact and raw TSPL prints directly without Chrome Print Preview.
 */
(function (global) {
    'use strict';

    const STORAGE_PRINTER_KEY = 'grm_tsc_qz_printer_name';
    const TSC_CFG_STORAGE_KEY = 'grm_tsc_label_config_v2';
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
            widthMm: 41,
            heightMm: 24,
            columns: 2,
            gapMm: 2,
            col2Shift: 0,
            qrX: 16,
            qrY: 34,
            qrSize: 3,
            subX: 16,
            subY: 128,
            textX: 116,
            fontSize: 2,
            titleY: 34,
            varY: 58,
            mrpY: 100,
            spY: 120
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

    function formatCompactTsplDate(dateStr) {
        const clean = sanitizeTsplText(dateStr);
        if (!clean) return '';
        const purMatch = clean.match(/Pur:\s*(\d{2})\/(\d{4})/i);
        const expMatch = clean.match(/Exp:\s*(\d{2})\/(\d{4})/i);
        if (purMatch && expMatch) {
            return `P:${purMatch[1]}/${purMatch[2].slice(2)} E:${expMatch[1]}/${expMatch[2].slice(2)}`;
        }
        return clean;
    }

    function fitTsplText(text, availDots, preferredFont) {
        const str = sanitizeTsplText(text);
        if (!str) return null;
        const charDots = { '1': 9, '2': 14, '3': 18, '4': 26 };
        const pFont = String(preferredFont || '2');
        const pWidth = charDots[pFont] || 14;
        if (str.length * pWidth <= availDots) {
            return { font: pFont, text: str };
        }
        if (pFont !== '1' && str.length * charDots['1'] <= availDots) {
            return { font: '1', text: str };
        }
        const useFont = pFont !== '1' ? '1' : pFont;
        const maxChars = Math.max(6, Math.floor(availDots / (charDots[useFont] || 9)));
        return { font: useFont, text: str.slice(0, maxChars) };
    }

    function buildTspl(labels, cfg) {
        const mergedCfg = Object.assign({}, getSavedConfig(), cfg || {});
        const widthMm = Number(mergedCfg.widthMm || 41);
        const heightMm = Number(mergedCfg.heightMm || 24);
        const heightDots = Math.round(heightMm * 8);
        const colWidthDots = Math.round(widthMm * 8);
        const columns = parseInt(mergedCfg.columns || 2, 10) === 2 ? 2 : 1;
        const gapMm = Number(mergedCfg.gapMm ?? 2);
        const rightShiftDots = parseInt(mergedCfg.col2Shift ?? mergedCfg.rightShiftDots ?? 0, 10);
        const qrX = parseInt(mergedCfg.qrX ?? 16, 10);
        const qrY = parseInt(mergedCfg.qrY ?? 34, 10);
        const qrSize = parseInt(mergedCfg.qrSize ?? 3, 10);
        const subX = parseInt(mergedCfg.subX ?? mergedCfg.subtitleX ?? 16, 10);
        const subY = parseInt(mergedCfg.subY ?? mergedCfg.subtitleY ?? 128, 10);
        const textX = parseInt(mergedCfg.textX ?? 116, 10);
        const font = String(mergedCfg.fontSize || '2');
        const titleY = parseInt(mergedCfg.titleY ?? 34, 10);
        const varY = parseInt(mergedCfg.varY ?? 58, 10);
        const mrpY = parseInt(mergedCfg.mrpY ?? 100, 10);
        const spY = parseInt(mergedCfg.spY ?? 120, 10);

        const totalWidthMm = columns === 2 ? (widthMm * 2 + gapMm) : widthMm;
        const col2OffsetDots = Math.round((widthMm + gapMm) * 8) + rightShiftDots;
        const availRightDots = Math.max(84, colWidthDots - 10 - textX);
        const availSubDots = Math.max(54, textX - subX - 6);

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
                const rawSubtitle = sanitizeTsplText(item.subtitle || item.vid || code);
                const isRollOnly = String(item.itemType || '').toUpperCase() === 'FABRIC_ROLL';

                const concernLine = sanitizeTsplText(item.concern || '');
                const brandOrTitle = sanitizeTsplText(
                    item.brand
                        ? (item.productName ? `${item.brand} ${item.productName}` : item.brand)
                        : (item.title || item.productName || '')
                );
                const attrLine = sanitizeTsplText(item.attributes || item.meta || '');
                const dateLine = formatCompactTsplDate(item.dateCaption || '');
                const mrpRaw = sanitizeTsplText(item.mrp || '');
                const spRaw = sanitizeTsplText(item.sellingPrice || '');
                const hasRightText = !isRollOnly && Boolean(brandOrTitle || attrLine || dateLine || mrpRaw || spRaw);

                if (hasRightText) {
                    if (concernLine && qrY >= 30 && titleY >= 30) {
                        const hdr = fitTsplText(concernLine, colWidthDots - qrX - 10, '1');
                        if (hdr) {
                            lines.push(`TEXT ${qrX + offsetX},14,"1",0,1,1,"${hdr.text}"`);
                        }
                    }
                    lines.push(`QRCODE ${qrX + offsetX},${qrY},M,${qrSize},A,0,"${code}"`);

                    const shortSub = rawSubtitle.replace(/^(?:Pur|Exp):[^-]+\s*-\s*/i, '').trim() || code;
                    const subFit = fitTsplText(shortSub, availSubDots, '1');
                    if (subFit) {
                        lines.push(`TEXT ${subX + offsetX},${subY},"1",0,1,1,"${subFit.text}"`);
                    }

                    if (brandOrTitle) {
                        const tFit = fitTsplText(brandOrTitle, availRightDots, font);
                        if (tFit) {
                            lines.push(`TEXT ${textX + offsetX},${titleY},"${tFit.font}",0,1,1,"${tFit.text}"`);
                        }
                    }
                    if (attrLine) {
                        const aFit = fitTsplText(attrLine, availRightDots, font);
                        if (aFit) {
                            lines.push(`TEXT ${textX + offsetX},${varY},"${aFit.font}",0,1,1,"${aFit.text}"`);
                        }
                    }
                    if (dateLine) {
                        const dFit = fitTsplText(dateLine, availRightDots, '1');
                        if (dFit) {
                            const gapBetweenVarMrp = mrpY - varY;
                            const dateY = gapBetweenVarMrp >= 34
                                ? (varY + 24)
                                : Math.min(heightDots - 16, Math.max(subY, spY) + 22);
                            lines.push(`TEXT ${textX + offsetX},${dateY},"1",0,1,1,"${dFit.text}"`);
                        }
                    }
                    if (mrpRaw) {
                        const mrpText = /^mrp/i.test(mrpRaw) ? mrpRaw : `MRP: ${mrpRaw}`;
                        const mFit = fitTsplText(mrpText, availRightDots, '1');
                        if (mFit) {
                            lines.push(`TEXT ${textX + offsetX},${mrpY},"1",0,1,1,"${mFit.text}"`);
                        }
                    }
                    if (spRaw) {
                        const spText = /^(disc|price)/i.test(spRaw) ? spRaw : `Disc: ${spRaw}`;
                        const sFit = fitTsplText(spText, availRightDots, font);
                        if (sFit) {
                            lines.push(`TEXT ${textX + offsetX},${spY},"${sFit.font}",0,1,1,"${sFit.text}"`);
                        }
                    }
                } else {
                    lines.push(`QRCODE ${qrX + offsetX},${qrY},M,${qrSize},A,0,"${code}"`);
                    const rollFit = fitTsplText(rawSubtitle, colWidthDots - subX - 10, font);
                    if (rollFit) {
                        lines.push(`TEXT ${subX + offsetX},${subY},"${rollFit.font}",0,1,1,"${rollFit.text}"`);
                    }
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
