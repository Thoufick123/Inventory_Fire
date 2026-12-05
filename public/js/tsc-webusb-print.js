/**
 * TSC TE244 Direct WebUSB TSPL Print Helper
 * Sends raw TSPL commands directly to a USB-connected TSC TE244 printer
 * without opening Chrome's Print Preview dialog.
 */
(function (global) {
    'use strict';

    const TSC_VENDOR_ID = 0x1203; // TSC Auto ID Technology Co., Ltd.
    let cachedDevice = null;

    const TSC_CFG_STORAGE_KEY = 'grm_tsc_label_config_v2';

    function encodeAscii(str) {
        const encoder = new TextEncoder();
        return encoder.encode(str);
    }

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
            headerY: 14,
            titleY: 34,
            varY: 58,
            dateY: 82,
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

    async function getPrinterDevice() {
        if (!navigator.usb) {
            throw new Error('WebUSB is not supported in this browser. Please use Chrome or Edge over HTTPS / localhost.');
        }

        if (cachedDevice && cachedDevice.opened) {
            return cachedDevice;
        }

        const paired = await navigator.usb.getDevices();
        let device = paired.find(d => d.vendorId === TSC_VENDOR_ID) || paired[0] || null;

        if (!device) {
            device = await navigator.usb.requestDevice({
                filters: [{ vendorId: TSC_VENDOR_ID }]
            });
        }

        if (!device.opened) {
            await device.open();
        }
        if (device.configuration === null) {
            await device.selectConfiguration(1);
        }

        const iface = device.configuration.interfaces[0];
        await device.claimInterface(iface.interfaceNumber);

        cachedDevice = device;
        return device;
    }

    async function sendTspl(tspl) {
        const device = await getPrinterDevice();
        const iface = device.configuration.interfaces[0];
        const alt = iface.alternates[0];
        const outEndpoint = alt.endpoints.find(ep => ep.direction === 'out' && ep.type === 'bulk')
            || alt.endpoints.find(ep => ep.direction === 'out');

        if (!outEndpoint) {
            throw new Error('No USB OUT endpoint found on the TSC TE244 printer.');
        }

        const data = encodeAscii(tspl);
        const chunkSize = 4096;
        for (let offset = 0; offset < data.length; offset += chunkSize) {
            const chunk = data.slice(offset, offset + chunkSize);
            await device.transferOut(outEndpoint.endpointNumber, chunk);
        }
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

    /**
     * Build TSPL commands for 1-column or 2-column (dual roll) labels.
     * @param {Array<{code: string, subtitle?: string, concern?: string, brand?: string, productName?: string, title?: string, attributes?: string, dateCaption?: string, mrp?: string, sellingPrice?: string, itemType?: string}>} labels
     * @param {Object} cfg
     */
    function buildTspl(labels, cfg) {
        const mergedCfg = Object.assign({}, getSavedConfig(), cfg || {});
        const widthMm = Number(mergedCfg.widthMm || 41);
        const heightMm = Number(mergedCfg.heightMm || 24);
        const heightDots = Math.round(heightMm * 8);
        const colWidthDots = Math.round(widthMm * 8);
        const columns = Math.max(1, Math.min(4, parseInt(mergedCfg.columns || 2, 10) || 1));
        const gapMm = Number(mergedCfg.gapMm ?? 2);
        const rightShiftDots = parseInt(mergedCfg.col2Shift ?? mergedCfg.rightShiftDots ?? 0, 10);
        const columnYShiftDots = parseInt(mergedCfg.col2YShift ?? 0, 10);
        const qrX = parseInt(mergedCfg.qrX ?? 16, 10);
        const qrY = parseInt(mergedCfg.qrY ?? 34, 10);
        const qrSize = parseInt(mergedCfg.qrSize ?? 3, 10);
        const subX = parseInt(mergedCfg.subX ?? mergedCfg.subtitleX ?? 16, 10);
        const subY = parseInt(mergedCfg.subY ?? mergedCfg.subtitleY ?? 128, 10);
        const textX = parseInt(mergedCfg.textX ?? 116, 10);
        const font = String(mergedCfg.fontSize || '2');
        const headerY = parseInt(mergedCfg.headerY ?? 14, 10);
        const titleY = parseInt(mergedCfg.titleY ?? 34, 10);
        const varY = parseInt(mergedCfg.varY ?? 58, 10);
        const dateY = parseInt(mergedCfg.dateY ?? 82, 10);
        const mrpY = parseInt(mergedCfg.mrpY ?? 100, 10);
        const spY = parseInt(mergedCfg.spY ?? 120, 10);

        const totalWidthMm = widthMm * columns + gapMm * (columns - 1);
        const columnOffsetDots = Math.round((widthMm + gapMm) * 8); // 203 DPI ~ 8 dots/mm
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

                const offsetX = c * columnOffsetDots + (c > 0 ? rightShiftDots : 0);
                const offsetY = c > 0 ? columnYShiftDots : 0;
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
                    if (concernLine && headerY >= 0) {
                        const hdr = fitTsplText(concernLine, colWidthDots - qrX - 10, '1');
                        if (hdr) {
                            lines.push(`TEXT ${qrX + offsetX},${headerY + offsetY},"1",0,1,1,"${hdr.text}"`);
                        }
                    }
                    lines.push(`QRCODE ${qrX + offsetX},${qrY + offsetY},M,${qrSize},A,0,"${code}"`);

                    const shortSub = rawSubtitle.replace(/^(?:Pur|Exp):[^-]+\s*-\s*/i, '').trim() || code;
                    const subFit = fitTsplText(shortSub, availSubDots, '1');
                    if (subFit) {
                        lines.push(`TEXT ${subX + offsetX},${subY + offsetY},"1",0,1,1,"${subFit.text}"`);
                    }

                    if (brandOrTitle) {
                        const tFit = fitTsplText(brandOrTitle, availRightDots, font);
                        if (tFit) {
                            lines.push(`TEXT ${textX + offsetX},${titleY + offsetY},"${tFit.font}",0,1,1,"${tFit.text}"`);
                        }
                    }
                    if (attrLine) {
                        const aFit = fitTsplText(attrLine, availRightDots, font);
                        if (aFit) {
                            lines.push(`TEXT ${textX + offsetX},${varY + offsetY},"${aFit.font}",0,1,1,"${aFit.text}"`);
                        }
                    }
                    if (dateLine) {
                        const dFit = fitTsplText(dateLine, availRightDots, '1');
                        if (dFit) {
                            lines.push(`TEXT ${textX + offsetX},${dateY + offsetY},"1",0,1,1,"${dFit.text}"`);
                        }
                    }
                    if (mrpRaw) {
                        const mrpText = /^mrp/i.test(mrpRaw) ? mrpRaw : `MRP: ${mrpRaw}`;
                        const mFit = fitTsplText(mrpText, availRightDots, '1');
                        if (mFit) {
                            lines.push(`TEXT ${textX + offsetX},${mrpY + offsetY},"1",0,1,1,"${mFit.text}"`);
                        }
                    }
                    if (spRaw) {
                        const spText = /^(disc|price|cost)/i.test(spRaw) ? spRaw : `Disc: ${spRaw}`;
                        const sFit = fitTsplText(spText, availRightDots, font);
                        if (sFit) {
                            lines.push(`TEXT ${textX + offsetX},${spY + offsetY},"${sFit.font}",0,1,1,"${sFit.text}"`);
                        }
                    }
                } else {
                    lines.push(`QRCODE ${qrX + offsetX},${qrY + offsetY},M,${qrSize},A,0,"${code}"`);
                    const rollFit = fitTsplText(rawSubtitle, colWidthDots - subX - 10, font);
                    if (rollFit) {
                        lines.push(`TEXT ${subX + offsetX},${subY + offsetY},"${rollFit.font}",0,1,1,"${rollFit.text}"`);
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
        const tspl = buildTspl(labels, cfg || getSavedConfig());
        await sendTspl(tspl);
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

    global.TscWebUsb = {
        getDefaultConfig,
        getSavedConfig,
        getPrinterDevice,
        sendTspl,
        buildTspl,
        printLabels,
        printDirect
    };
})(window);
