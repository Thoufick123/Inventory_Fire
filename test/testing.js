// @ts-check
const { test, expect } = require('@playwright/test');

const BASE_URL = process.env.APP_URL || 'https://lyrical-mediumspringgreen-penguin-97.hostingersite.com';
const USERNAME = process.env.TEST_USER || 'admin';
const PASSWORD = process.env.TEST_PASS || 'admin123';

/**
 * Helper: Log in through views/auth/login.php (#loginForm)
 * @param {import('@playwright/test').Page} page
 */
async function login(page) {
  await page.goto(`${BASE_URL}/login`, { waitUntil: 'domcontentloaded' });
  await page.locator('#username').fill(USERNAME);
  await page.locator('#password').fill(PASSWORD);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    page.locator('#loginForm button.btn-login[type="submit"]').click(),
  ]);
  await expect(page).not.toHaveURL(/\/login$/);
}

/**
 * Helper: Select the first non-empty visible option from a <select>
 * @param {import('@playwright/test').Locator} selectLocator
 */
async function selectFirstValidOption(selectLocator) {
  const value = await selectLocator.evaluate((el) => {
    if (!(el instanceof HTMLSelectElement)) return '';
    const opts = Array.from(el.options);
    const valid = opts.find((o) => o.value && !o.disabled && !o.hidden);
    return valid ? valid.value : '';
  });
  if (!value) return null;
  await selectLocator.selectOption(value);
  return value;
}

test.describe('Third-Party Product Add Options Automation', () => {
  test.beforeEach(async ({ page }) => {
    await login(page);
  });

  /**
   * OPTION 1: Third-Party Catalog Style Add (/allmodules/purchases/mapping/catalog/create)
   * Verifies:
   *  - Inline #tp_price_warning when selling_price > mrp
   *  - Optional HSN field (left blank)
   *  - Dynamic subcategory load via api/subcategories/{id}?catalog_source=THIRD_PARTY
   *  - Redirect to catalog list and search verification (#tpCatalogTableBody tr.tp-catalog-row)
   */
  test('Option 1: Create Third-Party Catalog Style & verify price guard', async ({ page }) => {
    const uniqueName = `AUTO TP STYLE ${Date.now()}`;

    await page.goto(`${BASE_URL}/allmodules/purchases/mapping/catalog/create`, {
      waitUntil: 'domcontentloaded',
    });
    const form = page.locator('#formCreateThirdPartyProduct');
    await expect(form).toBeVisible();

    await page.locator('#tp_name').fill(uniqueName);

    const catSelect = page.locator('#tp_category_id');
    const [subResponse] = await Promise.all([
      page
        .waitForResponse((res) => res.url().includes('/api/subcategories/'), { timeout: 5000 })
        .catch(() => null),
      selectFirstValidOption(catSelect),
    ]);
    if (subResponse) {
      await selectFirstValidOption(page.locator('#tp_subcategory_id')).catch(() => {});
    }

    await form.locator('input[name="color"]').fill('NAVY BLUE');
    await form.locator('input[name="size"]').fill('L');
    await form.locator('select[name="unit"]').selectOption('PCS');

    // Negative check: Selling Price > MRP shows #tp_price_warning inline
    await page.locator('#tp_purchase_rate').fill('180');
    await page.locator('#tp_mrp').fill('300');
    await page.locator('#tp_selling_price').fill('350');
    await expect(page.locator('#tp_price_warning')).toBeVisible();

    // Fix Selling Price <= MRP
    await page.locator('#tp_selling_price').fill('250');
    await expect(page.locator('#tp_price_warning')).toBeHidden();
    await expect(page.locator('#tp_margin_val')).not.toHaveText('');

    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      form.locator('button[type="submit"]').click(),
    ]);

    await expect(page).toHaveURL(/purchases\/mapping\/catalog(?:\?.*)?$/);

    const searchInput = page.locator('input[name="search"]');
    await searchInput.fill(uniqueName);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      searchInput.press('Enter'),
    ]);

    await expect(
      page.locator('#tpCatalogTableBody tr.tp-catalog-row', { hasText: uniqueName })
    ).toBeVisible();
  });

  /**
   * OPTION 2: Third-Party Mapping Bill / Draft Add Product + Variants
   * Route: /allmodules/purchases/mapping/create -> /api/purchases/mapping/ensure-draft -> /purchases/mapping/draft/{id}/add-product
   */
  test('Option 2: Add Multi-Variant Third-Party Product in Mapping Draft', async ({ page }) => {
    const productName = `AUTO TP BILL PROD ${Date.now()}`;
    const invoiceNumber = `INV-TP-${Date.now()}`;

    await page.goto(`${BASE_URL}/allmodules/purchases/mapping/create`, {
      waitUntil: 'domcontentloaded',
    });

    const card = page.locator('#tpProductsContainer .tp-product-card').first();
    await expect(card).toBeVisible();

    const catId = await selectFirstValidOption(card.locator('.gen-category'));
    expect(catId).toBeTruthy();

    await card.locator('.tp-product-name-input').fill(productName);
    await card.locator('input[name$="[brand_name]"]').fill('TEST BRAND');
    await card.locator('.gen-unit-select').selectOption('Pieces');
    await card.locator('.gen-gst-type').selectOption('BOTH');
    await card.locator('.gen-gst').fill('5');

    // Select 1 Size and 1 Color (click chip if rendered, otherwise type into input)
    const sizeChip = card.locator('.gen-size-chips .gen-size-chip').first();
    if ((await sizeChip.count()) > 0) {
      await sizeChip.click();
    } else {
      await card.locator('.gen-sizes-input').fill('M');
    }

    const colorChip = card.locator('.gen-color-chips .gen-color-chip').first();
    if ((await colorChip.count()) > 0) {
      await colorChip.click();
    } else {
      await card.locator('.gen-colors-input').fill('BLACK');
    }

    const rateRow = card.locator('.gen-variant-rates-body tr.gen-attr-rate-row').first();
    await expect(rateRow).toBeVisible();

    // Negative check 1: SP > MRP triggers #draftModernAlertModal
    await rateRow.locator('.attr-qty').fill('10');
    await rateRow.locator('.attr-rate').fill('180');
    await rateRow.locator('.attr-mrp').fill('300');
    await rateRow.locator('.attr-sp').fill('350');

    await card.locator('.btn-generate-variants').click();
    await expect(page.locator('#draftModernAlertModal')).toBeVisible();
    await page.locator('#draftModernAlertModal button[data-bs-dismiss="modal"]').click();
    await expect(page.locator('#draftModernAlertModal')).toBeHidden();

    // Negative check 2: Missing Supplier triggers supplier alert on ensure-draft
    await rateRow.locator('.attr-sp').fill('250');
    await page.locator('#mappingSellerSelect').selectOption('');
    await card.locator('.btn-generate-variants').click();
    await expect(page.locator('#draftModernAlertMsg')).toContainText('Supplier');
    await page.locator('#draftModernAlertModal button[data-bs-dismiss="modal"]').click();
    await expect(page.locator('#draftModernAlertModal')).toBeHidden();

    // Fill Supplier & Invoice Number, then Generate & Save
    const sellerVal = await selectFirstValidOption(page.locator('#mappingSellerSelect'));
    expect(sellerVal).toBeTruthy();
    await page.locator('#mappingInvoiceNumber').fill(invoiceNumber);

    const [ensureRes, addRes] = await Promise.all([
      page.waitForResponse((res) => res.url().includes('/api/purchases/mapping/ensure-draft') && res.request().method() === 'POST'),
      page.waitForResponse((res) => /\/purchases\/mapping\/draft\/\d+\/add-product/.test(res.url()) && res.request().method() === 'POST'),
      card.locator('.btn-generate-variants').click(),
    ]);

    expect(ensureRes.ok()).toBeTruthy();
    expect(addRes.ok()).toBeTruthy();
    const addJson = await addRes.json();
    expect(addJson.success).toBe(true);

    await expect(page.locator('#draftModernAlertModal')).toBeVisible();
    await expect(page.locator('#draftModernAlertTitle')).toHaveText('Success');
    await expect(page.locator('#draftModernAlertMsg')).toContainText('Successfully saved');
    await page.locator('#draftModernAlertModal button[data-bs-dismiss="modal"]').click();

    await expect(page.locator('#savedVariantsTable')).toContainText(productName);
    await expect(page.locator('#savedVariantsCountBadge')).not.toHaveText('0 variants');
  });

  /**
   * OPTION 3: Add Purchase Workspace -> "Raw Materials & Third Party" Tab
   * Route: /allmodules/purchases/create
   */
  test('Option 3: Add item in Purchases Create -> Raw Materials & Third Party tab', async ({ page }) => {
    const itemName = `AUTO RAW TP ITEM ${Date.now()}`;

    await page.goto(`${BASE_URL}/allmodules/purchases/create`, {
      waitUntil: 'domcontentloaded',
    });

    await page.locator('#pmTabRawMaterialBtn').click();
    await expect(page.locator('#pmPaneRawMaterial')).toBeVisible();

    await page.locator('#pmRawMaterialName').fill(itemName);
    await page.locator('#pmRawBrandName').fill('GRM');
    await page.locator('#pmRawColor').fill('WHITE');
    await page.locator('#pmRawSize').fill('40S');
    await page.locator('#pmRawUnit').selectOption('Pieces');
    await page.locator('#pmRawQty').fill('5');
    await page.locator('#pmRawRate').fill('120');
    await page.locator('#pmRawGstType').selectOption('BOTH');
    await page.locator('#pmRawGst').fill('5');

    const firstSupplierOpt = page.locator('#supplierListContainer .supplier-opt-item[data-id]:not([data-id=""])').first();
    if ((await firstSupplierOpt.count()) > 0) {
      await page.locator('#supplierDropdownBtn').click();
      await firstSupplierOpt.click();
    }

    const [saveRes] = await Promise.all([
      page.waitForResponse((res) => /\/purchases\/mapping\/draft\/\d+\/add-product/.test(res.url()) && res.request().method() === 'POST'),
      page.locator('#pmBtnSaveRawMaterial').click(),
    ]);

    expect(saveRes.ok()).toBeTruthy();
    const json = await saveRes.json();
    expect(json.success).toBe(true);
    await expect(page.locator('#pmSavedVariantsBody')).toContainText(itemName);
  });
});