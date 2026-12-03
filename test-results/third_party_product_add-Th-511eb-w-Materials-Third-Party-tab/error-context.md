# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: third_party_product_add.spec.js >> Third-Party Product Add Options >> Option 3: Add item in Purchases Create -> Raw Materials & Third Party tab
- Location: third_party_product_add.spec.js:215:3

# Error details

```
Error: expect(page).not.toHaveURL(expected) failed

Expected pattern: not /\/login$/
Received string: "https://lyrical-mediumspringgreen-penguin-97.hostingersite.com/login"

Call log:
  - Expect "not toHaveURL" with timeout 5000ms
    3 × locator resolved to <html lang="en" data-bs-theme="light">…</html>
      - unexpected value "https://lyrical-mediumspringgreen-penguin-97.hostingersite.com/login"
  - Target page, context or browser has been closed

```

```yaml
- text: 
- heading "GRM Inventory" [level=1]
- paragraph: Inventory Management System
- text: Invalid username, email, employee ID or password.
- textbox " Username, Email or Employee ID":
  - /placeholder: Username, Email or Employee ID
  - text: EMP0008
- text:  Username, Email or Employee ID
- textbox " Password":
  - /placeholder: Password
- text:  Password
- button "Toggle password visibility": 
- button " Sign In"
```

# Test source

```ts
  1   | // @ts-check
  2   | const { test, expect } = require('@playwright/test');
  3   | 
  4   | const BASE_URL = (
  5   |   process.env.APP_URL ||
  6   |   'https://lyrical-mediumspringgreen-penguin-97.hostingersite.com/'
  7   | ).replace(/\/+$/, '');
  8   | const USERNAME = process.env.TEST_USER || 'admin';
  9   | const PASSWORD = process.env.TEST_PASS || 'admin123';
  10  | 
  11  | /**
  12  |  * Helper: Log in via views/auth/login.php (#loginForm)
  13  |  * @param {import('@playwright/test').Page} page
  14  |  */
  15  | async function login(page) {
  16  |   await page.goto(`${BASE_URL}/login`, { waitUntil: 'domcontentloaded' });
  17  |   await page.locator('#username').fill(USERNAME);
  18  |   await page.locator('#password').fill(PASSWORD);
  19  |   await Promise.all([
  20  |     page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
  21  |     page.locator('#loginForm button.btn-login[type="submit"]').click(),
  22  |   ]);
> 23  |   await expect(page).not.toHaveURL(/\/login$/);
      |                          ^ Error: expect(page).not.toHaveURL(expected) failed
  24  | }
  25  | 
  26  | /**
  27  |  * Helper: Select the first non-empty, enabled, visible option from a <select>
  28  |  * @param {import('@playwright/test').Locator} selectLocator
  29  |  */
  30  | async function selectFirstValidOption(selectLocator) {
  31  |   const value = await selectLocator.evaluate((el) => {
  32  |     if (!(el instanceof HTMLSelectElement)) return '';
  33  |     const opts = Array.from(el.options);
  34  |     const valid = opts.find((o) => o.value && !o.disabled && !o.hidden);
  35  |     return valid ? valid.value : '';
  36  |   });
  37  |   if (!value) return null;
  38  |   await selectLocator.selectOption(value);
  39  |   return value;
  40  | }
  41  | 
  42  | test.describe('Third-Party Product Add Options', () => {
  43  |   test.beforeEach(async ({ page }) => {
  44  |     await login(page);
  45  |   });
  46  | 
  47  |   /**
  48  |    * OPTION 1: Third-Party Catalog Style Add (/allmodules/purchases/mapping/catalog/create)
  49  |    * Covers:
  50  |    *  - Dependent subcategories API (?catalog_source=THIRD_PARTY)
  51  |    *  - Optional HSN field (can be left blank)
  52  |    *  - Inline selling_price > mrp warning (#tp_price_warning)
  53  |    *  - Form submit -> redirect to catalog list & search check (#tpCatalogTableBody tr.tp-catalog-row)
  54  |    */
  55  |   test('Option 1: Add Third-Party Catalog Style & verify Selling Price > MRP warning', async ({ page }) => {
  56  |     const uniqueName = `AUTO TP STYLE ${Date.now()}`;
  57  | 
  58  |     await page.goto(`${BASE_URL}/allmodules/purchases/mapping/catalog/create`, {
  59  |       waitUntil: 'domcontentloaded',
  60  |     });
  61  |     const form = page.locator('#formCreateThirdPartyProduct');
  62  |     await expect(form).toBeVisible();
  63  | 
  64  |     await page.locator('#tp_name').fill(uniqueName);
  65  | 
  66  |     const [subResponse] = await Promise.all([
  67  |       page
  68  |         .waitForResponse((res) => res.url().includes('/api/subcategories/'), { timeout: 5000 })
  69  |         .catch(() => null),
  70  |       selectFirstValidOption(page.locator('#tp_category_id')),
  71  |     ]);
  72  |     if (subResponse) {
  73  |       await selectFirstValidOption(page.locator('#tp_subcategory_id')).catch(() => {});
  74  |     }
  75  | 
  76  |     await form.locator('input[name="color"]').fill('NAVY BLUE');
  77  |     await form.locator('input[name="size"]').fill('L');
  78  |     await form.locator('select[name="unit"]').selectOption('PCS');
  79  | 
  80  |     // Negative check: Selling Price > MRP displays inline #tp_price_warning
  81  |     await page.locator('#tp_purchase_rate').fill('180');
  82  |     await page.locator('#tp_mrp').fill('300');
  83  |     await page.locator('#tp_selling_price').fill('350');
  84  |     await expect(page.locator('#tp_price_warning')).toBeVisible();
  85  | 
  86  |     // Valid prices: Selling Price <= MRP hides warning & updates margin readout
  87  |     await page.locator('#tp_selling_price').fill('250');
  88  |     await expect(page.locator('#tp_price_warning')).toBeHidden();
  89  |     await expect(page.locator('#tp_margin_val')).not.toHaveText('');
  90  | 
  91  |     await Promise.all([
  92  |       page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
  93  |       form.locator('button[type="submit"]').click(),
  94  |     ]);
  95  | 
  96  |     await expect(page).toHaveURL(/purchases\/mapping\/catalog(?:\?.*)?$/);
  97  | 
  98  |     const searchInput = page.locator('input[name="search"]');
  99  |     await searchInput.fill(uniqueName);
  100 |     await Promise.all([
  101 |       page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
  102 |       searchInput.press('Enter'),
  103 |     ]);
  104 | 
  105 |     await expect(
  106 |       page.locator('#tpCatalogTableBody tr.tp-catalog-row', { hasText: uniqueName })
  107 |     ).toBeVisible();
  108 |   });
  109 | 
  110 |   /**
  111 |    * OPTION 2: Third-Party Mapping Bill / Draft Add Product + Variants
  112 |    * Covers:
  113 |    *  - Category hierarchy chips (.gen-size-chip / .gen-color-chip) & .gen-variant-rates-body
  114 |    *  - Selling Price > MRP guard (#draftModernAlertModal)
  115 |    *  - Missing Supplier guard on ensure-draft
  116 |    *  - AJAX draft auto-creation (/api/purchases/mapping/ensure-draft) + /add-product save
  117 |    *  - Saved Variants table (#savedVariantsTable) & counter (#savedVariantsCountBadge)
  118 |    */
  119 |   test('Option 2: Add Multi-Variant Third-Party Product in Mapping Draft', async ({ page }) => {
  120 |     const productName = `AUTO TP BILL PROD ${Date.now()}`;
  121 |     const invoiceNumber = `INV-TP-${Date.now()}`;
  122 |     const todayIso = new Date().toISOString().slice(0, 10);
  123 | 
```