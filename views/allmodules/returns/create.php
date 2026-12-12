<?php
// Production Unit Record Return & Exchange Form
$canEditPrice = isset($canEditPrice)
    ? (bool)$canEditPrice
    : (function_exists('hasPermission') ? hasPermission('production_billing', 'price_edit') : true);
$defaultUnitId = (int)($prodUnit['id'] ?? 0);
$defaultStaffId = (int)($defaultStaffId ?? (Auth::id() ?? 0));
$defaultStaffName = (string)($defaultStaffName ?? (Auth::user()['full_name'] ?? ''));
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-arrow-return-left text-danger me-2"></i>Customer Return &amp; Exchange Module
            </h4>
            <span class="text-muted small">Choose your return flow, scan any piece tag or product barcode, and stage items for inspection.</span>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= url('production/returns') ?>" class="btn btn-outline-secondary btn-sm fw-semibold shadow-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Returns Log
            </a>
        </div>
    </div>

    <!-- FLOW SELECTION: ONLY TWO FLOWS -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold text-dark mb-0">
                <i class="bi bi-diagram-2 text-primary me-2"></i>Select Return &amp; Exchange Flow
            </h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <!-- Flow 1: Fully Refunded -->
                <div class="col-md-6">
                    <label class="flow-option-card d-block p-3 border rounded-3 position-relative cursor-pointer transition-all active" id="cardFlowRefund" onclick="selectFlow('REFUND')">
                        <div class="d-flex align-items-center gap-3">
                            <div class="flow-icon-circle rounded-circle d-flex align-items-center justify-content-center bg-danger-subtle text-danger" style="width: 52px; height: 52px;">
                                <i class="bi bi-cash-coin fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <h6 class="fw-bold text-dark mb-0">Flow 1: Fully Refunded</h6>
                                    <span class="badge bg-danger text-white">Full Refund / Credit Note</span>
                                </div>
                                <p class="text-muted small mb-0">Customer returns purchased goods for money back, cash/UPI reimbursement, or a GST credit note voucher.</p>
                            </div>
                            <div>
                                <input type="radio" name="flow_radio" id="radioFlowRefund" value="REFUND" checked class="form-check-input fs-5">
                            </div>
                        </div>
                    </label>
                </div>

                <!-- Flow 2: Return Product Options -->
                <div class="col-md-6">
                    <label class="flow-option-card d-block p-3 border rounded-3 position-relative cursor-pointer transition-all" id="cardFlowExchange" onclick="selectFlow('EXCHANGE')">
                        <div class="d-flex align-items-center gap-3">
                            <div class="flow-icon-circle rounded-circle d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 52px; height: 52px;">
                                <i class="bi bi-arrow-left-right fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <h6 class="fw-bold text-dark mb-0">Flow 2: Return Product Options</h6>
                                    <span class="badge bg-primary text-white">Exchange / Replacement</span>
                                </div>
                                <p class="text-muted small mb-0">Customer returns garment for size replacement, alternate colorway, or product exchange.</p>
                            </div>
                            <div>
                                <input type="radio" name="flow_radio" id="radioFlowExchange" value="EXCHANGE" class="form-check-input fs-5">
                            </div>
                        </div>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- UNIVERSAL LIVE SCANNER & LOOKUP -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold text-dark mb-0">
                <i class="bi bi-upc-scan text-primary me-2"></i>Find an Invoice or Scan a Returned Item
            </h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-4 d-none">
                    <label for="returnSearchMode" class="form-label fw-bold text-dark mb-1">Search option</label>
                    <select id="returnSearchMode" class="form-select form-select-lg">
                        <option value="scan">Piece tag / QR / SKU</option>
                        <option value="bill">Invoice / bill number</option>
                        <option value="phone">Customer phone number</option>
                    </select>
                </div>
                <div class="col-lg-9 col-md-8">
                    <label class="form-label fw-bold text-dark mb-1" id="returnSearchLabel" for="universalScanInput">
                        Scan a piece tag, QR code, barcode, or SKU
                    </label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text bg-light text-primary border-primary-subtle">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" id="universalScanInput" class="form-control form-control-lg fw-bold font-monospace border-primary-subtle"
                               placeholder="Scan piece tag (e.g. PRD2611-0001), barcode, or SKU..."
                               autocomplete="off" autofocus>
                        <button type="button" class="btn btn-primary px-4 fw-bold shadow-sm" id="btnScanSearch" onclick="handleUniversalScan()">
                            <i class="bi bi-search me-1"></i> Search
                        </button>
                    </div>
                </div>
                <div class="col-lg-3 col-md-12">
                    <div id="lookupStatus" class="small text-muted py-2">
                        <i class="bi bi-info-circle me-1"></i> Choose bill number or customer phone to find an invoice.
                    </div>
                </div>
            </div>
            <div id="billSearchResults" class="list-group mt-3 d-none" aria-live="polite"></div>
            <div class="form-text mt-2">
                Each invoice can have only one active return or exchange. Invoices already processed are disabled.
            </div>

            <!-- Bill Info Banner (Hidden until loaded) -->
            <div id="billInfoBanner" class="alert alert-light border border-2 border-primary-subtle mt-3 mb-0 rounded-3 shadow-sm d-none">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <span class="badge bg-primary px-2 py-1 fs-6 font-monospace" id="bInfoNumber"></span>
                            <span class="badge bg-secondary-subtle text-secondary border" id="bInfoDate"></span>
                            <span class="badge bg-info-subtle text-info border" id="bInfoUnit"></span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-none" id="bInfoCouponBadge"></span>
                        </div>
                        <div class="text-muted small">
                            Customer / Company: <strong class="text-dark" id="bInfoCustomer"></strong> | Phone: <span class="fw-semibold" id="bInfoPhone"></span>
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="text-muted small d-block">Original Invoice Value</span>
                        <strong class="text-primary fs-4" id="bInfoTotal"></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN RETURN FORM (Hidden until bill loaded) -->
    <form method="POST" enctype="multipart/form-data" action="<?= url('production/returns/store') ?>" id="returnForm" class="d-none">
        <?= CSRF::field() ?>
        <input type="hidden" name="bill_id" id="hiddenBillId" value="">
        <input type="hidden" name="return_type" id="hiddenReturnType" value="REFUND">
        <input type="hidden" name="exchange_production_unit_id" id="exchangeProductionUnitId" value="<?= $defaultUnitId ?>">
        <input type="hidden" name="exchange_staff_id" value="<?= $defaultStaffId ?>">
        <input type="hidden" name="exchange_staff_name" value="<?= $escape($defaultStaffName) ?>">

        <!-- STEP: SELECT GARMENTS FOR RETURN -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-check2-square text-danger me-2"></i>Select Scanned Pieces / Items to Return
                    </h6>
                    <span class="text-muted small">Garment pieces scanned will be highlighted and checked automatically</span>
                </div>
                <div>
                    <span class="badge bg-secondary px-3 py-2 fs-6 shadow-sm" id="returnSelectedBadge">0 pieces selected (₹0.00)</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div id="fullyReturnedNotice" class="d-none m-3 alert alert-warning border-warning d-flex align-items-center mb-0">
                    <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
                    <div>
                        <strong>All items on this invoice have already been returned!</strong>
                        <div class="small">No remaining returnable pieces found on this bill.</div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="returnItemsTable">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th style="width: 50px;" class="text-center">Select</th>
                                <th>Product Style / Details</th>
                                <th>HSN</th>
                                <th class="text-center">Scanned Piece Tag</th>
                                <th class="text-end">Unit Price</th>
                                <th>Return Reason / Fault</th>
                            </tr>
                        </thead>
                        <tbody id="returnItemsTbody">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- EXCHANGE REPLACEMENT PROMPT (shown in EXCHANGE mode before any return checkbox is ticked) -->
        <div id="exchangeSelectPrompt" class="alert alert-primary border-primary-subtle d-none align-items-center gap-2 mb-4 shadow-sm">
            <i class="bi bi-upc-scan fs-4 text-primary"></i>
            <div>
                <strong>Select a piece checkbox above</strong> to unlock the <strong>Production Inventory QR Scanner</strong> and <strong>POS Exchange Billing</strong> section.
            </div>
        </div>

        <!-- EXCHANGE POS SCANNER + CART + SETTLEMENT (Image 3 + Image 2; shown ONLY when Flow 2 & >=1 item checked) -->
        <div id="exchangePosSection" class="d-none mb-4">
            <!-- IMAGE 3: Scan Production Inventory QR Card -->
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-header bg-white fw-semibold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-upc-scan me-2 text-primary"></i>Scan Production Inventory QR</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Hardware Scanner Ready</span>
                </div>
                <div class="card-body p-3">
                    <div class="p-3 border rounded-3 bg-light">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <label class="form-label fw-bold mb-0 text-dark" for="exchangeInventorySearch">
                                <i class="bi bi-qr-code-scan text-success me-1"></i>Scan Finished Goods Barcode / Piece QR Tag
                            </label>
                            <span class="small text-muted">Auto-adds on hardware scanner enter</span>
                        </div>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white text-success border-success-subtle"><i class="bi bi-qr-code fs-4"></i></span>
                            <input type="text" id="exchangeInventorySearch" class="form-control fw-bold font-monospace border-success-subtle" autocomplete="off" placeholder="Scan finished-goods piece tag (e.g. PRD2611-0001) or Variant ID / Barcode...">
                            <button class="btn btn-success fw-bold px-4" type="button" id="exchangeScanAddButton"><i class="bi bi-plus-circle me-1"></i>Scan / Add</button>
                            <button type="button" class="btn btn-primary fw-semibold px-3" id="btnOpenExchangeStockModal" data-bs-toggle="modal" data-bs-target="#exchangeStockPickerModal">
                                <i class="bi bi-boxes me-1"></i>Stock
                            </button>
                        </div>
                    </div>
                    <div id="exchangeSearchResults" class="list-group mt-2"></div>
                    <div id="exchangeCartMessage" class="small text-muted mt-2">Only unbilled, available finished-goods QR labels that passed QC can be added.</div>
                </div>
            </div>

            <!-- Replacement Items Cart Table -->
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-bag-plus text-success me-2"></i>Exchange Replacement Items (New POS Bill)
                    </h6>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1" id="exchangeCartCountBadge">0 replacement piece(s)</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="exchangeBillingCartTable" style="min-width: 1080px;">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th style="min-width: 220px;">Product &amp; Details</th>
                                <th class="text-center" style="min-width: 130px;">Qty</th>
                                <th class="text-end text-nowrap" style="min-width: 86px;">MRP</th>
                                <th class="text-end text-nowrap" style="min-width: 88px;">Disc %</th>
                                <th class="text-end text-nowrap" style="min-width: 108px;">Price / Pc<br><small class="<?= $canEditPrice ? 'text-muted fw-normal' : 'text-warning fw-semibold' ?>"><?= $canEditPrice ? 'incl. tax' : 'Locked' ?></small></th>
                                <th class="text-center text-nowrap" style="min-width: 90px;">HSN</th>
                                <th style="min-width: 156px;">GST Details</th>
                                <th class="text-end text-nowrap" style="min-width: 84px;">Tax</th>
                                <th class="text-end text-nowrap" style="min-width: 96px;">Total</th>
                                <th style="width: 44px;"></th>
                            </tr>
                        </thead>
                        <tbody id="exchangeBillCart">
                            <tr><td colspan="10" class="text-center text-muted py-4"><i class="bi bi-qr-code-scan fs-2 d-block mb-2 text-secondary"></i>Scan replacement finished-goods QR tags above to calculate exchange billing.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- IMAGE 2: POS Billing Payment & Summary Card -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <div class="row g-4 align-items-start">
                        <!-- Left Side: Bill Date, Payment Method, Payment Status, Cash Given / Change, Notes -->
                        <div class="col-lg-7 border-end-lg pe-lg-4">
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark mb-1" for="exchangeBillDate"><i class="bi bi-calendar3 text-primary me-1"></i>Bill date</label>
                                    <input class="form-control" type="date" name="exchange_bill_date" id="exchangeBillDate" value="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark mb-1" for="exchangePaymentMethod"><i class="bi bi-credit-card text-primary me-1"></i>Payment method</label>
                                    <select class="form-select fw-semibold" name="exchange_payment_method" id="exchangePaymentMethod" autocomplete="off">
                                        <option value="CASH" selected>Cash</option>
                                        <option value="UPI">UPI</option>
                                        <option value="CASH_UPI">Cash + UPI</option>
                                        <option value="CARD">Card</option>
                                        <option value="NET_BANKING">Net Banking</option>
                                        <option value="CREDIT">Credit</option>
                                    </select>
                                </div>
                            </div>

                            <input type="hidden" name="exchange_payment_status" id="exchangePaymentStatusInput" value="PAID">

                            <!-- Even Swap / Store Credit Covered Notice -->
                            <div id="exZeroPayableNotice" class="alert alert-success border-success-subtle py-2 px-3 mb-3 small d-none">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                <span id="exZeroPayableNoticeText">Net payable is ₹0.00 — covered completely by Return Credit.</span>
                            </div>

                            <!-- Split Cash + UPI -->
                            <div id="exSplitPaymentFields" class="row g-2 mb-3 d-none">
                                <div class="col-6"><label class="form-label small" for="exCashAmount">Cash amount</label><input class="form-control font-monospace text-end" type="text" inputmode="decimal" autocomplete="off" name="exchange_cash_amount" id="exCashAmount" value="0.00" oninput="updateExCashAndChange()"></div>
                                <div class="col-6"><label class="form-label small" for="exUpiAmount">UPI / GPay amount</label><input class="form-control font-monospace text-end" type="text" inputmode="decimal" autocomplete="off" name="exchange_upi_amount" id="exUpiAmount" value="0.00" oninput="updateExCashAndChange()"></div>
                                <div class="col-12"><small class="text-muted" id="exSplitBalanceHelp">Cash and UPI / GPay amounts must equal the payable amount.</small></div>
                            </div>

                            <!-- UPI Reference & Screenshot -->
                            <div id="exUpiPaymentFields" class="mb-3 p-3 bg-light rounded-3 border d-none">
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="form-label small text-muted" for="exUpiReference">UPI / GPay reference</label>
                                        <input class="form-control font-monospace" name="exchange_upi_reference" id="exUpiReference" maxlength="150" placeholder="e.g. 12-digit UTR number">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small text-muted" for="exUpiPaymentScreenshot">GPay payment screenshot <span class="fw-normal">(optional)</span></label>
                                        <input class="form-control" type="file" name="exchange_upi_payment_screenshot" id="exUpiPaymentScreenshot" accept="image/jpeg,image/png,image/webp,image/avif">
                                        <small class="text-muted">JPG, PNG, WEBP, or AVIF; max 5 MB.</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Cash Given & Change Calculator -->
                            <div class="p-3 bg-light rounded-3 border" id="exCashCalculatorBox">
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark mb-1" for="exCashGivenInput">
                                            <i class="bi bi-cash-stack text-success me-1"></i>Cash Given by Customer (₹) <span class="text-danger" id="exCashRequiredStar">*</span>
                                        </label>
                                        <input type="text" inputmode="decimal" autocomplete="off" name="exchange_cash_given" id="exCashGivenInput"
                                               class="form-control form-control-lg text-end fw-bold font-monospace fs-5 border-success-subtle"
                                               placeholder="0.00" value="" oninput="updateExCashAndChange()">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark mb-1" for="exChangeToReturnInput">
                                            <i class="bi bi-arrow-return-left text-primary me-1"></i>Change to Return (₹)
                                        </label>
                                        <input type="text" inputmode="decimal" name="exchange_change_returned" id="exChangeToReturnInput"
                                               class="form-control form-control-lg text-end fw-bold font-monospace text-success fs-5 bg-white border-2"
                                               readonly value="0.00">
                                    </div>
                                    <div class="col-12 mt-1">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div id="exChangeStatusHelp" class="small text-muted">
                                                Any cash above the payable amount is calculated as change to return.
                                            </div>
                                            <div class="d-flex gap-1">
                                                <button type="button" class="btn btn-xs btn-outline-success px-2 py-1 shadow-xs fw-semibold" onclick="setExQuickCash('EXACT')">Exact Total</button>
                                                <button type="button" class="btn btn-xs btn-outline-secondary px-2 py-1 shadow-xs font-monospace" onclick="setExQuickCash(500)">₹500</button>
                                                <button type="button" class="btn btn-xs btn-outline-secondary px-2 py-1 shadow-xs font-monospace" onclick="setExQuickCash(1000)">₹1000</button>
                                                <button type="button" class="btn btn-xs btn-outline-secondary px-2 py-1 shadow-xs font-monospace" onclick="setExQuickCash(2000)">₹2000</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Notes / Terms / Reference -->
                            <div class="mt-3">
                                <label class="form-label fw-semibold text-dark mb-1" for="exBillNotes">Notes / Terms / Reference</label>
                                <textarea name="exchange_bill_notes" id="exBillNotes" class="form-control" rows="2" placeholder="Customer order notes, PO reference, delivery instructions..."></textarea>
                            </div>
                        </div>

                        <!-- Right Side: Financial & Exchange Credit Summary -->
                        <div class="col-lg-5 ps-lg-3">
                            <div class="d-flex justify-content-between py-1 text-muted small">
                                <span>Gross / MRP</span>
                                <strong id="exGrossTotal" class="text-dark font-monospace">₹0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between py-1 text-muted small">
                                <span>Discount</span>
                                <strong id="exDiscountTotal" class="text-success font-monospace">₹0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between py-1 text-muted small">
                                <span>Taxable Base</span>
                                <strong id="exSubtotal" class="text-dark font-monospace">₹0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between py-1 text-muted small">
                                <span>Total GST (Incl.)</span>
                                <strong id="exTaxTotal" class="text-info font-monospace">₹0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between py-1 text-muted small">
                                <span>Current Buying Amount</span>
                                <strong id="exReplacementTotal" class="text-dark font-monospace">₹0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between py-1 text-success small">
                                <span><i class="bi bi-arrow-return-left me-1"></i>Returned Product Paid Amount</span>
                                <strong id="exReturnCreditTotal" class="text-success font-monospace">-₹0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between py-1 small d-none" id="exTallyDiffRow">
                                <span id="exTallyDiffLabel">Tally (Paid − Buying)</span>
                                <strong id="exTallyDiffValue" class="font-monospace">₹0.00</strong>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center py-2">
                                <span class="fw-bold fs-5 text-dark" id="exTotalLabel">Customer Payment</span>
                                <strong id="exGrandTotal" class="text-primary fs-3 font-monospace">₹0.00</strong>
                            </div>
                            <div id="exScenarioBadge" class="small mb-2"></div>
                            <div id="exStoreCreditBanner" class="alert alert-info border-info-subtle py-2 px-3 small d-none mb-3">
                                <i class="bi bi-ticket-perforated-fill me-1"></i>
                                <strong>Customer Store Credit Generated:</strong> <span id="exStoreCreditAmount" class="fw-bold">₹0.00</span>
                                <div class="text-muted mt-1" style="font-size: 11px;">No automatic cash refund; a traceable store-credit code will be issued for future POS billing.</div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-2 mt-3 flex-wrap">
                                <a class="btn btn-outline-secondary px-3 py-2 fw-semibold" href="<?= url('production/returns') ?>">Cancel</a>
                                <button type="submit" class="btn btn-primary btn-lg px-4 py-2 fw-bold shadow-sm" id="btnSubmitExchangeBill">
                                    <i class="bi bi-check2-circle me-1"></i>Create Bill &amp; Record Exchange
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STAGING & SETTLEMENT SETTINGS -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="bi bi-sliders text-primary me-2"></i>Settlement &amp; Staging Details
                </h6>
            </div>
            <div class="card-body p-4">
                <!-- IMPORTANT NOTICE REGARDING TRIAGE FLOW -->
                <div class="alert alert-info border-info d-flex align-items-center mb-4">
                    <i class="bi bi-shield-check fs-3 me-3 text-info"></i>
                    <div>
                        <strong class="text-dark">Staging &amp; Quality Inspection Policy:</strong>
                        <div class="small text-muted">
                            Returned pieces will <strong>not</strong> be credited directly into available stock. Once submitted, they are queued into the <strong>Return Staging Queue</strong>. The warehouse manager will inspect each piece and choose whether to <strong>Add to Stock</strong> (resellable) or move to the <strong>Damage Module</strong>.
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <!-- Flow 1 Fields: Fully Refunded -->
                    <div class="col-md-6" id="fieldRefundModeContainer">
                        <label class="form-label fw-bold text-dark mb-1">Refund / Settlement Mode *</label>
                        <select name="refund_mode" class="form-select fw-semibold" id="selectRefundMode" required>
                            <option value="STORE_CREDIT">GST Credit Note (Store Credit for next bill)</option>
                            <option value="CASH">Cash Refund</option>
                            <option value="UPI">UPI / Digital Payment</option>
                            <option value="BANK_TRANSFER">Direct Bank Transfer / NEFT</option>
                        </select>
                        <small class="text-muted">Specifies how the monetary refund or ledger balance is credited.</small>
                    </div>

                    <!-- Flow 2 Fields: Return Product Options (Exchange) -->
                    <div class="col-md-6 d-none" id="fieldExchangeNotesContainer">
                        <label class="form-label fw-bold text-dark mb-1">Exchange Specification / Notes <span class="text-muted fw-normal small">(optional when replacement QR scanned)</span></label>
                        <input type="text" name="exchange_notes" class="form-control" id="inputExchangeNotes" 
                               placeholder="e.g. Size M swap requested, or color Navy Blue replacement...">
                        <small class="text-muted">Optional details saved on the exchange record.</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-dark mb-1">Supervisor / Management Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Approved by Production Floor Supervisor / Store Manager">
                        <small class="text-muted">Optional notes saved on the return record.</small>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-light p-3 d-flex justify-content-between align-items-center" id="returnFormFooter">
                <a href="<?= url('production/returns') ?>" class="btn btn-outline-secondary px-3">Cancel</a>
                <button type="submit" class="btn btn-danger px-4 py-2 fw-semibold shadow-sm" id="btnSubmitReturn">
                    <i class="bi bi-box-arrow-in-down-left me-1"></i> Record Return &amp; Send to Staging
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Complementary Product Charge Choice Modal for Exchange Scan -->
<div class="modal fade" id="exComplementaryChoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 bg-info-subtle py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-info text-dark fw-bold px-2.5 py-1"><i class="bi bi-gift-fill me-1"></i>Complementary Product</span>
                    <h6 class="mb-0 fw-bold text-dark">Choose Billing Option</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <h5 class="fw-bold text-dark mb-1" id="exCompModalProductName">Complementary Item</h5>
                <div class="small text-muted mb-3" id="exCompModalProductMeta"></div>
                <div class="row g-2">
                    <div class="col-6">
                        <button type="button" class="btn btn-info w-100 py-2.5 fw-bold rounded-3 shadow-sm" id="exBtnCompChoiceFree">
                            <i class="bi bi-gift-fill me-1"></i> Free (&#8377;0.00)
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="btn btn-primary w-100 py-2.5 fw-bold rounded-3 shadow-sm" id="exBtnCompChoicePay">
                            <i class="bi bi-cash-coin me-1"></i> Pay (<span id="exCompModalPayBtnAmt">&#8377;0.00</span>)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.flow-option-card {
    border: 2px solid #e9ecef !important;
    background-color: #fff;
    transition: all 0.2s ease-in-out;
}
.flow-option-card:hover {
    border-color: #0d6efd !important;
    background-color: #f8faff;
}
.flow-option-card.active {
    border-color: #dc3545 !important;
    background-color: #fff8f8;
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.12);
}
.flow-option-card.active.exchange-active {
    border-color: #0d6efd !important;
    background-color: #f0f7ff;
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.12);
}
.highlight-row {
    background-color: #e8f5e9 !important;
    transition: background-color 0.5s ease;
}
</style>

<script>
let currentLoadedBill = null;
let currentFlow = 'REFUND';

function showBillOptions(bills) {
    const results = document.getElementById('billSearchResults');
    const input = document.getElementById('universalScanInput');
    results.innerHTML = '';

    bills.forEach(bill => {
        const alreadyReturned = !!bill.active_return_id;
        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3';
        option.disabled = alreadyReturned;

        const details = document.createElement('span');
        details.className = 'text-start';
        const title = document.createElement('strong');
        title.className = 'd-block';
        title.textContent = bill.bill_number || 'Invoice';
        const subtitle = document.createElement('small');
        subtitle.className = 'text-muted';
        subtitle.textContent = `${bill.customer_name || bill.company_name || 'Customer'} · ${bill.customer_phone || bill.company_phone || 'No phone'} · ${bill.bill_date || ''}`;
        details.append(title, subtitle);

        const status = document.createElement('span');
        status.className = alreadyReturned ? 'badge bg-secondary' : 'badge bg-primary';
        status.textContent = alreadyReturned
            ? `Already processed${bill.active_return_number ? `: ${bill.active_return_number}` : ''}`
            : `Select · ${formatCurrency(Number(bill.total_amount || 0))}`;

        option.append(details, status);
        if (!alreadyReturned) {
            option.addEventListener('click', function () {
                input.dataset.selectedBillId = String(bill.id);
                handleUniversalScan();
            });
        }
        results.appendChild(option);
    });

    results.classList.remove('d-none');
}

function selectFlow(flow) {
    currentFlow = flow;
    document.getElementById('hiddenReturnType').value = flow;

    const cardRefund = document.getElementById('cardFlowRefund');
    const cardExchange = document.getElementById('cardFlowExchange');
    const radioRefund = document.getElementById('radioFlowRefund');
    const radioExchange = document.getElementById('radioFlowExchange');
    const refundContainer = document.getElementById('fieldRefundModeContainer');
    const exchangeContainer = document.getElementById('fieldExchangeNotesContainer');
    const btnSubmit = document.getElementById('btnSubmitReturn');

    if (flow === 'EXCHANGE') {
        cardRefund.classList.remove('active');
        cardExchange.classList.add('active', 'exchange-active');
        radioExchange.checked = true;
        refundContainer.classList.add('d-none');
        exchangeContainer.classList.remove('d-none');
        btnSubmit.className = 'btn btn-primary px-4 py-2 fw-semibold shadow-sm';
        btnSubmit.innerHTML = '<i class="bi bi-arrow-left-right me-1"></i> Record Exchange & Send to Staging';
    } else {
        cardExchange.classList.remove('active', 'exchange-active');
        cardRefund.classList.add('active');
        radioRefund.checked = true;
        refundContainer.classList.remove('d-none');
        exchangeContainer.classList.add('d-none');
        btnSubmit.className = 'btn btn-danger px-4 py-2 fw-semibold shadow-sm';
        btnSubmit.innerHTML = '<i class="bi bi-box-arrow-in-down-left me-1"></i> Record Return & Send to Staging';
    }
    syncExchangeSectionVisibility();
}

function handleUniversalScan() {
    const input = document.getElementById('universalScanInput');
    const q = input.value.trim();
    const qTrim = (typeof query !== 'undefined' ? String(query) : '').trim();
    const searchMode = /^\d{7,15}$/.test(qTrim)
        ? 'phone'
        : (/^(inv|bill|po|pos)/i.test(qTrim) ? 'bill' : 'scan');
    const selectedBillId = input.dataset.selectedBillId || '';
    if (!selectedBillId && !q) {
        const prompts = {
            bill: 'Enter an invoice or bill number.',
            phone: 'Enter the customer phone number.',
            scan: 'Scan or enter a piece tag, QR code, or Variant ID.'
        };
        alert(prompts[searchMode] || prompts.scan);
        return;
    }

    // If bill already loaded, first check if tag or SKU matches items currently in table
    if (currentLoadedBill && searchMode === 'scan' && !selectedBillId) {
        const upperQ = q.toUpperCase();
        // Check if an individual tag matches
        const tagCheckbox = document.getElementById('chk_tag_' + upperQ) || document.getElementById('chk_tag_' + q);
        if (tagCheckbox) {
            if (tagCheckbox.disabled) {
                showScanAlert('Piece tag ' + q + ' was already returned previously!', 'warning');
            } else {
                tagCheckbox.checked = true;
                const row = tagCheckbox.closest('tr');
                if (row) {
                    row.classList.add('highlight-row');
                    row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(() => row.classList.remove('highlight-row'), 2000);
                }
                calcReturnTotals();
                showScanAlert('Piece tag ' + q + ' scanned and selected!', 'success');
                document.getElementById('universalScanInput').value = '';
                return;
            }
        }
    }

    // Otherwise, perform server lookup
    const statusEl = document.getElementById('lookupStatus');
    statusEl.innerHTML = '<span class="spinner-border spinner-border-sm text-primary me-1"></span> Searching server...';
    const results = document.getElementById('billSearchResults');
    results.classList.add('d-none');
    results.innerHTML = '';

    if (!selectedBillId) {
        currentLoadedBill = null;
        document.getElementById('hiddenBillId').value = '';
        document.getElementById('billInfoBanner').classList.add('d-none');
        document.getElementById('returnForm').classList.add('d-none');
    }

    let lookupUrl = '<?= url("allmodules/returns/lookup") ?>';
    if (selectedBillId) {
        delete input.dataset.selectedBillId;
        lookupUrl += '?type=select&bill_id=' + encodeURIComponent(selectedBillId);
    } else {
        lookupUrl += '?type=' + encodeURIComponent(searchMode) + '&q=' + encodeURIComponent(q);
    }

    fetch(lookupUrl, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(async res => {
            const rawText = await res.text();
            let parsed;
            try {
                parsed = JSON.parse(rawText);
            } catch (parseErr) {
                throw new Error('Server returned an unexpected response (HTTP ' + res.status + ').');
            }
            if (!res.ok && parsed && parsed.message) {
                throw new Error(parsed.message);
            }
            return parsed;
        })
        .then(data => {
            if (!data.success) {
                statusEl.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i> ' + (data.message || 'Not found') + '</span>';
                return;
            }

            if (Array.isArray(data.bill_options)) {
                showBillOptions(data.bill_options);
                const count = data.bill_options.length;
                statusEl.innerHTML = `<span class="text-success"><i class="bi bi-check-circle me-1"></i>${count} invoice${count === 1 ? '' : 's'} found. Select one to continue.</span>`;
                return;
            }

            statusEl.innerHTML = '<span class="text-success"><i class="bi bi-check-circle me-1"></i> Bill loaded successfully!</span>';
            currentLoadedBill = data.bill;

            const b = data.bill;
            results.classList.add('d-none');
            document.getElementById('hiddenBillId').value = b.id;
            document.getElementById('bInfoNumber').textContent = b.bill_number;
            document.getElementById('bInfoDate').textContent = b.bill_date;
            document.getElementById('bInfoUnit').textContent = b.production_unit_id ? ('PU-' + b.production_unit_id) : 'Main Plant';
            document.getElementById('bInfoCustomer').textContent = b.customer_name || b.company_name || 'B2B Client';
            document.getElementById('bInfoPhone').textContent = b.customer_phone || b.company_phone || '-';
            document.getElementById('bInfoTotal').textContent = '₹' + parseFloat(b.total_amount).toFixed(2);
            const couponBadge = document.getElementById('bInfoCouponBadge');
            if (couponBadge) {
                if (b.applied_coupon_code) {
                    const discAmt = parseFloat(b.coupon_discount_amount || 0);
                    const modeTxt = (b.coupon_mode === 'PRODUCT') ? 'Buy Product' : 'Bill Discount';
                    couponBadge.innerHTML = `<i class="bi bi-ticket-perforated-fill me-1"></i>Coupon: ${b.applied_coupon_code}${discAmt > 0 ? ' (-₹' + discAmt.toFixed(2) + ')' : ''} · ${modeTxt}`;
                    couponBadge.classList.remove('d-none');
                } else {
                    couponBadge.textContent = '';
                    couponBadge.classList.add('d-none');
                }
            }
            document.getElementById('billInfoBanner').classList.remove('d-none');

            // Render items
            const tbody = document.getElementById('returnItemsTbody');
            tbody.innerHTML = '';

            const fullyReturnedNotice = document.getElementById('fullyReturnedNotice');
            const btnSubmit = document.getElementById('btnSubmitReturn');

            if (data.is_fully_returned) {
                fullyReturnedNotice.classList.remove('d-none');
                btnSubmit.disabled = true;
                btnSubmit.dataset.blocked = "1";
            } else {
                fullyReturnedNotice.classList.add('d-none');
                btnSubmit.disabled = false;
                delete btnSubmit.dataset.blocked;
            }

            let hasItems = false;
            let targetRowToHighlight = null;

            data.items.forEach(item => {
                const paidUnitPrice = parseFloat(item.paid_unit_price ?? item.unit_price ?? 0);
                const listUnitPrice = parseFloat(item.unit_price ?? 0);
                const hasCouponAdj = listUnitPrice > paidUnitPrice + 0.009;
                const priceCellHtml = hasCouponAdj
                    ? `${formatCurrency(paidUnitPrice)}<div class="small text-muted text-decoration-line-through">${formatCurrency(listUnitPrice)}</div>`
                    : formatCurrency(paidUnitPrice);
                const tags = item.tags || [];
                if (tags.length > 0) {
                    tags.forEach((tagObj) => {
                        hasItems = true;
                        const tr = document.createElement('tr');
                        const isReturned = !!tagObj.is_returned;
                        const isScannedMatch = (data.scanned_tag && data.scanned_tag.toUpperCase() === tagObj.tag_code.toUpperCase());

                        tr.id = 'row_tag_' + tagObj.tag_code;
                        tr.innerHTML = `
                            <td class="text-center">
                                ${isReturned ? '<span class="badge bg-secondary-subtle text-secondary border px-2 py-1"><i class="bi bi-check2"></i> Returned</span>' : `
                                    <input type="checkbox" name="selected_tags[]" value="${tagObj.tag_code}" 
                                           class="form-check-input return-checkbox" id="chk_tag_${tagObj.tag_code}" 
                                           onchange="calcReturnTotals()" data-price="${paidUnitPrice}" 
                                           ${isScannedMatch ? 'checked' : ''}>
                                    <input type="hidden" name="tags[${tagObj.tag_code}][bill_item_id]" value="${item.id}">
                                    <input type="hidden" name="tags[${tagObj.tag_code}][tag_code]" value="${tagObj.tag_code}">
                                `}
                            </td>
                            <td>
                                <strong class="text-dark">${item.product_name}</strong>
                                ${Number(item.is_coupon_product || 0) === 1 ? `<span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-2"><i class="bi bi-ticket-perforated-fill me-1"></i>Coupon Applied${b.applied_coupon_code ? ' (' + b.applied_coupon_code + ')' : ''}</span>` : ''}
                                <div class="small text-muted">${item.size_name ? 'Size: ' + item.size_name : ''} ${item.color_name ? '· Color: ' + item.color_name : ''}</div>
                            </td>
                            <td><span class="badge bg-light text-dark border font-monospace">${item.hsn_code || '6109'}</span></td>
                            <td class="text-center">
                                <span class="font-monospace badge bg-dark text-white px-2 py-1 fs-6">${tagObj.tag_code}</span>
                            </td>
                            <td class="text-end fw-semibold">${priceCellHtml}</td>
                            <td>
                                <input type="text" name="tags[${tagObj.tag_code}][reason]" class="form-control form-control-sm" 
                                       placeholder="Reason (e.g. Size fitting, exchange, flaw)" 
                                       value="Customer return" ${isReturned ? 'disabled' : ''}>
                            </td>
                        `;
                        tbody.appendChild(tr);

                        if (isScannedMatch) {
                            targetRowToHighlight = tr;
                        }
                    });
                } else {
                    hasItems = true;
                    const tr = document.createElement('tr');
                    const remQty = parseInt(item.remaining_qty ?? item.quantity);
                    const isFullyReturned = remQty <= 0;
                    const isSkuMatch = (data.scanned_sku && data.scanned_sku.toUpperCase() === (item.sku || '').toUpperCase());

                    tr.id = 'row_item_' + item.id;
                    tr.innerHTML = `
                        <td class="text-center">
                            ${isFullyReturned ? '<span class="badge bg-secondary-subtle text-secondary border px-2 py-1"><i class="bi bi-check2"></i> Returned</span>' : `
                                <input type="checkbox" name="selected_items[]" value="${item.id}" 
                                       class="form-check-input return-checkbox" id="chk_item_${item.id}" 
                                       onchange="calcReturnTotals()" data-price="${paidUnitPrice}"
                                       ${isSkuMatch ? 'checked' : ''}>
                            `}
                        </td>
                        <td>
                            <strong class="text-dark">${item.product_name}</strong>
                            ${Number(item.is_coupon_product || 0) === 1 ? `<span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-2"><i class="bi bi-ticket-perforated-fill me-1"></i>Coupon Applied${b.applied_coupon_code ? ' (' + b.applied_coupon_code + ')' : ''}</span>` : ''}
                            <div class="small text-muted">${item.size_name ? 'Size: ' + item.size_name : ''} ${item.color_name ? '· Color: ' + item.color_name : ''}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border font-monospace">${item.hsn_code || '6109'}</span></td>
                        <td class="text-center">
                            ${isFullyReturned ? '<span class="text-muted small">0 / ' + item.quantity + ' pcs</span>' : `
                                <div class="input-group input-group-sm" style="width: 110px; margin: 0 auto;">
                                    <input type="number" min="1" max="${remQty}" name="items[${item.id}][qty]" id="qty_item_${item.id}" value="1" class="form-control text-center" onchange="calcReturnTotals()">
                                    <span class="input-group-text small text-muted">/ ${remQty}</span>
                                </div>
                            `}
                        </td>
                        <td class="text-end fw-semibold">${priceCellHtml}</td>
                        <td>
                            <input type="text" name="items[${item.id}][reason]" class="form-control form-control-sm" 
                                   placeholder="Reason" value="Customer return" ${isFullyReturned ? 'disabled' : ''}>
                        </td>
                    `;
                    tbody.appendChild(tr);

                    if (isSkuMatch) {
                        targetRowToHighlight = tr;
                    }
                }
            });

            document.getElementById('returnForm').classList.remove('d-none');
            const exUnitEl = document.getElementById('exchangeProductionUnitId');
            if (exUnitEl && b.production_unit_id) {
                exUnitEl.value = b.production_unit_id;
            }
            if (typeof resetExchangeCart === 'function') {
                resetExchangeCart();
            }
            calcReturnTotals();

            if (targetRowToHighlight) {
                targetRowToHighlight.classList.add('highlight-row');
                targetRowToHighlight.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => targetRowToHighlight.classList.remove('highlight-row'), 2000);
            }

            document.getElementById('universalScanInput').value = '';
            document.getElementById('universalScanInput').focus();
        })
        .catch(err => {
            statusEl.innerHTML = '<span class="text-danger">Error: ' + err.message + '</span>';
        });
}

function showScanAlert(msg, type) {
    const statusEl = document.getElementById('lookupStatus');
    const colorClass = type === 'success' ? 'text-success' : (type === 'warning' ? 'text-warning' : 'text-danger');
    const icon = type === 'success' ? 'bi-check-circle' : (type === 'warning' ? 'bi-exclamation-triangle' : 'bi-x-circle');
    statusEl.innerHTML = `<span class="${colorClass} fw-semibold"><i class="bi ${icon} me-1"></i> ${msg}</span>`;
}

let currentReturnSelectedCount = 0;
let currentReturnCreditTotal = 0.0;
let exLastNetPayable = 0.0;
let exLastReplacementTotal = 0.0;
const exCanEditPrice = <?= $canEditPrice ? 'true' : 'false' ?>;
const exchangeCart = new Map();

function syncExchangeSectionVisibility() {
    const isExchange = currentFlow === 'EXCHANGE';
    const hasBill = !!currentLoadedBill;
    const hasChecked = currentReturnSelectedCount > 0;
    const promptEl = document.getElementById('exchangeSelectPrompt');
    const posSecEl = document.getElementById('exchangePosSection');
    const formFooter = document.getElementById('returnFormFooter');

    if (promptEl) {
        const showPrompt = isExchange && hasBill && !hasChecked;
        promptEl.classList.toggle('d-none', !showPrompt);
        promptEl.classList.toggle('d-flex', showPrompt);
    }
    if (posSecEl) {
        posSecEl.classList.toggle('d-none', !(isExchange && hasBill && hasChecked));
    }
    if (formFooter) {
        formFooter.classList.toggle('d-none', isExchange && hasBill && hasChecked && exchangeCart.size > 0);
    }
}

function calcReturnTotals() {
    let totalPcs = 0;
    let totalAmount = 0.0;

    document.querySelectorAll('input[name="selected_tags[]"]:checked').forEach(cb => {
        totalPcs += 1;
        totalAmount += parseFloat(cb.dataset.price || 0);
    });

    document.querySelectorAll('input[name="selected_items[]"]:checked').forEach(cb => {
        const itemId = cb.value;
        const qtyInput = document.getElementById('qty_item_' + itemId);
        const qty = qtyInput ? parseInt(qtyInput.value || 1) : 1;
        totalPcs += qty;
        totalAmount += qty * parseFloat(cb.dataset.price || 0);
    });

    currentReturnSelectedCount = totalPcs;
    currentReturnCreditTotal = Math.round(totalAmount * 100) / 100;

    const badge = document.getElementById('returnSelectedBadge');
    if (badge) {
        badge.textContent = `${totalPcs} piece(s) selected (${formatCurrency(currentReturnCreditTotal)})`;
        badge.className = totalPcs > 0 ? 'badge bg-success px-3 py-2 fs-6 shadow-sm' : 'badge bg-secondary px-3 py-2 fs-6 shadow-sm';
    }

    const btnSubmit = document.getElementById('btnSubmitReturn');
    if (btnSubmit && !btnSubmit.dataset.blocked) {
        btnSubmit.disabled = (totalPcs === 0);
    }

    syncExchangeSectionVisibility();
    updateExchangeTotals();
}

function exSanitizeNumeric(rawValue, allowDecimal = true) {
    let cleaned = String(rawValue ?? '').replace(allowDecimal ? /[^0-9.]/g : /[^0-9]/g, '');
    if (!allowDecimal) return cleaned;
    const dotIndex = cleaned.indexOf('.');
    if (dotIndex !== -1) {
        cleaned = cleaned.slice(0, dotIndex + 1) + cleaned.slice(dotIndex + 1).replace(/\./g, '');
    }
    return cleaned;
}

function resetExchangeCart() {
    exchangeCart.clear();
    renderExchangeCart();
}

function exGetSelectedPaymentStatus() {
    return 'PAID';
}

function exGetEffectivePayableTarget(total) {
    return total > 0 ? total : 0;
}

function updateExPaymentFields() {
    const pm = document.getElementById('exchangePaymentMethod')?.value || 'CASH';
    const hasPayable = exLastNetPayable > 0;
    const usesUpi = hasPayable && ['UPI', 'CASH_UPI'].includes(pm);
    const usesSplit = hasPayable && pm === 'CASH_UPI';

    const splitEl = document.getElementById('exSplitPaymentFields');
    const upiEl = document.getElementById('exUpiPaymentFields');
    const upiRef = document.getElementById('exUpiReference');
    const cashAmt = document.getElementById('exCashAmount');
    const upiAmt = document.getElementById('exUpiAmount');
    const cashBox = document.getElementById('exCashCalculatorBox');
    const cashReqStar = document.getElementById('exCashRequiredStar');
    const zeroNotice = document.getElementById('exZeroPayableNotice');
    const zeroNoticeTxt = document.getElementById('exZeroPayableNoticeText');

    if (splitEl) splitEl.classList.toggle('d-none', !usesSplit);
    if (upiEl) upiEl.classList.toggle('d-none', !usesUpi);
    if (cashAmt) cashAmt.required = usesSplit;
    if (upiAmt) upiAmt.required = usesSplit;
    if (upiRef) upiRef.required = usesUpi;

    // Always keep Cash Given / Change to Return visible
    if (cashBox) cashBox.classList.remove('d-none');
    if (cashReqStar) cashReqStar.classList.toggle('d-none', !hasPayable);
    if (zeroNotice && zeroNoticeTxt) {
        const showBanner = exchangeCart.size > 0;
        zeroNotice.classList.toggle('d-none', !showBanner);
        if (showBanner) {
            const storeCredit = Math.max(0, Math.round((currentReturnCreditTotal - exLastReplacementTotal) * 100) / 100);
            if (hasPayable) {
                zeroNotice.className = 'alert alert-primary border-primary-subtle py-2 px-3 mb-3 small';
                zeroNoticeTxt.innerHTML = `Tally: Buying <strong>${formatCurrency(exLastReplacementTotal)}</strong> &minus; Returned Paid <strong>${formatCurrency(currentReturnCreditTotal)}</strong> = <strong>Customer Payment Due: ${formatCurrency(exLastNetPayable)}</strong>`;
            } else if (storeCredit > 0) {
                zeroNotice.className = 'alert alert-success border-success-subtle py-2 px-3 mb-3 small';
                zeroNoticeTxt.innerHTML = `Tally: Returned Paid <strong>${formatCurrency(currentReturnCreditTotal)}</strong> &minus; Buying <strong>${formatCurrency(exLastReplacementTotal)}</strong> = <strong>${formatCurrency(storeCredit)} Store Credit</strong> (Customer Payment Due: <strong>₹0.00</strong>).`;
            } else {
                zeroNotice.className = 'alert alert-success border-success-subtle py-2 px-3 mb-3 small';
                zeroNoticeTxt.innerHTML = `Tally: Returned Paid <strong>${formatCurrency(currentReturnCreditTotal)}</strong> &minus; Buying <strong>${formatCurrency(exLastReplacementTotal)}</strong> = <strong>₹0.00</strong> (Even Exchange &middot; No payment needed).`;
            }
        }
    }
}

function updateExCodAmounts(total) {
    if (total !== undefined) exLastNetPayable = total;
    updateExCashAndChange(exLastNetPayable);
}

function updateExCashAndChange(total) {
    if (total !== undefined) exLastNetPayable = total;
    else total = exLastNetPayable;

    const cashGivenInput = document.getElementById('exCashGivenInput');
    const changeInput = document.getElementById('exChangeToReturnInput');
    const helpEl = document.getElementById('exChangeStatusHelp');
    if (!cashGivenInput || !changeInput) return;

    const pm = document.getElementById('exchangePaymentMethod')?.value || 'CASH';
    const sanitized = exSanitizeNumeric(cashGivenInput.value, true);
    if (cashGivenInput.value !== sanitized) cashGivenInput.value = sanitized;

    const raw = sanitized.trim();
    if (raw === '' || raw === '.') {
        changeInput.value = '0.00';
        changeInput.className = 'form-control form-control-lg text-end fw-bold font-monospace fs-5 bg-white border-2';
        if (helpEl) helpEl.textContent = 'Any cash above the payable amount is calculated as change to return.';
        return;
    }

    const cashGiven = parseFloat(raw) || 0;
    const target = pm === 'CASH_UPI'
        ? (parseFloat(exSanitizeNumeric(document.getElementById('exCashAmount')?.value || '0', true)) || 0)
        : exGetEffectivePayableTarget(total);
    const change = cashGiven - target;

    if (change >= 0) {
        changeInput.value = change.toFixed(2);
        changeInput.className = 'form-control form-control-lg text-end fw-bold font-monospace text-success fs-5 bg-white border-2 border-success';
        if (helpEl) {
            helpEl.innerHTML = change > 0
                ? `<span class="text-success fw-bold">Return ${formatCurrency(change)} change to customer</span>`
                : `<span class="text-success fw-bold">Exact amount received</span>`;
        }
    } else {
        changeInput.value = '0.00';
        changeInput.className = 'form-control form-control-lg text-end fw-bold font-monospace text-danger fs-5 bg-white border-2 border-danger';
        if (helpEl) {
            helpEl.innerHTML = `<span class="text-danger fw-bold">${formatCurrency(Math.abs(change))} remaining to collect</span>`;
        }
    }
}

function setExQuickCash(amount) {
    const cashGivenInput = document.getElementById('exCashGivenInput');
    if (!cashGivenInput) return;
    cashGivenInput.value = amount === 'EXACT' ? exLastNetPayable.toFixed(2) : Number(amount).toFixed(2);
    updateExCashAndChange(exLastNetPayable);
}

function exBaseGroupKey(item) {
    return (item.qc_item_id && item.qc_item_id > 0) ? `qc_${item.qc_item_id}` : `var_${item.variant_id || 0}`;
}

function exGroupKey(item) {
    const compMode = item.complementary_charge_mode ? `__COMP_${item.complementary_charge_mode}` : '';
    return `${exBaseGroupKey(item)}${compMode}`;
}

function exAssignedTags(excludeKey = '') {
    const list = [];
    exchangeCart.forEach((entry, key) => {
        if (key !== excludeKey) list.push(...(entry.tags || []));
    });
    return list;
}

function exPoolTags(item) {
    const baseKey = exBaseGroupKey(item);
    const seen = new Set();
    const pool = [];
    const add = (t) => {
        const clean = String(t || '').trim();
        const upper = clean.toUpperCase();
        if (clean && !seen.has(upper)) {
            seen.add(upper);
            pool.push(clean);
        }
    };
    (item.available_tags || []).forEach(add);
    exchangeCart.forEach(entry => {
        if (exBaseGroupKey(entry) === baseKey) {
            (entry.available_tags || []).forEach(add);
            (entry.tags || []).forEach(add);
        }
    });
    return pool;
}

function exSelectableTags(item, excludeKey = '') {
    const assigned = new Set(exAssignedTags(excludeKey).map(t => String(t).toUpperCase()));
    const returnedTags = new Set(
        Array.from(document.querySelectorAll('input[name="selected_tags[]"]:checked')).map(cb => String(cb.value || '').toUpperCase())
    );
    return exPoolTags(item).filter(t => {
        const u = String(t).toUpperCase();
        return !assigned.has(u) && !returnedTags.has(u);
    });
}

function exResolveVariantCode(item) {
    const rawCode = String(item.variant_code || '').trim().toUpperCase();
    if (rawCode !== '') return rawCode;
    const vId = parseInt(item.variant_id || 0, 10);
    return vId > 0 ? ('V' + String(vId).padStart(4, '0')) : '';
}

function exResolveDiscountPct(item) {
    const mrpVal = Number(item.mrp || 0);
    const unitVal = Number(item.unit_price || 0);
    if (mrpVal > 0 && unitVal >= 0 && unitVal < mrpVal) {
        return Math.min(100, Math.max(0, 100 - (unitVal / mrpVal) * 100));
    }
    return 0;
}

function updateExchangeTotals() {
    let gross = 0.0;
    let discount = 0.0;
    let subtotal = 0.0;
    let taxes = 0.0;
    let replacementTotal = 0.0;
    let totalPieces = 0;

    const cartBody = document.getElementById('exchangeBillCart');
    exchangeCart.forEach((item, key) => {
        const qty = Array.isArray(item.tags) ? item.tags.length : 0;
        totalPieces += qty;
        const price = Number(item.unit_price || 0);
        const mrp = Number(item.mrp || 0);
        const lineGross = mrp * qty;
        const netLine = price * qty;
        const gstRate = Number(item.gst_percentage || 0);
        const taxable = gstRate > 0 ? (netLine / (1 + gstRate / 100)) : netLine;
        const lineTax = netLine - taxable;

        gross += lineGross;
        discount += Math.max(0, lineGross - netLine);
        subtotal += taxable;
        taxes += lineTax;
        replacementTotal += netLine;

        if (cartBody) {
            const totalCell = cartBody.querySelector(`[data-ex-total-for="${key}"]`);
            const taxCell = cartBody.querySelector(`[data-ex-tax-for="${key}"]`);
            if (totalCell) totalCell.textContent = formatCurrency(netLine);
            if (taxCell) taxCell.textContent = formatCurrency(lineTax);
        }
    });

    replacementTotal = Math.round(replacementTotal * 100) / 100;
    const returnedPaid = Math.round(currentReturnCreditTotal * 100) / 100;
    const tallyDiff = Math.round((returnedPaid - replacementTotal) * 100) / 100;
    const netPayable = Math.round(Math.max(0, replacementTotal - returnedPaid) * 100) / 100;
    const storeCredit = Math.round(Math.max(0, returnedPaid - replacementTotal) * 100) / 100;

    exLastReplacementTotal = replacementTotal;
    exLastNetPayable = netPayable;

    const countBadge = document.getElementById('exchangeCartCountBadge');
    if (countBadge) countBadge.textContent = `${totalPieces} replacement piece(s)`;

    const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    const grandTotalEl = document.getElementById('exGrandTotal');
    setTxt('exGrossTotal', formatCurrency(gross));
    setTxt('exDiscountTotal', formatCurrency(discount));
    setTxt('exSubtotal', formatCurrency(subtotal));
    setTxt('exTaxTotal', formatCurrency(taxes));
    setTxt('exReplacementTotal', formatCurrency(replacementTotal));
    setTxt('exReturnCreditTotal', '-' + formatCurrency(returnedPaid));

    const tallyRow = document.getElementById('exTallyDiffRow');
    const tallyLabel = document.getElementById('exTallyDiffLabel');
    const tallyVal = document.getElementById('exTallyDiffValue');
    const totalLabel = document.getElementById('exTotalLabel');
    const scenarioBadge = document.getElementById('exScenarioBadge');
    const scBanner = document.getElementById('exStoreCreditBanner');
    const scAmt = document.getElementById('exStoreCreditAmount');
    const submitBtn = document.getElementById('btnSubmitExchangeBill');

    if (exchangeCart.size === 0) {
        if (tallyRow) tallyRow.classList.add('d-none');
        if (totalLabel) totalLabel.textContent = 'Customer Payment';
        if (grandTotalEl) {
            grandTotalEl.className = 'text-primary fs-3 font-monospace';
            grandTotalEl.textContent = formatCurrency(0);
        }
        if (scenarioBadge) scenarioBadge.innerHTML = '';
        if (scBanner) scBanner.classList.add('d-none');
        if (submitBtn) submitBtn.disabled = true;
    } else {
        if (submitBtn) submitBtn.disabled = false;
        if (tallyRow && tallyLabel && tallyVal) {
            tallyRow.classList.remove('d-none');
            if (netPayable > 0) {
                tallyLabel.textContent = 'Balance Due (Buying − Paid)';
                tallyVal.className = 'font-monospace text-primary';
                tallyVal.textContent = formatCurrency(netPayable);
            } else if (storeCredit > 0) {
                tallyLabel.textContent = 'Customer Payment Due';
                tallyVal.className = 'font-monospace text-success';
                tallyVal.textContent = formatCurrency(0);
            } else {
                tallyLabel.textContent = 'Tally (Paid − Buying)';
                tallyVal.className = 'font-monospace text-success';
                tallyVal.textContent = formatCurrency(0);
            }
        }
        if (netPayable > 0) {
            if (totalLabel) totalLabel.textContent = 'Customer Payment';
            if (grandTotalEl) {
                grandTotalEl.className = 'text-primary fs-3 font-monospace';
                grandTotalEl.textContent = formatCurrency(netPayable);
            }
            if (scenarioBadge) scenarioBadge.innerHTML = `<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Customer pays difference: ${formatCurrency(netPayable)}</span>`;
            if (scBanner) scBanner.classList.add('d-none');
        } else if (storeCredit > 0) {
            if (totalLabel) totalLabel.textContent = 'Store Credit Balance';
            if (grandTotalEl) {
                grandTotalEl.className = 'text-info-emphasis fs-3 font-monospace';
                grandTotalEl.textContent = formatCurrency(storeCredit);
            }
            if (scenarioBadge) scenarioBadge.innerHTML = `<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Lower-value replacement &middot; Customer Payment ₹0 (No cash due)</span>`;
            if (scBanner) scBanner.classList.remove('d-none');
            if (scAmt) scAmt.textContent = formatCurrency(storeCredit);
        } else {
            if (totalLabel) totalLabel.textContent = 'Customer Payment';
            if (grandTotalEl) {
                grandTotalEl.className = 'text-success fs-3 font-monospace';
                grandTotalEl.textContent = formatCurrency(0);
            }
            if (scenarioBadge) scenarioBadge.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle">Equal-value exchange &middot; No payment required</span>`;
            if (scBanner) scBanner.classList.add('d-none');
        }
    }

    updateExPaymentFields();
    updateExCodAmounts(netPayable);
    updateExCashAndChange(netPayable);
    syncExchangeSectionVisibility();
}

function renderExchangeCart() {
    const cartBody = document.getElementById('exchangeBillCart');
    if (!cartBody) return;
    cartBody.innerHTML = '';

    if (!exchangeCart.size) {
        cartBody.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4"><i class="bi bi-qr-code-scan fs-2 d-block mb-2 text-secondary"></i>Scan replacement finished-goods QR tags above to calculate exchange billing.</td></tr>';
        updateExchangeTotals();
        return;
    }

    let idx = 0;
    exchangeCart.forEach((item, key) => {
        const row = cartBody.insertRow();
        row.dataset.exKey = key;
        const qty = Math.max(1, Array.isArray(item.tags) ? item.tags.length : 1);
        const remainingStock = exSelectableTags(item, key).length - qty;
        const availToAdd = exSelectableTags(item).length;

        // 1. Product
        const productCell = row.insertCell();
        productCell.innerHTML = `<strong class="text-dark d-block">${item.product_name}</strong>`;
        const badges = document.createElement('div');
        badges.className = 'd-flex flex-wrap gap-1 my-1';
        const vCode = exResolveVariantCode(item);
        if (vCode) badges.innerHTML += `<span class="badge bg-primary-subtle text-primary border font-monospace">Variant: ${vCode}</span>`;
        if (item.tags[0]) badges.innerHTML += `<span class="badge bg-dark text-white font-monospace">QR: ${item.tags[0]}</span>`;
        productCell.append(badges);

        const meta = document.createElement('div');
        meta.className = 'small text-muted';
        meta.textContent = [item.sku, item.size_name ? `Size: ${item.size_name}` : '', item.color_name ? `Color: ${item.color_name}` : ''].filter(Boolean).join(' · ');
        productCell.append(meta);

        const addHidden = (name, val) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = name;
            inp.value = val;
            productCell.append(inp);
        };
        addHidden(`exchange_items[${idx}][qc_item_id]`, item.qc_item_id || 0);
        addHidden(`exchange_items[${idx}][variant_id]`, item.variant_id || 0);
        addHidden(`exchange_items[${idx}][quantity]`, String(qty));
        addHidden(`exchange_items[${idx}][selected_qr_generation_id]`, item.selected_qr_generation_id || '');
        (item.tags || []).forEach(tag => addHidden(`exchange_items[${idx}][tags][]`, tag));

        // 2. Qty
        const qtyCell = row.insertCell();
        qtyCell.className = 'text-center';
        const qtyGrp = document.createElement('div');
        qtyGrp.className = 'input-group input-group-sm mx-auto flex-nowrap';
        qtyGrp.style.width = '114px';

        const minusBtn = document.createElement('button');
        minusBtn.type = 'button';
        minusBtn.className = 'btn btn-outline-secondary';
        minusBtn.innerHTML = '<i class="bi bi-dash"></i>';
        minusBtn.onclick = () => {
            if (item.tags.length > 1) {
                item.tags.pop();
                renderExchangeCart();
            }
        };

        const qtyInp = document.createElement('input');
        qtyInp.type = 'text';
        qtyInp.readOnly = true;
        qtyInp.value = String(qty);
        qtyInp.className = 'form-control form-control-sm text-center fw-bold font-monospace bg-light';

        const plusBtn = document.createElement('button');
        plusBtn.type = 'button';
        plusBtn.className = 'btn btn-outline-secondary';
        plusBtn.innerHTML = '<i class="bi bi-plus"></i>';
        plusBtn.onclick = () => {
            const nextPool = exSelectableTags(item);
            if (!nextPool.length) {
                alert(`All available piece(s) in stock for ${item.product_name} are already added.`);
                return;
            }
            item.tags.push(nextPool[0]);
            renderExchangeCart();
        };

        qtyGrp.append(minusBtn, qtyInp, plusBtn);
        qtyCell.append(qtyGrp);
        const stockHint = document.createElement('div');
        stockHint.className = 'small text-muted mt-1';
        stockHint.innerHTML = `Stock: <strong class="text-dark">${Math.max(0, availToAdd)}</strong> pcs`;
        qtyCell.append(stockHint);

        // 3. MRP
        const mrpCell = row.insertCell();
        mrpCell.className = 'text-end fw-semibold text-muted font-monospace text-nowrap';
        mrpCell.textContent = formatCurrency(Number(item.mrp || 0));

        const isComp = Number(item.is_complementary || 0) === 1;
        if (isComp) item.unit_price = 0;

        // 4. Disc %
        const discCell = row.insertCell();
        const discInp = document.createElement('input');
        discInp.type = 'text';
        discInp.inputMode = 'decimal';
        discInp.className = 'form-control form-control-sm text-end font-monospace';
        item.discount_percentage = isComp ? 100 : exResolveDiscountPct(item);
        discInp.value = item.discount_percentage.toFixed(2);
        discInp.name = `exchange_items[${idx}][discount_percentage]`;

        // 5. Price / Pc
        const priceCell = row.insertCell();
        const priceInp = document.createElement('input');
        priceInp.type = 'text';
        priceInp.inputMode = 'decimal';
        priceInp.className = 'form-control form-control-sm text-end font-monospace fw-semibold';
        priceInp.value = isComp ? '0.00' : Number(item.unit_price || 0).toFixed(2);
        priceInp.name = `exchange_items[${idx}][unit_price]`;

        if (isComp || !exCanEditPrice) {
            discInp.readOnly = true;
            discInp.classList.add('bg-light', 'text-muted');
            priceInp.readOnly = true;
            priceInp.classList.add('bg-light', 'text-muted');
        } else {
            discInp.addEventListener('input', () => {
                discInp.value = exSanitizeNumeric(discInp.value, true);
                const d = Math.min(100, Math.max(0, parseFloat(discInp.value) || 0));
                item.discount_percentage = d;
                item.unit_price = Number(item.mrp || 0) * (1 - d / 100);
                priceInp.value = item.unit_price.toFixed(2);
                updateExchangeTotals();
            });
            priceInp.addEventListener('input', () => {
                priceInp.value = exSanitizeNumeric(priceInp.value, true);
                const p = Math.max(0, parseFloat(priceInp.value) || 0);
                item.unit_price = p;
                item.discount_percentage = Number(item.mrp || 0) > 0 ? Math.max(0, 100 - (p / item.mrp) * 100) : 0;
                discInp.value = item.discount_percentage.toFixed(2);
                updateExchangeTotals();
            });
        }
        discCell.append(discInp);
        priceCell.append(priceInp);
        if (isComp) {
            addHidden(`exchange_items[${idx}][is_complementary]`, '1');
            addHidden(`exchange_items[${idx}][complementary_charge_mode]`, 'FREE');
            priceCell.insertAdjacentHTML('beforeend', '<div class="small text-info-emphasis fw-semibold text-end mt-1">Complementary (Free)</div>');
        } else if (item.complementary_charge_mode === 'PAY') {
            addHidden(`exchange_items[${idx}][complementary_charge_mode]`, 'PAY');
        }

        // 6. HSN
        const hsnCell = row.insertCell();
        const hsnInp = document.createElement('input');
        hsnInp.type = 'text';
        hsnInp.maxLength = 10;
        hsnInp.required = true;
        hsnInp.className = 'form-control form-control-sm text-center font-monospace';
        hsnInp.name = `exchange_items[${idx}][hsn_code]`;
        hsnInp.value = item.hsn_code || '6109';
        hsnInp.oninput = () => { hsnInp.value = exSanitizeNumeric(hsnInp.value, false); item.hsn_code = hsnInp.value; };
        hsnCell.append(hsnInp);

        // 7. GST
        const gstCell = row.insertCell();
        const gstWrap = document.createElement('div');
        gstWrap.className = 'd-flex flex-column gap-1';
        const gstSel = document.createElement('select');
        gstSel.className = 'form-select form-select-sm py-1';
        gstSel.name = `exchange_items[${idx}][gst_type]`;
        gstSel.innerHTML = '<option value="BOTH">CGST + SGST</option><option value="IGST">IGST only</option><option value="EXEMPTED">Exempted (0%)</option>';
        gstSel.value = item.gst_type || 'BOTH';

        const gstGrp = document.createElement('div');
        gstGrp.className = 'input-group input-group-sm';
        const gstInp = document.createElement('input');
        gstInp.type = 'text';
        gstInp.className = 'form-control form-control-sm text-end font-monospace';
        gstInp.name = `exchange_items[${idx}][gst_percentage]`;
        gstInp.value = Number(item.gst_percentage || 0).toFixed(2);
        gstGrp.append(gstInp);
        gstGrp.insertAdjacentHTML('beforeend', '<span class="input-group-text py-0 px-2 small">%</span>');

        gstSel.onchange = () => {
            item.gst_type = gstSel.value;
            if (gstSel.value === 'EXEMPTED') { gstInp.value = '0.00'; item.gst_percentage = 0; }
            else if (Number(gstInp.value || 0) === 0) { gstInp.value = '5.00'; item.gst_percentage = 5; }
            updateExchangeTotals();
        };
        gstInp.oninput = () => {
            gstInp.value = exSanitizeNumeric(gstInp.value, true);
            item.gst_percentage = Math.min(100, Math.max(0, parseFloat(gstInp.value) || 0));
            updateExchangeTotals();
        };
        gstWrap.append(gstSel, gstGrp);
        gstCell.append(gstWrap);

        // 8. Tax
        const netLine = Number(item.unit_price || 0) * qty;
        const gstPct = Number(item.gst_percentage || 0);
        const lineTax = gstPct > 0 ? (netLine - (netLine / (1 + gstPct / 100))) : 0;
        const taxCell = row.insertCell();
        taxCell.className = 'text-end font-monospace text-muted text-nowrap';
        taxCell.dataset.exTaxFor = key;
        taxCell.textContent = formatCurrency(lineTax);

        // 9. Line Total
        const totCell = row.insertCell();
        totCell.className = 'text-end fw-bold font-monospace text-primary text-nowrap';
        totCell.dataset.exTotalFor = key;
        totCell.textContent = formatCurrency(netLine);

        // 10. Remove
        const remCell = row.insertCell();
        const remBtn = document.createElement('button');
        remBtn.type = 'button';
        remBtn.className = 'btn btn-outline-danger btn-sm';
        remBtn.innerHTML = '<i class="bi bi-trash"></i>';
        remBtn.onclick = () => { exchangeCart.delete(key); renderExchangeCart(); };
        remCell.append(remBtn);

        idx++;
    });

    updateExchangeTotals();
}

function exAddResult(item, selectedTag) {
    const availableTags = Array.isArray(item.available_tags) ? item.available_tags : [];
    const pool = exPoolTags({ ...item, available_tags: availableTags });
    let unassigned = exSelectableTags({ ...item, available_tags: pool });

    if (!unassigned.length && Number(item.variant_id || 0) > 0 && Number(item.available_stock || 0) > 0) {
        const fallbackTag = item.variant_code || ('V' + String(item.variant_id).padStart(4, '0'));
        const alreadyCount = Array.from(exchangeCart.values())
            .filter(e => Number(e.variant_id || 0) === Number(item.variant_id || 0))
            .reduce((acc, e) => acc + (Array.isArray(e.tags) ? e.tags.length : 0), 0);
        if (alreadyCount < Number(item.available_stock || 0)) unassigned = [fallbackTag];
    }

    if (!unassigned.length) {
        alert(`No available piece(s) or unused QR tags remain in stock for ${item.product_name}.`);
        return;
    }

    if (Number(item.is_complementary || 0) === 1 && !item.complementary_choice_resolved) {
        const modalEl = document.getElementById('exComplementaryChoiceModal');
        const paidAmt = Math.max(0, Number(item.paid_unit_price || item.mrp || 0));
        if (modalEl && typeof bootstrap !== 'undefined') {
            document.getElementById('exCompModalProductName').textContent = item.product_name || 'Complementary Item';
            document.getElementById('exCompModalProductMeta').textContent = [item.variant_code || '', item.size_name || '', item.color_name || ''].filter(Boolean).join(' • ');
            document.getElementById('exCompModalPayBtnAmt').textContent = formatCurrency(paidAmt);
            const m = bootstrap.Modal.getOrCreateInstance(modalEl);
            const choose = (mode) => {
                m.hide();
                const isPay = mode === 'PAY';
                exAddResult({
                    ...item,
                    is_complementary: isPay ? 0 : 1,
                    complementary_charge_mode: mode,
                    complementary_choice_resolved: true,
                    unit_price: isPay ? paidAmt : 0,
                }, selectedTag);
            };
            document.getElementById('exBtnCompChoiceFree').onclick = () => choose('FREE');
            document.getElementById('exBtnCompChoicePay').onclick = () => choose('PAY');
            m.show();
            return;
        }
    }

    let chosenTag = unassigned[0];
    if (selectedTag) {
        const uSel = String(selectedTag).toUpperCase();
        const found = unassigned.find(t => String(t).toUpperCase() === uSel);
        if (found) chosenTag = found;
    }

    const key = exGroupKey(item);
    const existing = exchangeCart.get(key);
    if (existing) {
        existing.available_tags = [...pool];
        existing.tags.push(chosenTag);
    } else {
        exchangeCart.set(key, {
            ...item,
            gst_type: item.gst_type || 'BOTH',
            available_tags: [...pool],
            tags: [chosenTag],
            selected_qr_generation_id: item.selected_qr_generation_id || (Array.isArray(item.available_lots) && item.available_lots[0]?.qr_generation_id ? item.available_lots[0].qr_generation_id : null),
        });
    }
    renderExchangeCart();
}

function handleExchangeScanAdd(query) {
    const inputEl = document.getElementById('exchangeInventorySearch');
    const resultBox = document.getElementById('exchangeSearchResults');
    const msgEl = document.getElementById('exchangeCartMessage');
    const needle = (query || '').trim();
    if (!needle) return;

    const returnedTags = new Set(
        Array.from(document.querySelectorAll('input[name="selected_tags[]"]:checked')).map(cb => String(cb.value || '').toUpperCase())
    );
    if (returnedTags.has(needle.toUpperCase())) {
        if (msgEl) msgEl.innerHTML = `<span class="text-danger fw-semibold"><i class="bi bi-x-circle me-1"></i>Piece tag ${needle} is being returned and cannot be added as replacement.</span>`;
        inputEl.value = '';
        inputEl.focus();
        return;
    }

    inputEl.disabled = true;
    const unitId = document.getElementById('exchangeProductionUnitId')?.value || 0;
    fetch(`<?= url('api/production/billing/search') ?>?q=${encodeURIComponent(needle)}&production_unit_id=${encodeURIComponent(unitId)}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(async res => {
        const data = await res.json();
        inputEl.disabled = false;
        inputEl.focus();
        if (!res.ok || !data || !data.data || !data.data.items || !data.data.items.length) {
            const errMsg = (data && data.data && data.data.message) || (data && data.message) || `No available finished-goods inventory matching "${needle}".`;
            if (msgEl) msgEl.innerHTML = `<span class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i>${errMsg}</span>`;
            return;
        }
        if (msgEl) msgEl.innerHTML = '<span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Replacement item added from available inventory.</span>';
        const items = data.data.items.map(it => {
            const updatedPrice = Number(it.current_catalog_price || it.paid_unit_price || it.unit_price || 0);
            return updatedPrice > 0 ? { ...it, unit_price: updatedPrice } : it;
        });
        if (items.length === 1) {
            const single = items[0];
            exAddResult(single, single.matched_tag || (single.available_tags && single.available_tags[0]) || needle);
            inputEl.value = '';
            if (resultBox) resultBox.innerHTML = '';
        } else if (resultBox) {
            resultBox.innerHTML = '';
            items.forEach(it => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'list-group-item list-group-item-action p-2';
                btn.innerHTML = `<div class="d-flex justify-content-between align-items-center"><div><strong>${it.product_name}</strong> ${it.variant_code ? `<span class="badge bg-dark ms-1">${it.variant_code}</span>` : ''} <span class="small text-muted ms-2">${it.size_name || ''} ${it.color_name ? '· ' + it.color_name : ''}</span></div><span class="badge bg-primary">${formatCurrency(Number(it.unit_price || 0))}</span></div>`;
                btn.onclick = () => {
                    exAddResult(it, it.matched_tag || null);
                    inputEl.value = '';
                    resultBox.innerHTML = '';
                    inputEl.focus();
                };
                resultBox.append(btn);
            });
        }
    })
    .catch(() => {
        inputEl.disabled = false;
        inputEl.focus();
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const exScanInp = document.getElementById('exchangeInventorySearch');
    const exScanBtn = document.getElementById('exchangeScanAddButton');
    const exPayMethod = document.getElementById('exchangePaymentMethod');

    if (exScanInp) {
        exScanInp.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleExchangeScanAdd(exScanInp.value);
            }
        });
    }
    if (exScanBtn && exScanInp) {
        exScanBtn.addEventListener('click', () => handleExchangeScanAdd(exScanInp.value));
    }
    if (exPayMethod) {
        exPayMethod.addEventListener('change', () => {
            updateExPaymentFields();
            updateExCashAndChange(exLastNetPayable);
        });
    }

    const returnForm = document.getElementById('returnForm');
    if (returnForm) {
        returnForm.addEventListener('submit', function(e) {
            const checkedTags = document.querySelectorAll('input[name="selected_tags[]"]:checked');
            const checkedItems = document.querySelectorAll('input[name="selected_items[]"]:checked');
            if (checkedTags.length === 0 && checkedItems.length === 0) {
                e.preventDefault();
                alert('Please select at least one garment piece to return.');
                return false;
            }

            if (currentFlow === 'EXCHANGE') {
                const exNotes = document.getElementById('inputExchangeNotes').value.trim();
                if (exchangeCart.size === 0 && !exNotes) {
                    e.preventDefault();
                    alert('Please scan at least one replacement inventory item or enter exchange notes.');
                    document.getElementById('exchangeInventorySearch')?.focus();
                    return false;
                }
                if (exchangeCart.size > 0 && exLastNetPayable > 0) {
                    const pm = document.getElementById('exchangePaymentMethod')?.value || 'CASH';
                    if (pm === 'CASH') {
                        const cashGivenVal = (document.getElementById('exCashGivenInput')?.value || '').trim();
                        const cashGivenNum = parseFloat(cashGivenVal);
                        if (!cashGivenVal || !Number.isFinite(cashGivenNum) || cashGivenNum + 0.01 < exLastNetPayable) {
                            e.preventDefault();
                            alert(`Please enter Cash Given by Customer (at least ${formatCurrency(exLastNetPayable)}).`);
                            document.getElementById('exCashGivenInput')?.focus();
                            return false;
                        }
                    }
                    if (['UPI', 'CASH_UPI'].includes(pm)) {
                        const upiRef = (document.getElementById('exUpiReference')?.value || '').trim();
                        if (!upiRef) {
                            e.preventDefault();
                            alert('Please enter the UPI reference for the exchange balance payment.');
                            document.getElementById('exUpiReference')?.focus();
                            return false;
                        }
                    }
                    if (pm === 'CASH_UPI') {
                        const c = parseFloat(document.getElementById('exCashAmount')?.value || '0') || 0;
                        const u = parseFloat(document.getElementById('exUpiAmount')?.value || '0') || 0;
                        if (Math.abs((c + u) - exLastNetPayable) > 0.01) {
                            e.preventDefault();
                            alert(`Cash and UPI amounts must equal ${formatCurrency(exLastNetPayable)}.`);
                            return false;
                        }
                    }
                }
            }
        });
    }

    const scanInput = document.getElementById('universalScanInput');
    const searchMode = document.getElementById('returnSearchMode');
    const searchLabel = document.getElementById('returnSearchLabel');
    if (searchMode && scanInput && searchLabel) {
        const searchModes = {
            scan: {
                label: 'Scan a piece tag, QR code, or Variant ID',
                placeholder: 'Scan piece tag (e.g. PRD2611-0001), QR, or Variant ID...'
            },
            bill: {
                label: 'Invoice / bill number',
                placeholder: 'Enter 5-digit bill no (e.g. 00001) or full invoice #...'
            },
            phone: {
                label: 'Customer phone number',
                placeholder: 'Enter at least 7 phone digits...'
            }
        };
        searchMode.addEventListener('change', function () {
            const mode = searchModes[this.value] || searchModes.scan;
            searchLabel.textContent = mode.label;
            scanInput.placeholder = mode.placeholder;
            scanInput.focus();
        });
    }

    if (scanInput) {
        scanInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleUniversalScan();
            }
        });
    }
});
</script>

<div class="modal fade" id="exchangeStockPickerModal" tabindex="-1" aria-labelledby="exchangeStockPickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold mb-0" id="exchangeStockPickerModalLabel">
                    <i class="bi bi-boxes text-primary me-2"></i>Select Available Stock for Exchange
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" id="exchangeStockFilterInput" class="form-control" placeholder="Filter by product, variant ID, size, color...">
                </div>
                <div id="exchangeStockListContainer" class="list-group">
                    <div class="text-center text-muted py-4">Loading available stock...</div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('exchangeStockPickerModal');
    const listEl = document.getElementById('exchangeStockListContainer');
    const filterEl = document.getElementById('exchangeStockFilterInput');
    const searchInput = document.getElementById('exchangeInventorySearch');
    const scanBtn = document.getElementById('exchangeScanAddButton');
    if (!modalEl || !listEl) return;

    let cachedItems = [];
    function renderStockRows(query) {
        const q = String(query || '').trim().toLowerCase();
        const filtered = cachedItems.filter(it => {
            if (!q) return true;
            const hay = `${it.product_name || ''} ${it.variant_code || ''} ${it.sku || ''} ${it.size_name || ''} ${it.color_name || ''}`.toLowerCase();
            return hay.includes(q);
        });
        if (!filtered.length) {
            listEl.innerHTML = '<div class="text-center text-muted py-4">No matching available stock found.</div>';
            return;
        }
        listEl.innerHTML = filtered.slice(0, 60).map(it => {
            const code = it.variant_code || it.qr_code || it.sku || '';
            const stock = Number(it.available_stock || it.stock_qty || 0);
            const price = Number(it.unit_price || it.selling_price || it.mrp || 0).toFixed(2);
            return `<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" data-pick-code="${String(code).replace(/"/g, '&quot;')}">
                <div>
                    <div class="fw-bold">${it.product_name || ''} <span class="badge bg-secondary ms-1">${code}</span></div>
                    <div class="small text-muted">${[it.size_name, it.color_name].filter(Boolean).join(' / ')}</div>
                </div>
                <div class="text-end">
                    <div class="fw-bold text-success">₹${price}</div>
                    <div class="small text-muted">Stock: ${stock}</div>
                </div>
            </button>`;
        }).join('');
        listEl.querySelectorAll('[data-pick-code]').forEach(btn => {
            btn.addEventListener('click', function () {
                const code = this.getAttribute('data-pick-code') || '';
                if (searchInput && scanBtn && code) {
                    const resultBox = document.getElementById('exchangeSearchResults');
                    if (resultBox) {
                        const obs = new MutationObserver(() => {
                            const match = Array.from(resultBox.querySelectorAll('button, a')).find(el => (el.textContent || '').includes(code));
                            if (match) {
                                obs.disconnect();
                                match.click();
                            }
                        });
                        obs.observe(resultBox, { childList: true, subtree: true });
                        setTimeout(() => obs.disconnect(), 2000);
                    }
                    searchInput.value = code;
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                    scanBtn.click();
                }
            });
        });
    }

    modalEl.addEventListener('show.bs.modal', function () {
        listEl.innerHTML = '<div class="text-center text-muted py-4">Loading available stock...</div>';
        fetch(`<?= url('api/production/billing/search') ?>?all=1&q=`)
            .then(r => r.json())
            .then(data => {
                cachedItems = Array.isArray(data?.data?.items)
                    ? data.data.items
                    : (Array.isArray(data?.items) ? data.items : (Array.isArray(data) ? data : []));
                renderStockRows(filterEl ? filterEl.value : '');
            })
            .catch(() => {
                listEl.innerHTML = '<div class="text-center text-danger py-4">Failed to load stock items.</div>';
            });
    });

    if (filterEl) {
        filterEl.addEventListener('input', function () {
            renderStockRows(this.value);
        });
    }
});
</script>
