<?php
$qrCodeVal = (string)($asset['barcode_qr'] ?: $asset['asset_code']);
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
        .asset-label-card {
            width: 58mm;
            min-height: 32mm;
            margin: 0 auto;
            border-radius: 2mm;
            overflow: hidden;
            background: #fff;
        }
        .asset-label-content { display: grid; grid-template-columns: 30% minmax(0, 1fr); gap: 2mm; align-items: center; }
        .asset-label-qr { min-width: 0; text-align: center; }
        .asset-label-qr #qrcode { width: 100% !important; height: auto !important; aspect-ratio: 1; padding: 1mm !important; border: 0 !important; }
        .asset-label-qr #qrcode canvas, .asset-label-qr #qrcode img { width: 100% !important; height: 100% !important; image-rendering: pixelated; }
        .asset-label-code { font: bold 7pt monospace; overflow-wrap: anywhere; line-height: 1.1; margin-top: 1mm; }
        .asset-label-details { min-width: 0; font-size: 7.5pt; line-height: 1.18; overflow-wrap: anywhere; }
        .asset-label-details > div { margin-bottom: 1mm; }
        @media print {
            .no-print { display: none !important; }
            .asset-label-card > .card-header { display: none !important; }
            @page { margin: 0; }
            body { background: #fff; padding: 0; margin: 0; }
            .asset-label-card {
                width: var(--asset-label-width, 58mm) !important;
                height: var(--asset-label-height, 32mm) !important;
                min-height: 0 !important;
                box-shadow: none !important;
                border: 0 !important;
                border-radius: 0 !important;
                margin: 0;
            }
            .asset-label-card .card-body { padding: 2mm !important; }
            .asset-label-company { font-size: 7pt !important; margin-bottom: 1mm !important; }
        }
    </style>
</head>
<body>
    <div class="card border border-light-subtle shadow-sm asset-label-card" id="assetLabelCard">
        <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center gap-2">
            <span class="small fw-bold text-secondary">Asset #1 of 1</span>
            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1 fw-bold">
                <i class="bi bi-check-circle-fill me-1"></i><?= e($statusLabel) ?>
            </span>
        </div>
        <div class="card-body p-3 d-flex flex-column justify-content-between">
            <div>
                <div class="asset-label-company text-center fw-bold text-secondary text-uppercase text-truncate mb-2 pb-1 border-bottom" style="font-size: 11.5px; letter-spacing: 0.5px;">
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
            <div class="d-flex align-items-center justify-content-between gap-2 pt-2 mt-2 border-top no-print">
                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="window.close()">
                    Close
                </button>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="copyAssetQr('<?= e(addslashes($qrCodeVal)) ?>', this)" title="Copy Asset QR Code">
                        <i class="bi bi-clipboard"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="window.print()" title="Print using browser">
                        <i class="bi bi-printer"></i> Browser
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="printAssetLabelDirect()" title="Print Label on TSC printer">
                        <i class="bi bi-printer"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= asset('js/qrcode.min.js') ?>"></script>
    <script>
    if (typeof QRCode === 'undefined') {
        document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>');
    }
    </script>
    <script>
    function printAssetLabelDirect() {
        if (!window.TscWebUsb || typeof window.TscWebUsb.printDirect !== 'function') {
            alert('The direct label printer is unavailable. Use Browser to print this sticker.');
            return;
        }
        var printer = window.TscWebUsb;
        var config = printer.getSavedConfig ? printer.getSavedConfig() : {};
        config = Object.assign({}, config, { columns: 1 });
        printer.printDirect([{
            code: <?= json_encode((string)($qrCodeVal ?? '')) ?>,
            subtitle: <?= json_encode((string)($qrCodeVal ?? '')) ?>,
            concern: <?= json_encode((string)($companyTitle ?? '')) ?>,
            brand: <?= json_encode((string)($brandTitle ?? '')) ?>,
            productName: <?= json_encode((string)($assetTitle ?? 'ASSET')) ?>,
            attributes: <?= json_encode((string)($locLine ?? '')) ?>,
            sellingPrice: <?= json_encode(($costVal ?? 0) > 0 ? ('Rs.' . number_format((float)$costVal, 0)) : '') ?>
        }], config).then(function(ok) {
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
    document.addEventListener('DOMContentLoaded', function() {
        var card = document.getElementById('assetLabelCard');
        var cfg = window.TscWebUsb && window.TscWebUsb.getSavedConfig ? window.TscWebUsb.getSavedConfig() : {};
        if (card) {
            var widthMm = Math.max(25, Number(cfg.widthMm) || 58);
            var heightMm = Math.max(18, Number(cfg.heightMm) || 32);
            card.style.setProperty('--asset-label-width', widthMm + 'mm');
            card.style.setProperty('--asset-label-height', heightMm + 'mm');
            card.style.width = widthMm + 'mm';
            card.style.height = heightMm + 'mm';
        }
        var qrBox = document.getElementById('qrcode');
        if (qrBox && typeof QRCode !== 'undefined') {
            qrBox.innerHTML = '';
            var qrSize = Math.max(48, Math.min(140, Math.round((Number(cfg.qrSize) || 3) * 22)));
            new QRCode(qrBox, {
                text: "<?= addslashes($qrCodeVal) ?>",
                width: qrSize,
                height: qrSize,
                colorDark: "#111827",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.M
            });
            qrBox.querySelectorAll('img').forEach(function(im) {
                im.style.setProperty('display', 'none', 'important');
            });
        }
    });
    </script>
    <script><?php readfile((defined('BASE_PATH') ? BASE_PATH : __DIR__ . '/../..') . '/public/js/tsc-webusb-print.js'); ?></script>
</body>
</html>
