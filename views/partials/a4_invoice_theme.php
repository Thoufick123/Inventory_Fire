<?php
/**
 * Shared Theme-Aware Styles & Helpers for A4 Tax Invoices, Credit Notes,
 * Purchase Bills, Batch Transfer Bills, and Outward Gate Passes.
 *
 * Dynamically pulls the active admin theme from SettingsService::getThemeConfig().
 */
$a4Theme = class_exists('SettingsService') ? SettingsService::getThemeConfig() : [
    'primary'       => '#4f46e5',
    'primary_hover' => '#4338ca',
    'primary_light' => '#eef2ff',
    'primary_tint'  => '#c7d2fe',
    'primary_rgb'   => '79, 70, 229',
    'sidebar_bg'    => '#0f172a',
    'page_bg'       => '#f1f5f9',
];

$themePrimary      = (string)($a4Theme['primary'] ?? '#4f46e5');
$themePrimaryHover = (string)($a4Theme['primary_hover'] ?? '#4338ca');
$themePrimaryLight = (string)($a4Theme['primary_light'] ?? '#eef2ff');
$themePrimaryTint  = (string)($a4Theme['primary_tint'] ?? '#c7d2fe');
$themePrimaryRgb   = (string)($a4Theme['primary_rgb'] ?? '79, 70, 229');
$themeSidebarBg    = (string)($a4Theme['sidebar_bg'] ?? '#0f172a');
$themePageBg       = (string)($a4Theme['page_bg'] ?? '#f1f5f9');

// Ensure table headers & primary dark borders always have high contrast for white text
$themeHexClean = ltrim($themeSidebarBg, '#');
if (strlen($themeHexClean) === 3) {
    $themeHexClean = $themeHexClean[0] . $themeHexClean[0] . $themeHexClean[1] . $themeHexClean[1] . $themeHexClean[2] . $themeHexClean[2];
}
$themeDark = '#0f172a';
if (strlen($themeHexClean) === 6 && ctype_xdigit($themeHexClean)) {
    $r = hexdec(substr($themeHexClean, 0, 2));
    $g = hexdec(substr($themeHexClean, 2, 2));
    $b = hexdec(substr($themeHexClean, 4, 2));
    $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
    if ($lum < 0.38) {
        $themeDark = '#' . strtolower($themeHexClean);
    }
}
?>
<style id="a4UnifiedInvoiceStyles">
    :root {
        --inv-primary: <?= htmlspecialchars($themePrimary, ENT_QUOTES, 'UTF-8') ?>;
        --inv-primary-hover: <?= htmlspecialchars($themePrimaryHover, ENT_QUOTES, 'UTF-8') ?>;
        --inv-primary-light: <?= htmlspecialchars($themePrimaryLight, ENT_QUOTES, 'UTF-8') ?>;
        --inv-primary-tint: <?= htmlspecialchars($themePrimaryTint, ENT_QUOTES, 'UTF-8') ?>;
        --inv-primary-rgb: <?= htmlspecialchars($themePrimaryRgb, ENT_QUOTES, 'UTF-8') ?>;
        --inv-dark: <?= htmlspecialchars($themeDark, ENT_QUOTES, 'UTF-8') ?>;
        --inv-page-bg: <?= htmlspecialchars($themePageBg, ENT_QUOTES, 'UTF-8') ?>;
    }
    * { box-sizing: border-box; }
    body.a4-print-body {
        margin: 0;
        padding: 24px 16px;
        background: var(--inv-page-bg, #f1f5f9);
        font-family: 'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif;
        color: #0f172a;
        font-size: 13px;
        line-height: 1.45;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .no-print-bar,
    .no-print {
        max-width: 210mm;
        margin: 0 auto 16px auto;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
    }
    .inv-btn {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #1e293b;
        padding: 9px 18px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .inv-btn:hover { background: #f8fafc; }
    .inv-btn-primary {
        background: var(--inv-primary);
        border-color: var(--inv-primary);
        color: #fff;
    }
    .inv-btn-primary:hover {
        background: var(--inv-primary-hover);
        border-color: var(--inv-primary-hover);
        color: #fff;
    }
    .a4-sheet {
        width: 210mm;
        min-height: 280mm;
        margin: 0 auto;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 8px 30px rgba(15, 23, 42, 0.08);
        padding: 14mm 14mm 12mm 14mm;
        display: flex;
        flex-direction: column;
    }
    .inv-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        padding-bottom: 14px;
        border-bottom: 2px solid var(--inv-dark);
    }
    .brand-block {
        display: flex;
        gap: 14px;
        align-items: flex-start;
    }
    .brand-logo {
        max-width: 84px;
        max-height: 64px;
        object-fit: contain;
        border-radius: 6px;
    }
    .brand-name {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.01em;
    }
    .muted { color: #475569; }
    .small { font-size: 11.5px; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
    .inv-badge-box {
        text-align: right;
        flex-shrink: 0;
    }
    .inv-title {
        font-size: 18px;
        font-weight: 800;
        color: var(--inv-primary);
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .inv-copy-tag {
        display: inline-block;
        margin-top: 4px;
        padding: 2px 10px;
        font-size: 10.5px;
        font-weight: 700;
        background: var(--inv-primary-light);
        color: var(--inv-primary);
        border: 1px solid var(--inv-primary-tint);
        border-radius: 999px;
        text-transform: uppercase;
    }
    .meta-grid {
        display: grid;
        grid-template-columns: 1.15fr 1fr;
        gap: 14px;
        margin: 14px 0;
    }
    .meta-card {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 10px 12px;
        background: #f8fafc;
    }
    .meta-card h4 {
        margin: 0 0 6px 0;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
    }
    .meta-row {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 3px;
    }
    .section-heading {
        font-weight: 700;
        font-size: 12px;
        color: var(--inv-primary);
        margin: 8px 0 6px 0;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    table.items-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 6px;
    }
    table.items-table th {
        background: var(--inv-dark);
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 8px 8px;
        text-align: left;
    }
    table.items-table th.num, table.items-table td.num { text-align: right; white-space: nowrap; }
    table.items-table th.ctr, table.items-table td.ctr { text-align: center; }
    table.items-table td {
        padding: 8px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: top;
        font-size: 12px;
    }
    table.items-table tfoot td {
        background: #f8fafc;
        font-weight: 700;
        border-top: 2px solid #cbd5e1;
        border-bottom: 1px solid #cbd5e1;
    }
    .bottom-grid {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        margin-top: 16px;
    }
    .bottom-grid.align-end {
        justify-content: flex-end;
    }
    .notes-box {
        flex: 1;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 10px 12px;
        background: #f8fafc;
        font-size: 11.5px;
        color: #475569;
    }
    .summary-box {
        width: 350px;
        max-width: 100%;
        margin-left: auto;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 10px 14px;
        background: #f8fafc;
    }
    .sum-line {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 3px 0;
        font-size: 12.5px;
    }
    .sum-total {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 0 2px 0;
        margin-top: 6px;
        border-top: 2px solid var(--inv-dark);
        font-size: 16px;
        font-weight: 800;
        color: var(--inv-primary);
    }
    .sig-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-top: auto;
        padding-top: 28px;
        text-align: center;
    }
    .sig-col .sign-line {
        min-width: 0;
        width: 100%;
    }
    .inv-footer {
        margin-top: auto;
        padding-top: 24px;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 16px;
        border-top: 1px dashed #cbd5e1;
    }
    .sign-line {
        min-width: 185px;
        border-top: 1px solid #475569;
        padding-top: 4px;
        text-align: center;
        font-size: 11.5px;
        font-weight: 600;
    }
    .inv-pill {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        background: var(--inv-primary-light);
        color: var(--inv-primary);
        border: 1px solid var(--inv-primary-tint);
    }
    @media print {
        @page { size: A4; margin: 10mm; }
        body.a4-print-body { background: #fff !important; padding: 0; }
        .no-print, .no-print-bar { display: none !important; }
        .a4-sheet {
            width: 100%;
            min-height: auto;
            box-shadow: none;
            border-radius: 0;
            padding: 0;
        }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
    }
</style>
