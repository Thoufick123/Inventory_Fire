<?php
/**
 * ReportBackupBuilder — Zero-Dependency Multi-Sheet XLSX & PDF Report Generator
 * Reuses ExportService::getReportData() to produce standalone Excel (.xlsx) and
 * PDF (.pdf) report backups for manual download or automated monthly email delivery.
 */

require_once BASE_PATH . '/app/Services/ExportService.php';

use App\Services\ExportService;

class ReportBackupBuilder {

    /**
     * All exportable module keys supported by ExportService::getReportData().
     */
    public static function allModuleKeys(): array {
        return [
            'purchases', 'rolls', 'raw_materials', 'third_party_products',
            'qr_generations', 'suppliers', 'goods_inward', 'programs',
            'cutting', 'stitching', 'qc', 'production_wastage',
            'production_inventory', 'batches', 'outwards', 'production_billing',
            'returns', 'stock_requests', 'cash_flow', 'expenses',
            'assets', 'asset_maintenance',
        ];
    }

    /**
     * Human-readable labels for module keys.
     */
    private static function moduleLabels(): array {
        return [
            'purchases'            => 'Purchases',
            'rolls'                => 'Fabric Rolls',
            'raw_materials'        => 'Raw Materials',
            'third_party_products' => 'Third Party Products',
            'qr_generations'       => 'QR Generations',
            'suppliers'            => 'Sellers',
            'goods_inward'         => 'Inward',
            'programs'             => 'Programs',
            'cutting'              => 'Cutting',
            'stitching'            => 'Stitching',
            'qc'                   => 'Quality Check',
            'production_wastage'   => 'Wastage Selling',
            'production_inventory' => 'Inventory',
            'batches'              => 'Batches',
            'outwards'             => 'Outwards',
            'production_billing'   => 'Billing & POS',
            'returns'              => 'Returns',
            'stock_requests'       => 'Stock Requests',
            'cash_flow'            => 'Cash Flow',
            'expenses'             => 'Expenses',
            'assets'               => 'Assets',
            'asset_maintenance'    => 'Asset Maintenance',
        ];
    }

    /**
     * Generate a multi-sheet Excel (.xlsx) report file using PHP ZipArchive.
     */
    public static function buildExcelReport(
        string $startDate,
        string $endDate,
        string $outputPath,
        ?int $concernId = null
    ): string {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('PHP ZipArchive extension is required to generate Excel (.xlsx) files.');
        }

        $concerns = ($concernId && $concernId > 0) ? [$concernId] : [];
        $data = ExportService::getReportData($startDate, $endDate, self::allModuleKeys(), null, [], $concerns);

        $sheets = [];

        // Sheet 1: Executive Summary
        $summaryRows = [
            ['GRM INVENTORY MANAGEMENT — COMPREHENSIVE REPORT BACKUP'],
            ['Report Period', $startDate . ' to ' . $endDate],
            ['Generated At', date('Y-m-d H:i:s') . ' IST'],
            [],
            ['EXECUTIVE FINANCIAL SUMMARY', 'Value (INR)', 'Details'],
        ];
        if (!empty($data['summary']['financial'])) {
            $fin = $data['summary']['financial'];
            $summaryRows[] = ['Direct Factory / POS Billing', number_format((float)($fin['billing_total'] ?? 0), 2, '.', ''), ($fin['billing_count'] ?? 0) . ' bills, ' . ($fin['billing_pieces'] ?? 0) . ' pcs'];
            $summaryRows[] = ['Cutting & Stitching Scrap Sales', number_format((float)($fin['wastage_total'] ?? 0), 2, '.', ''), 'Cutting + Stitching Wastage'];
            $summaryRows[] = ['TOTAL GROSS REVENUE', number_format((float)($fin['gross_revenue'] ?? 0), 2, '.', ''), 'Gross Inflow'];
            $summaryRows[] = ['Material Purchases', number_format((float)($fin['purchases_total'] ?? 0), 2, '.', ''), ($fin['purchases_count'] ?? 0) . ' POs'];
            $summaryRows[] = ['Operating & Asset Expenses', number_format((float)($fin['expenses_total'] ?? 0), 2, '.', ''), 'Paid + Pending'];
            $summaryRows[] = ['Customer Returns / Refunds', number_format((float)($fin['returns_total'] ?? 0), 2, '.', ''), ($fin['returns_count'] ?? 0) . ' returns'];
            $summaryRows[] = ['TOTAL OPERATING EXPENDITURE', number_format((float)($fin['total_expenditure'] ?? 0), 2, '.', ''), 'Gross Outflow'];
            $summaryRows[] = ['NET PROFIT / LOSS', number_format((float)($fin['net_profit_loss'] ?? 0), 2, '.', ''), number_format((float)($fin['profit_margin_pct'] ?? 0), 2) . '% Margin'];
        }
        $summaryRows[] = [];
        $summaryRows[] = ['PRODUCTION & STOCK PIPELINE', 'Batches / Count', 'Primary Units', 'Secondary Metric'];
        if (!empty($data['summary']['stock'])) {
            $stk = $data['summary']['stock'];
            $summaryRows[] = ['Fabric Rolls Inward', ($stk['inward_rolls_count'] ?? 0) . ' Rolls', number_format((float)($stk['inward_weight_kg'] ?? 0), 2) . ' kg', 'INR ' . number_format((float)($stk['inward_value'] ?? 0), 2)];
            $summaryRows[] = ['Cutting Output', ($stk['cuttings_batches_count'] ?? 0) . ' Batches', ($stk['cuttings_pieces'] ?? 0) . ' Pcs', number_format((float)($stk['cuttings_wastage_kg'] ?? 0), 2) . ' kg scrap'];
            $summaryRows[] = ['Stitching Output', ($stk['stitching_batches_count'] ?? 0) . ' Batches', ($stk['stitching_pieces'] ?? 0) . ' Pcs', 'Rework: ' . ($stk['stitching_rework'] ?? 0)];
            $summaryRows[] = ['Quality Check (QC)', ($stk['qc_batches_count'] ?? 0) . ' Batches', ($stk['qc_passed_pieces'] ?? 0) . ' Passed', ($stk['qc_yield_pct'] ?? 0) . '% Yield'];
            $summaryRows[] = ['Finished Goods Batches', ($stk['batches_count'] ?? 0) . ' Batches', ($stk['batches_pieces'] ?? 0) . ' Pcs', ($stk['batches_boxes'] ?? 0) . ' Cartons'];
            $summaryRows[] = ['Dispatched Outwards', ($stk['outward_count'] ?? 0) . ' Outwards', ($stk['outward_pieces'] ?? 0) . ' Pcs', ($stk['outward_boxes'] ?? 0) . ' Cartons'];
            $summaryRows[] = ['Direct Sales (Billed)', ($data['summary']['financial']['billing_count'] ?? 0) . ' Bills', ($stk['billing_pieces'] ?? 0) . ' Pcs', 'Sold'];
            $summaryRows[] = ['Estimated Stock On-Hand', '-', ($stk['stock_on_hand_pieces'] ?? 0) . ' Pcs', 'Packed - Dispatched - Sold'];
        }

        $sheets[] = ['name' => 'Executive Summary', 'rows' => $summaryRows];

        // Module sheets
        $labels = self::moduleLabels();
        foreach (self::allModuleKeys() as $modKey) {
            $rows = $data[$modKey] ?? [];
            if (empty($rows) || !is_array($rows)) {
                continue;
            }
            $firstRow = reset($rows);
            if (!is_array($firstRow)) {
                continue;
            }
            $cols = array_keys($firstRow);
            $header = array_map(static function ($c) {
                return ucwords(str_replace('_', ' ', (string)$c));
            }, $cols);
            $sheetRows = [$header];
            foreach ($rows as $r) {
                if (!is_array($r)) continue;
                $line = [];
                foreach ($cols as $col) {
                    $val = $r[$col] ?? '';
                    if (is_array($val) || is_object($val)) {
                        $val = json_encode($val);
                    }
                    $line[] = (string)$val;
                }
                $sheetRows[] = $line;
            }
            $sheets[] = [
                'name' => $labels[$modKey] ?? ucwords(str_replace('_', ' ', $modKey)),
                'rows' => $sheetRows,
            ];
        }

        self::writeXlsxArchive($outputPath, $sheets);
        return $outputPath;
    }

    /**
     * Generate a clean multi-page PDF (.pdf) report using pure PHP.
     */
    public static function buildPdfReport(
        string $startDate,
        string $endDate,
        string $outputPath,
        ?int $concernId = null
    ): string {
        $concerns = ($concernId && $concernId > 0) ? [$concernId] : [];
        $data = ExportService::getReportData($startDate, $endDate, self::allModuleKeys(), null, [], $concerns);

        $pdf = new SimplePurePdfWriter();
        $pdf->addPage();
        $pdf->drawHeader('GRM INVENTORY MANAGEMENT SYSTEM', "Whole Data & Financial Report Backup ({$startDate} to {$endDate})");

        // Financial Summary Section
        if (!empty($data['summary']['financial'])) {
            $fin = $data['summary']['financial'];
            $pdf->drawSectionTitle('1. Executive Financial Performance (INR)');
            $pdf->drawTable(
                ['Financial Metric', 'Amount (INR)', 'Notes'],
                [
                    ['Billing / POS Sales', number_format((float)($fin['billing_total'] ?? 0), 2), ($fin['billing_count'] ?? 0) . ' bills / ' . ($fin['billing_pieces'] ?? 0) . ' pcs'],
                    ['Wastage & Scrap Sales', number_format((float)($fin['wastage_total'] ?? 0), 2), 'Cutting + Stitching scrap'],
                    ['Total Gross Revenue', number_format((float)($fin['gross_revenue'] ?? 0), 2), 'Total Inflow'],
                    ['Material Purchases', number_format((float)($fin['purchases_total'] ?? 0), 2), ($fin['purchases_count'] ?? 0) . ' purchase orders'],
                    ['Operating Expenses', number_format((float)($fin['expenses_total'] ?? 0), 2), 'Factory & operational'],
                    ['Customer Returns / Refunds', number_format((float)($fin['returns_total'] ?? 0), 2), ($fin['returns_count'] ?? 0) . ' returns'],
                    ['Total Expenditure', number_format((float)($fin['total_expenditure'] ?? 0), 2), 'Total Outflow'],
                    ['Net Profit / Loss', number_format((float)($fin['net_profit_loss'] ?? 0), 2), number_format((float)($fin['profit_margin_pct'] ?? 0), 2) . '% margin'],
                ],
                [210, 120, 195]
            );
        }

        // Production & Stock Summary Section
        if (!empty($data['summary']['stock'])) {
            $stk = $data['summary']['stock'];
            $pdf->drawSectionTitle('2. Production Pipeline & Stock Reconciliation');
            $pdf->drawTable(
                ['Stage', 'Batches / Count', 'Primary Volume', 'Secondary Metric'],
                [
                    ['Fabric Rolls Inward', ($stk['inward_rolls_count'] ?? 0) . ' Rolls', number_format((float)($stk['inward_weight_kg'] ?? 0), 2) . ' kg', 'INR ' . number_format((float)($stk['inward_value'] ?? 0), 2)],
                    ['Cutting Output', ($stk['cuttings_batches_count'] ?? 0) . ' Batches', ($stk['cuttings_pieces'] ?? 0) . ' Pcs', number_format((float)($stk['cuttings_wastage_kg'] ?? 0), 2) . ' kg scrap'],
                    ['Stitching Output', ($stk['stitching_batches_count'] ?? 0) . ' Batches', ($stk['stitching_pieces'] ?? 0) . ' Pcs', 'Rework: ' . ($stk['stitching_rework'] ?? 0)],
                    ['Quality Check (QC)', ($stk['qc_batches_count'] ?? 0) . ' Batches', ($stk['qc_passed_pieces'] ?? 0) . ' Passed', ($stk['qc_yield_pct'] ?? 0) . '% Yield'],
                    ['Finished Goods Packed', ($stk['batches_count'] ?? 0) . ' Batches', ($stk['batches_pieces'] ?? 0) . ' Pcs', ($stk['batches_boxes'] ?? 0) . ' Cartons'],
                    ['Outwards Dispatched', ($stk['outward_count'] ?? 0) . ' Outwards', ($stk['outward_pieces'] ?? 0) . ' Pcs', ($stk['outward_boxes'] ?? 0) . ' Cartons'],
                    ['Estimated Stock On-Hand', '-', ($stk['stock_on_hand_pieces'] ?? 0) . ' Pcs', 'Net Available'],
                ],
                [175, 105, 115, 130]
            );
        }

        // Module Record Counts Summary
        $pdf->drawSectionTitle('3. Module Data Snapshot Summary');
        $labels = self::moduleLabels();
        $modRows = [];
        foreach (self::allModuleKeys() as $modKey) {
            $count = is_array($data[$modKey] ?? null) ? count($data[$modKey]) : 0;
            $modRows[] = [$labels[$modKey] ?? $modKey, (string)$count . ' records', $count > 0 ? 'Included in Excel / DB Backup' : 'No records in period'];
        }
        $pdf->drawTable(['Module', 'Record Count', 'Backup Status'], $modRows, [200, 110, 215]);

        $pdf->save($outputPath);
        return $outputPath;
    }

    /**
     * Write a valid OpenXML .xlsx workbook using ZipArchive.
     */
    private static function writeXlsxArchive(string $outputPath, array $sheets): void {
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create Excel (.xlsx) archive at ' . $outputPath);
        }

        $usedNames = [];
        $sheetMeta = [];
        foreach ($sheets as $idx => $s) {
            $rawName = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', (string)($s['name'] ?? ('Sheet' . ($idx + 1))));
            $rawName = trim(substr($rawName, 0, 28)) ?: ('Sheet' . ($idx + 1));
            $name = $rawName;
            $suffix = 2;
            while (isset($usedNames[strtolower($name)])) {
                $name = substr($rawName, 0, 25) . ' ' . $suffix++;
            }
            $usedNames[strtolower($name)] = true;
            $sheetMeta[] = ['name' => $name, 'rows' => $s['rows'], 'index' => $idx + 1];
        }

        // [Content_Types].xml
        $ctOverrides = '';
        foreach ($sheetMeta as $sm) {
            $ctOverrides .= '<Override PartName="/xl/worksheets/sheet' . $sm['index'] . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $ctOverrides
            . '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // xl/_rels/workbook.xml.rels
        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($sheetMeta as $sm) {
            $wbRels .= '<Relationship Id="rId' . $sm['index'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sm['index'] . '.xml"/>';
        }
        $styleRelId = count($sheetMeta) + 1;
        $wbRels .= '<Relationship Id="rId' . $styleRelId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $wbRels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);

        // xl/workbook.xml
        $wbXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>';
        foreach ($sheetMeta as $sm) {
            $wbXml .= '<sheet name="' . self::xmlEsc($sm['name']) . '" sheetId="' . $sm['index'] . '" r:id="rId' . $sm['index'] . '"/>';
        }
        $wbXml .= '</sheets></workbook>';
        $zip->addFromString('xl/workbook.xml', $wbXml);

        // xl/styles.xml (style 0: normal, style 1: bold header)
        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="10"/><name val="Calibri"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1E40AF"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
            . '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $stylesXml);

        // Worksheets
        foreach ($sheetMeta as $sm) {
            $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<sheetData>';
            $rowNum = 1;
            foreach ($sm['rows'] as $row) {
                $xml .= '<row r="' . $rowNum . '">';
                $colIdx = 0;
                $isHeaderRow = ($rowNum === 1 && $sm['index'] > 1);
                foreach ($row as $cellVal) {
                    $colLetter = self::colLetter($colIdx++);
                    $ref = $colLetter . $rowNum;
                    $styleAttr = $isHeaderRow ? ' s="1"' : '';
                    $str = (string)$cellVal;
                    if (is_numeric($str) && !preg_match('/^0\d+/', $str) && strlen($str) < 15 && !$isHeaderRow) {
                        $xml .= '<c r="' . $ref . '"' . $styleAttr . '><v>' . $str . '</v></c>';
                    } else {
                        $xml .= '<c r="' . $ref . '" t="inlineStr"' . $styleAttr . '><is><t>' . self::xmlEsc($str) . '</t></is></c>';
                    }
                }
                $xml .= '</row>';
                $rowNum++;
            }
            $xml .= '</sheetData></worksheet>';
            $zip->addFromString('xl/worksheets/sheet' . $sm['index'] . '.xml', $xml);
        }

        $zip->close();
    }

    private static function colLetter(int $idx): string {
        $letter = '';
        while ($idx >= 0) {
            $letter = chr(($idx % 26) + 65) . $letter;
            $idx = intdiv($idx, 26) - 1;
        }
        return $letter;
    }

    private static function xmlEsc(string $s): string {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Minimal Pure-PHP PDF 1.4 Writer for structured summary reports (A4 Portrait).
 */
class SimplePurePdfWriter {
    private array $pages = [];
    private int $currentPage = -1;
    private float $y = 800.0;
    private float $leftMargin = 35.0;
    private float $pageHeight = 842.0;
    private float $bottomMargin = 45.0;

    public function addPage(): void {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        $this->y = $this->pageHeight - 40.0;
    }

    private function ensureSpace(float $needed): void {
        if ($this->y - $needed < $this->bottomMargin) {
            $this->addPage();
        }
    }

    private function appendCmd(string $cmd): void {
        $this->pages[$this->currentPage] .= $cmd . "\n";
    }

    private static function pdfEsc(string $text): string {
        $text = preg_replace('/[^\x20-\x7E]/', ' ', $text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    public function drawHeader(string $title, string $subtitle): void {
        $this->appendCmd("0.118 0.251 0.686 rg");
        $this->appendCmd("35 " . ($this->y - 38) . " 525 42 re f");
        $this->appendCmd("1 1 1 rg");
        $this->appendCmd("BT /F2 13 Tf 45 " . ($this->y - 16) . " Td (" . self::pdfEsc($title) . ") Tj ET");
        $this->appendCmd("BT /F1 9 Tf 45 " . ($this->y - 30) . " Td (" . self::pdfEsc($subtitle . "  |  Generated: " . date('d M Y H:i')) . ") Tj ET");
        $this->appendCmd("0 0 0 rg");
        $this->y -= 55.0;
    }

    public function drawSectionTitle(string $title): void {
        $this->ensureSpace(30.0);
        $this->appendCmd("0.118 0.251 0.686 rg");
        $this->appendCmd("BT /F2 11 Tf {$this->leftMargin} {$this->y} Td (" . self::pdfEsc($title) . ") Tj ET");
        $this->appendCmd("0.8 0.85 0.92 RG 1 w {$this->leftMargin} " . ($this->y - 4) . " m 560 " . ($this->y - 4) . " l S");
        $this->appendCmd("0 0 0 rg 0 0 0 RG");
        $this->y -= 18.0;
    }

    public function drawTable(array $headers, array $rows, array $widths): void {
        $rowH = 16.0;
        $this->drawTableRow($headers, $widths, $rowH, true);
        foreach ($rows as $r) {
            if ($this->y - $rowH < $this->bottomMargin) {
                $this->addPage();
                $this->drawTableRow($headers, $widths, $rowH, true);
            }
            $this->drawTableRow($r, $widths, $rowH, false);
        }
        $this->y -= 10.0;
    }

    private function drawTableRow(array $cells, array $widths, float $rowH, bool $isHeader): void {
        $x = $this->leftMargin;
        $totalW = array_sum($widths);
        if ($isHeader) {
            $this->appendCmd("0.93 0.95 0.98 rg {$x} " . ($this->y - $rowH + 3) . " {$totalW} {$rowH} re f");
        }
        $this->appendCmd("0.85 0.87 0.90 RG 0.5 w {$x} " . ($this->y - $rowH + 3) . " {$totalW} {$rowH} re S");
        $this->appendCmd("0.1 0.12 0.16 rg");
        $font = $isHeader ? '/F2' : '/F1';
        $curX = $x;
        foreach ($cells as $i => $val) {
            $w = $widths[$i] ?? 100;
            $maxChars = max(6, (int)floor(($w - 8) / 4.6));
            $txt = strlen((string)$val) > $maxChars ? substr((string)$val, 0, $maxChars - 2) . '..' : (string)$val;
            $this->appendCmd("BT {$font} 8 Tf " . ($curX + 4) . " " . ($this->y - 9) . " Td (" . self::pdfEsc($txt) . ") Tj ET");
            $curX += $w;
        }
        $this->y -= $rowH;
    }

    public function save(string $outputPath): void {
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $pageCount = count($this->pages);
        $pageObjIds = [];
        $contentObjIds = [];
        $nextId = 5;
        for ($i = 0; $i < $pageCount; $i++) {
            $pageObjIds[] = $nextId++;
            $contentObjIds[] = $nextId++;
        }

        $kidsStr = implode(' ', array_map(fn($id) => "{$id} 0 R", $pageObjIds));
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [ {$kidsStr} ] /Count {$pageCount} >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";

        for ($i = 0; $i < $pageCount; $i++) {
            $pId = $pageObjIds[$i];
            $cId = $contentObjIds[$i];
            $footer = "BT /F1 7.5 Tf 35 22 Td (Page " . ($i + 1) . " of {$pageCount} — GRM Inventory Backup Report) Tj ET\n";
            $stream = $this->pages[$i] . $footer;
            $len = strlen($stream);
            $objects[] = "{$pId} 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$cId} 0 R >>\nendobj\n";
            $objects[] = "{$cId} 0 obj\n<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n";
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        file_put_contents($outputPath, $pdf);
    }
}
