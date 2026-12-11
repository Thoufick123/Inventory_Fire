<?php
$qrItems = [];
$concernObj = function_exists('currentConcern') ? currentConcern() : null;
$companyTitle = 'GRM APPARELS';
if (!empty($concernObj['name']) && strtoupper(trim((string)($concernObj['code'] ?? ''))) !== 'ADMIN') {
    $companyTitle = strtoupper(trim((string)$concernObj['name']));
}
foreach ($assets as $asset) {
    $location = array_filter([trim((string)($asset['location_type'] ?? '')), trim((string)($asset['floor_area'] ?? ''))]);
    $copies = max(1, (int)($asset['qr_count'] ?? 1));
    $itemData = [
        'code' => (string)($asset['barcode_qr'] ?: $asset['asset_code']),
        'payload' => Asset::getQrPayload($asset),
        'variantId' => ($asset['qr_type'] ?? '') === 'VARIANT_ID' ? (string)$asset['barcode_qr'] : '',
        'assetCode' => (string)$asset['asset_code'],
        'company' => $companyTitle,
        'brand' => strtoupper(trim((string)($asset['brand'] ?? ''))),
        'name' => strtoupper(trim((string)($asset['name'] ?? ''))),
        'location' => $location ? implode(' / ', $location) : 'Standard',
        'cost' => (float)($asset['purchase_cost'] ?? 0),
    ];
    for ($copyIdx = 0; $copyIdx < $copies; $copyIdx++) {
        $qrItems[] = $itemData;
    }
}
$assetLabelConfigKey = 'grm_asset_label_config_v1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Asset QR Stickers</title>
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/bootstrap-icons.min.css') ?>">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background:#f8fafc; color:#0f172a; padding:20px; }
        .batch-workspace { display:grid; grid-template-columns:minmax(0,1fr) 320px; gap:24px; max-width:1200px; margin:0 auto; align-items:start; }
        .settings { grid-column:2; grid-row:1; width:100%; margin:0; position:sticky; top:16px; }
        .sticker-list { grid-column:1; grid-row:1; }
        .sticker-sheet { display:grid; gap:3mm; justify-content:start; align-content:start; margin:0 auto 16px; padding:3mm; width:max-content; background:#fff; border:1px solid #e2e8f0; border-radius:2mm; }
        .asset-sticker { position:relative; box-sizing:border-box; width:62mm; height:50mm; margin:0 auto 12px; overflow:hidden; background:#fff; border:1px solid #d5dbe3; border-radius:2mm; }
        .sticker-company { position:absolute; top:1.5mm; left:2mm; right:2mm; text-align:center; font-size:7pt; font-weight:bold; border-bottom:1px solid #cbd5e1; padding-bottom:1mm; }
        .sticker-qr { position:absolute; text-align:center; }
        .sticker-qr-box { max-width:100%; aspect-ratio:1; margin:0 auto; }
        .sticker-qr-box canvas,.sticker-qr-box img { display:block; width:100%; height:100%; image-rendering:pixelated; }
        .sticker-code { margin-top:1mm; font:bold 6pt monospace; overflow-wrap:anywhere; line-height:1.05; }
        .sticker-details { position:absolute; right:2mm; font-size:7.5pt; line-height:1.2; overflow-wrap:anywhere; }
        .sticker-details div { margin-bottom:1mm; }
        .sticker-brand { color:#881337; font-weight:bold; }
        .sticker-cost { color:#15803d; font-weight:bold; }
        @media(max-width:760px) { .batch-workspace { grid-template-columns:1fr; gap:14px; } .settings { grid-column:1; grid-row:1; position:static; } .sticker-list { grid-column:1; grid-row:2; } }
        @media print {
            @page { margin:0; }
            body { margin:0; padding:0; background:#fff; }
            .batch-workspace { display:block; }
            .no-print { display:none!important; }
            .sticker-sheet { gap:3mm; margin:0; padding:0; width:auto; border:0; border-radius:0; }
            .sticker-sheet:not(:last-child) { page-break-after:always; break-after:page; }
            .asset-sticker { margin:0; border:0; border-radius:0; }
        }
    </style>
</head>
<body>
    <main class="batch-workspace">
    <section class="settings card shadow-sm p-3 no-print">
        <div class="fw-semibold mb-2">Selected asset QR stickers <span class="badge bg-primary"><?= count($qrItems) ?></span></div>
        <div class="row g-2">
            <label class="col-4 small">Width (mm)<input id="labelWidth" class="form-control form-control-sm" type="number" min="25" max="100" value="62"></label>
            <label class="col-4 small">Height (mm)<input id="labelHeight" class="form-control form-control-sm" type="number" min="18" max="80" value="50"></label>
            <label class="col-4 small">QR size<input id="qrSize" class="form-control form-control-sm" type="number" min="2" max="8" value="5"></label>
            <label class="col-6 small">QR left (mm)<input id="qrLeft" class="form-control form-control-sm" type="number" min="0" max="50" step="0.5" value="1.5"></label>
            <label class="col-6 small">QR top (mm)<input id="qrTop" class="form-control form-control-sm" type="number" min="0" max="50" step="0.5" value="9"></label>
            <label class="col-6 small">Details left (mm)<input id="textLeft" class="form-control form-control-sm" type="number" min="5" max="90" step="0.5" value="23"></label>
            <label class="col-6 small">Details top (mm)<input id="textTop" class="form-control form-control-sm" type="number" min="0" max="70" step="0.5" value="9"></label>
            <label class="col-6 small">Print rows<input id="printRows" class="form-control form-control-sm" type="number" min="1" max="20" value="1"></label>
            <label class="col-6 small">QRs per row<input id="printColumns" class="form-control form-control-sm" type="number" min="1" max="4" value="2" aria-describedby="qrsPerRowHelp"><span id="qrsPerRowHelp" class="form-text">Remaining stickers continue on the next row.</span></label>
            <label class="col-6 small">Left column X shift (mm)<input id="leftColumnShift" class="form-control form-control-sm" type="number" min="-10" max="10" step="0.5" value="0"></label>
            <label class="col-6 small">Right column X shift (mm)<input id="rightColumnShift" class="form-control form-control-sm" type="number" min="-10" max="10" step="0.5" value="0"></label>
            <label class="col-6 small">Left column Y shift (mm)<input id="leftColumnYShift" class="form-control form-control-sm" type="number" min="-10" max="10" step="0.5" value="0"></label>
            <label class="col-6 small">Right column Y shift (mm)<input id="rightColumnYShift" class="form-control form-control-sm" type="number" min="-10" max="10" step="0.5" value="0"></label>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="saveStickerConfig()">Save settings</button>
            <button type="button" class="btn btn-sm btn-primary" onclick="printAssetStickersDirect()"><i class="bi bi-printer me-1"></i>Print <?= count($qrItems) ?> stickers</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="printStickersBrowser()"><i class="bi bi-printer me-1"></i>Browser print</button>
        </div>
    </section>

    <div class="sticker-list" id="stickerList">
    <?php foreach ($qrItems as $index => $item): ?>
    <article class="asset-sticker" data-qr="<?= e($item['code']) ?>">
        <div class="sticker-company"><?= e($item['company']) ?></div>
        <div class="sticker-qr">
            <div class="sticker-qr-box"></div>
            <div class="sticker-code"><?= e($item['variantId'] ?: $item['assetCode']) ?></div>
            <?php if ($item['variantId'] !== ''): ?><div class="small text-muted">Asset: <?= e($item['assetCode']) ?></div><?php endif; ?>
        </div>
        <div class="sticker-details">
            <?php if ($item['brand'] !== ''): ?><div class="sticker-brand"><?= e($item['brand']) ?></div><?php endif; ?>
            <div class="fw-semibold"><?= e($item['name']) ?></div>
            <div><?= e($item['location']) ?></div>
            <?php if ($item['cost'] > 0): ?><div class="sticker-cost">Cost: <?= formatCurrency($item['cost']) ?></div><?php endif; ?>
        </div>
    </article>
    <?php endforeach; ?>
    </div>
    </main>

    <script src="<?= asset('js/qrcode.min.js') ?>"></script>
    <script>
    const ASSET_LABEL_CONFIG_KEY = <?= json_encode($assetLabelConfigKey) ?>;
    const assetQrItems = <?= json_encode($qrItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    function getStickerConfig() {
        const defaults = { widthMm:62, heightMm:50, qrSize:5, qrLeftMm:1.5, qrTopMm:9, textLeftMm:23, textTopMm:9, printRows:4, printColumns:2, leftColumnShiftMm:0, rightColumnShiftMm:0, leftColumnYShiftMm:0, rightColumnYShiftMm:0 };
        try { return Object.assign(defaults, JSON.parse(localStorage.getItem(ASSET_LABEL_CONFIG_KEY) || '{}')); }
        catch (e) { return defaults; }
    }
    function applyStickerConfig() {
        const cfg = getStickerConfig();
        const rows=Math.max(1,Math.min(20,Number(cfg.printRows)||4));
        const columns=Math.max(1,Math.min(4,Number(cfg.printColumns)||2));
        ['labelWidth','labelHeight','qrSize','qrLeft','qrTop','textLeft','textTop','printRows','printColumns','leftColumnShift','rightColumnShift','leftColumnYShift','rightColumnYShift'].forEach((id,i) => {
            const input=document.getElementById(id); if(input) input.value=[cfg.widthMm,cfg.heightMm,cfg.qrSize,cfg.qrLeftMm,cfg.qrTopMm,cfg.textLeftMm,cfg.textTopMm,rows,columns,cfg.leftColumnShiftMm||0,cfg.rightColumnShiftMm||0,cfg.leftColumnYShiftMm||0,cfg.rightColumnYShiftMm||0][i];
        });
        const list=document.getElementById('stickerList');
        const stickers=Array.from(list.querySelectorAll('.asset-sticker'));
        list.innerHTML='';
        const perSheet=rows*columns;
        for(let offset=0;offset<stickers.length;offset+=perSheet) {
            const sheet=document.createElement('div'); sheet.className='sticker-sheet';
            const labelsInSheet=Math.min(perSheet,stickers.length-offset);
            const rowsInSheet=Math.ceil(labelsInSheet/columns);
            sheet.style.gridTemplateColumns='repeat('+columns+','+cfg.widthMm+'mm)';
            sheet.style.gridTemplateRows='repeat('+rowsInSheet+','+cfg.heightMm+'mm)';
            sheet.style.gap='3mm';
            sheet.dataset.rows=String(rowsInSheet);
            stickers.slice(offset,offset+perSheet).forEach(card=>sheet.appendChild(card));
            list.appendChild(sheet);
        }
        stickers.forEach((card,index) => {
            card.style.width=cfg.widthMm+'mm'; card.style.height=cfg.heightMm+'mm'; card.style.margin='0';
            const column=index%columns;
            const columnShift=column===0?(Number(cfg.leftColumnShiftMm)||0):(Number(cfg.rightColumnShiftMm)||0);
            const columnYShift=column===0?(Number(cfg.leftColumnYShiftMm)||0):(Number(cfg.rightColumnYShiftMm)||0);
            card.style.transform='translate('+columnShift+'mm,'+columnYShift+'mm)';
            const qr=card.querySelector('.sticker-qr'); qr.style.left=cfg.qrLeftMm+'mm'; qr.style.top=cfg.qrTopMm+'mm';
            const qrBox=card.querySelector('.sticker-qr-box'); qrBox.style.width=Math.min(cfg.heightMm-10,cfg.qrSize*3.5)+'mm';
            const details=card.querySelector('.sticker-details'); details.style.left=cfg.textLeftMm+'mm'; details.style.top=cfg.textTopMm+'mm';
            qrBox.innerHTML='';
            if(typeof QRCode!=='undefined') new QRCode(qrBox,{text:assetQrItems[index].payload,width:Math.round(cfg.qrSize*30),height:Math.round(cfg.qrSize*30),colorDark:'#111827',colorLight:'#fff',correctLevel:QRCode.CorrectLevel.H});
            else qrBox.textContent='QR library unavailable';
        });
    }
    function readStickerInputs() {
        const val=(id,fallback)=>Number(document.getElementById(id).value)||fallback;
        return {widthMm:Math.max(25,Math.min(100,val('labelWidth',62))),heightMm:Math.max(18,Math.min(80,val('labelHeight',50))),qrSize:Math.max(2,Math.min(8,val('qrSize',5))),qrLeftMm:Math.max(0,Number(document.getElementById('qrLeft').value)||0),qrTopMm:Math.max(0,Number(document.getElementById('qrTop').value)||0),textLeftMm:Math.max(5,Number(document.getElementById('textLeft').value)||5),textTopMm:Math.max(0,Number(document.getElementById('textTop').value)||0),printRows:Math.max(1,Math.min(20,Math.floor(val('printRows',1)))),printColumns:Math.max(1,Math.min(4,Math.floor(val('printColumns',2)))),leftColumnShiftMm:Math.max(-10,Math.min(10,Number(document.getElementById('leftColumnShift').value)||0)),rightColumnShiftMm:Math.max(-10,Math.min(10,Number(document.getElementById('rightColumnShift').value)||0)),leftColumnYShiftMm:Math.max(-10,Math.min(10,Number(document.getElementById('leftColumnYShift').value)||0)),rightColumnYShiftMm:Math.max(-10,Math.min(10,Number(document.getElementById('rightColumnYShift').value)||0))};
    }
    function saveStickerConfig() { localStorage.setItem(ASSET_LABEL_CONFIG_KEY,JSON.stringify(readStickerInputs())); applyStickerConfig(); }
    function buildAssetTsplConfig() {
        const c=readStickerInputs();
        return {widthMm:c.widthMm,heightMm:c.heightMm,columns:c.printColumns,gapMm:3,col2Shift:Math.round((c.rightColumnShiftMm-c.leftColumnShiftMm)*8),col2YShift:Math.round((c.rightColumnYShiftMm-c.leftColumnYShiftMm)*8),qrX:Math.round((c.qrLeftMm+c.leftColumnShiftMm)*8),qrY:Math.round((c.qrTopMm+c.leftColumnYShiftMm)*8),qrSize:c.qrSize,subX:Math.round((c.qrLeftMm+c.leftColumnShiftMm)*8),subY:Math.round((c.qrTopMm+c.qrSize*1.5+1+c.leftColumnYShiftMm)*8),textX:Math.round((c.textLeftMm+c.leftColumnShiftMm)*8),fontSize:'1',headerY:Math.round(8+c.leftColumnYShiftMm*8),titleY:Math.round((c.textTopMm+c.leftColumnYShiftMm)*8),varY:Math.round((c.textTopMm+4+c.leftColumnYShiftMm)*8),dateY:-1,mrpY:-1,spY:Math.round((c.textTopMm+11+c.leftColumnYShiftMm)*8)};
    }
    function printAssetStickersDirect() {
        if(!window.TscWebUsb){ alert('Direct printer is unavailable. Use Browser print.'); return; }
        const labels=assetQrItems.map(item=>({code:item.payload,subtitle:item.variantId || item.assetCode,concern:item.company,brand:item.brand,productName:item.name,attributes:item.location,sellingPrice:item.cost>0?'Cost: Rs.'+Math.round(item.cost):''}));
        const cfg=buildAssetTsplConfig(); const perSheet=readStickerInputs().printRows*cfg.columns;
        (async()=>{ for(let i=0;i<labels.length;i+=perSheet) { const ok=await window.TscWebUsb.printDirect(labels.slice(i,i+perSheet),cfg); if(ok===false) break; } })();
    }
    function printStickersBrowser() {
        const c=readStickerInputs();
        const rows=Math.min(c.printRows,Math.max(1,Math.ceil(assetQrItems.length/c.printColumns)));
        const pageWidth=c.printColumns*c.widthMm+(c.printColumns-1)*3;
        const basePageHeight=rows*c.heightMm+(rows-1)*3;
        const maxYShift=Math.max(0,c.leftColumnYShiftMm,c.rightColumnYShiftMm);
        const minYShift=Math.min(0,c.leftColumnYShiftMm,c.rightColumnYShiftMm);
        const pageHeight=basePageHeight+maxYShift-minYShift;
        const topCompensation=-minYShift;
        const style=document.getElementById('dynamicStickerPage')||document.createElement('style');
        style.id='dynamicStickerPage';
        style.textContent='@page{size:'+pageWidth+'mm '+pageHeight+'mm;margin:0}.sticker-sheet{width:'+pageWidth+'mm;padding-top:'+topCompensation+'mm;grid-template-columns:repeat('+c.printColumns+','+c.widthMm+'mm)}';
        document.head.appendChild(style);
        window.print();
    }
    document.addEventListener('DOMContentLoaded',applyStickerConfig);
    </script>
    <script><?php readfile((defined('BASE_PATH') ? BASE_PATH : __DIR__ . '/../..') . '/public/js/tsc-webusb-print.js'); ?></script>
</body>
</html>
