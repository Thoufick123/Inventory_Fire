<?php
$qrCodeVal = (string)($asset['barcode_qr'] ?: $asset['asset_code']);
$qrPayload = Asset::getQrPayload($asset);
$concernObj = function_exists('currentConcern') ? currentConcern() : null;
$companyTitle = 'GRM APPARELS';
if (!empty($concernObj['name']) && strtoupper(trim((string)($concernObj['code'] ?? ''))) !== 'ADMIN') {
    $companyTitle = strtoupper(trim((string)$concernObj['name']));
}
$brandTitle = strtoupper(trim((string)($asset['brand'] ?? '')));
$assetTitle = strtoupper(trim((string)($asset['name'] ?? '')));
$locParts = array_filter([
    trim((string)($asset['location_type'] ?? '')),
    trim((string)($asset['floor_area'] ?? '')),
]);
$locLine = $locParts ? implode(' / ', $locParts) : 'Standard';
$costVal = (float)($asset['purchase_cost'] ?? 0);
$statusLabel = trim((string)($asset['status'] ?? 'IN_USE'));
$assetLabelConfigKey = 'grm_asset_label_config_v1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asset Sticker - <?= e($asset['asset_code']) ?></title>
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/bootstrap-icons.min.css') ?>">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            padding: 28px 16px;
        }
        .asset-print-workspace { display:grid; grid-template-columns:minmax(0,1fr) 310px; gap:24px; max-width:1100px; margin:0 auto; align-items:start; }
        .asset-label-settings { grid-column:2; grid-row:1; width:100%; margin:0; }
        .asset-label-card {
            grid-column:1;
            grid-row:1;
            width: 58mm;
            min-height: 32mm;
            margin: 0 auto;
            border-radius: 2mm;
            overflow: hidden;
            background: #fff;
            box-sizing: border-box;
        }
        @media (max-width: 700px) {
            .asset-print-workspace { grid-template-columns:1fr; gap:14px; }
            .asset-label-settings { grid-column:1; grid-row:1; }
            .asset-label-card { grid-column:1; grid-row:2; }
        }
        .asset-label-card .card-body { position: relative; padding: 0 !important; }
        .asset-label-content { position: absolute; inset: 0; }
        .asset-label-company { position: absolute; top: 1.5mm; left: 2mm; right: 2mm; z-index: 1; }
        .asset-label-qr { position: absolute; min-width: 0; text-align: center; }
        .asset-label-qr #qrcode { max-width: 100%; height: auto !important; aspect-ratio: 1; padding: 1mm !important; border: 0 !important; }
        .asset-label-qr #qrcode canvas, .asset-label-qr #qrcode img { width: 100% !important; height: 100% !important; image-rendering: pixelated; }
        .asset-label-code { font: bold 7pt monospace; overflow-wrap: anywhere; line-height: 1.1; margin-top: 1mm; }
        .asset-label-details { position: absolute; min-width: 0; font-size: 7.5pt; line-height: 1.18; overflow-wrap: anywhere; }
        .asset-label-details > div { margin-bottom: 1mm; }
        @media print {
            .no-print { display: none !important; }
            @page { margin: 0; }
            body { background: #fff; padding: 0; margin: 0; }
            .asset-print-workspace { display:block; margin:0; }
            .asset-label-card {
                width: var(--asset-label-width, 58mm) !important;
                height: var(--asset-label-height, 32mm) !important;
                min-height: 0 !important;
                box-shadow: none !important;
                border: 0 !important;
                border-radius: 0 !important;
                margin: 0;
            }
            .asset-label-company { font-size: 7pt !important; }
        }
    </style>
</head>
<body>
    <main class="asset-print-workspace">
    <div class="asset-label-settings card shadow-sm no-print p-3">
        <div class="fw-semibold small mb-2">Asset sticker QR settings</div>
        <div class="d-flex gap-2 align-items-end">
            <label class="small flex-fill">Width (mm)<input id="assetLabelWidth" class="form-control form-control-sm" type="number" min="25" max="100" value="58"></label>
            <label class="small flex-fill">Height (mm)<input id="assetLabelHeight" class="form-control form-control-sm" type="number" min="18" max="80" value="32"></label>
            <label class="small flex-fill">QR size<input id="assetQrSize" class="form-control form-control-sm" type="number" min="2" max="8" value="4"></label>
        </div>
        <div class="d-flex gap-2 align-items-end mt-2">
            <label class="small flex-fill">QR left (mm)<input id="assetQrLeft" class="form-control form-control-sm" type="number" min="0" max="50" step="0.5" value="1.5"></label>
            <label class="small flex-fill">QR top (mm)<input id="assetQrTop" class="form-control form-control-sm" type="number" min="0" max="50" step="0.5" value="9"></label>
        </div>
        <div class="d-flex gap-2 align-items-end mt-2">
            <label class="small flex-fill">Details left (mm)<input id="assetTextLeft" class="form-control form-control-sm" type="number" min="5" max="90" step="0.5" value="23"></label>
            <label class="small flex-fill">Details top (mm)<input id="assetTextTop" class="form-control form-control-sm" type="number" min="0" max="70" step="0.5" value="9"></label>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary mt-2 align-self-start" onclick="saveAssetLabelConfig()">Save sticker settings</button>
        <div class="btn-group btn-group-sm mt-2 align-self-start" role="group" aria-label="Sticker print actions">
            <button type="button" class="btn btn-primary" onclick="printAssetLabelDirect()"><i class="bi bi-printer me-1"></i>Print sticker</button>
            <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Browser print</button>
            <button type="button" class="btn btn-outline-secondary" onclick="window.close()">Close</button>
        </div>
    </div>
    <div class="card border border-light-subtle shadow-sm asset-label-card" id="assetLabelCard">
        <div class="card-body">
                <div class="asset-label-company text-center fw-bold text-secondary text-uppercase text-truncate pb-1 border-bottom" style="font-size: 11.5px; letter-spacing: 0.5px;">
                    <?= e($companyTitle) ?>
                </div>
                <div class="asset-label-content py-1">
                    <div class="asset-label-qr">
                        <div id="qrcode" class="bg-white" style="display: flex; align-items: center; justify-content: center;"></div>
                        <div class="asset-label-code text-dark"><?= e($qrCodeVal) ?></div>
                    </div>
                    <div class="asset-label-details text-start">
                        <?php if ($brandTitle !== ''): ?>
                            <div class="fw-bolder text-uppercase" style="letter-spacing: 0.2px; color: #881337;">
                                <?= e($brandTitle) ?>
                            </div>
                        <?php endif; ?>
                        <div class="fw-semibold text-dark">
                            <?= e($assetTitle) ?>
                        </div>
                        <div class="fw-semibold text-dark">
                            <?= e($locLine) ?>
                        </div>
                        <?php if ($costVal > 0): ?>
                            <div class="fw-bold" style="color: #15803d;">
                                Cost: <?= formatCurrency($costVal) ?>
                            </div>
                        <?php endif; ?>
                    </div>
        </div>
    </div>
    </main>

    <script src="<?= asset('js/qrcode.min.js') ?>"></script>
    <script>
    if (typeof QRCode === 'undefined') {
        document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>');
    }
    </script>
    <script>
    var ASSET_LABEL_CONFIG_KEY = <?= json_encode($assetLabelConfigKey) ?>;
    function getAssetLabelConfig() {
        var defaults = { widthMm: 62, heightMm: 50, qrSize: 5, qrLeftMm: 1.5, qrTopMm: 9, textLeftMm: 23, textTopMm: 9 };
        try { return Object.assign(defaults, JSON.parse(localStorage.getItem(ASSET_LABEL_CONFIG_KEY) || '{}')); }
        catch (e) { return defaults; }
    }
    function saveAssetLabelConfig() {
        var cfg = {
            widthMm: Math.max(25, Math.min(100, Number(document.getElementById('assetLabelWidth').value) || 58)),
            heightMm: Math.max(18, Math.min(80, Number(document.getElementById('assetLabelHeight').value) || 32)),
            qrSize: Math.max(2, Math.min(8, Number(document.getElementById('assetQrSize').value) || 5)),
            qrLeftMm: Math.max(0, Number(document.getElementById('assetQrLeft').value) || 0),
            qrTopMm: Math.max(0, Number(document.getElementById('assetQrTop').value) || 0),
            textLeftMm: Math.max(5, Number(document.getElementById('assetTextLeft').value) || 5),
            textTopMm: Math.max(0, Number(document.getElementById('assetTextTop').value) || 0)
        };
        localStorage.setItem(ASSET_LABEL_CONFIG_KEY, JSON.stringify(cfg));
        applyAssetLabelConfig();
        var btn = document.querySelector('.asset-label-settings button');
        if (btn) { var old = btn.textContent; btn.textContent = 'Saved'; setTimeout(function(){ btn.textContent = old; }, 1000); }
    }
    function applyAssetLabelConfig() {
        var cfg = getAssetLabelConfig();
        var card = document.getElementById('assetLabelCard');
        if (card) {
            card.style.setProperty('--asset-label-width', cfg.widthMm + 'mm');
            card.style.setProperty('--asset-label-height', cfg.heightMm + 'mm');
            card.style.width = cfg.widthMm + 'mm';
            card.style.height = cfg.heightMm + 'mm';
        }
        ['assetLabelWidth','assetLabelHeight','assetQrSize','assetQrLeft','assetQrTop','assetTextLeft','assetTextTop'].forEach(function(id, i) {
            var input = document.getElementById(id);
            if (input && document.activeElement !== input) input.value = [cfg.widthMm, cfg.heightMm, cfg.qrSize,cfg.qrLeftMm,cfg.qrTopMm,cfg.textLeftMm,cfg.textTopMm][i];
        });
        var qrBox = document.getElementById('qrcode');
        var qrWrap = document.querySelector('.asset-label-qr');
        var details = document.querySelector('.asset-label-details');
        if (qrWrap) { qrWrap.style.left = cfg.qrLeftMm + 'mm'; qrWrap.style.top = cfg.qrTopMm + 'mm'; }
        if (details) { details.style.left = cfg.textLeftMm + 'mm'; details.style.top = cfg.textTopMm + 'mm'; details.style.right = '2mm'; }
        if (qrBox && typeof QRCode !== 'undefined') {
            qrBox.innerHTML = '';
            var qrPx = Math.round(Math.min(cfg.heightMm * 2.3, cfg.widthMm * 0.34) * 3.78);
            var qrMm = Math.min(cfg.heightMm - 10, cfg.qrSize * 3.5);
            qrBox.style.width = qrMm + 'mm';
            qrBox.style.margin = '0 auto';
            new QRCode(qrBox, { text: <?= json_encode($qrPayload, JSON_UNESCAPED_SLASHES) ?>, width: qrPx, height: qrPx, colorDark: '#111827', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.H });
            qrBox.querySelectorAll('img').forEach(function(im) { im.style.setProperty('display', 'none', 'important'); });
        } else if (qrBox) {
            qrBox.textContent = 'QR library unavailable';
        }
    }
    function printAssetLabelDirect() {
        if (!window.TscWebUsb || typeof window.TscWebUsb.printDirect !== 'function') {
            alert('The direct label printer is unavailable. Use Browser to print this sticker.');
            return;
        }
        var printer = window.TscWebUsb;
        var assetCfg = getAssetLabelConfig();
        var config = {
            widthMm: assetCfg.widthMm, heightMm: assetCfg.heightMm, columns: 1, gapMm: 0,
            qrX: Math.round(assetCfg.qrLeftMm * 8), qrY: Math.round(assetCfg.qrTopMm * 8), qrSize: assetCfg.qrSize, subX: Math.round(assetCfg.qrLeftMm * 8),
            subY: Math.round((assetCfg.qrTopMm + assetCfg.qrSize * 1.5 + 1) * 8),
            textX: Math.round(assetCfg.textLeftMm * 8), fontSize: '1',
            headerY: 8, titleY: Math.round(assetCfg.textTopMm * 8), varY: Math.round((assetCfg.textTopMm + 4) * 8), dateY: -1, mrpY: -1, spY: Math.round((assetCfg.textTopMm + 11) * 8)
        };
        var singleLabel = {
            code: <?= json_encode((string)($qrPayload ?? '')) ?>,
            subtitle: <?= json_encode((string)($qrCodeVal ?? '')) ?>,
            concern: <?= json_encode((string)($companyTitle ?? '')) ?>,
            brand: <?= json_encode((string)($brandTitle ?? '')) ?>,
            productName: <?= json_encode((string)($assetTitle ?? 'ASSET')) ?>,
            attributes: <?= json_encode((string)($locLine ?? '')) ?>,
            sellingPrice: <?= json_encode(($costVal ?? 0) > 0 ? ('Cost: Rs.' . number_format((float)$costVal, 0)) : '') ?>
        };
        var copies = <?= (int)max(1, $qrCount ?? 1) ?>;
        var labels = [];
        for (var i = 0; i < copies; i++) { labels.push(singleLabel); }
        printer.printDirect(labels, config).then(function(ok) {
            if (ok === false) return;
        }).catch(function(error) {
            alert((error && error.message) ? error.message : 'Could not print to the label printer.');
        });
    }
    function copyAssetQr(code, btn) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(function() {
                if (btn) {
                    var orig = btn.innerHTML;
                    btn.innerHTML = '<i class="bi bi-check-lg text-success"></i>';
                    setTimeout(function() { btn.innerHTML = orig; }, 1200);
                }
            }).catch(function() {});
        }
    }
    document.addEventListener('DOMContentLoaded', applyAssetLabelConfig);
    </script>
    <script><?php readfile((defined('BASE_PATH') ? BASE_PATH : __DIR__ . '/../..') . '/public/js/tsc-webusb-print.js'); ?></script>
</body>
</html>
