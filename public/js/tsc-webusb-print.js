/**
 * TSC TE244 Direct WebUSB TSPL Print Helper
 * Sends raw TSPL commands directly to a USB-connected TSC TE244 printer
 * without opening Chrome's Print Preview dialog.
 */
(function (global) {
    'use strict';

    const TSC_VENDOR_ID = 0x1203; // TSC Auto ID Technology Co., Ltd.
    let cachedDevice = null;

    function encodeAscii(str) {
        const encoder = new TextEncoder();
        return encoder.encode(str);
    }

    function sanitizeTsplText(str) {
        return String(str || '').replace(/"/g, "'").replace(/[\r\n]+/g, ' ').trim();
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

    /**
     * Build TSPL commands for 1-column or 2-column (dual roll) labels.
     * @param {Array<{code: string, subtitle?: string, title?: string, meta?: string}>} labels
     * @param {Object} cfg
     */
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
        const col2OffsetDots = Math.round((widthMm + gapMm) * 8) + rightShiftDots; // 203 DPI ~ 8 dots/mm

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
        const tspl = buildTspl(labels, cfg || {});
        await sendTspl(tspl);
    }

    global.TscWebUsb = {
        getPrinterDevice,
        sendTspl,
        buildTspl,
        printLabels
    };
})(window);
