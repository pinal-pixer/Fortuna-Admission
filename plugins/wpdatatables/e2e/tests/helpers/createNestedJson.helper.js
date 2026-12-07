import { ADMIN_URL, INTERNAL_BASE_URL } from './envConfig.helper.js';
import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';
import { pickBsOption } from './pickBsOption.helper.js';

export async function createNestedJsonTable(page) {

        await page.goto(ADMIN_URL);
        await page.getByRole('link', { name: 'wpDataTables' }).first().click();
        await dismissUpdateModal(page);
        await page.getByRole('link', { name: ' Create a Table' }).click();
        await page.getByText('Create a data table linked to an existing data source. Excel, CSV, Google').click();
        await page.getByRole('button', { name: 'Next ' }).click();
        await page.locator('#wdt-table-title-edit').click();
        await page.locator('#wdt-table-title-edit').dblclick();
        await page.locator('#wdt-table-title-edit').fill('Test Nested JSON table');
        await pickBsOption(page, 'wdt-table-type', 'Nested JSON');
        await page.getByRole('textbox', { name: 'Insert or paste JSON URL' }).click();
        await page.getByRole('textbox', { name: 'Insert or paste JSON URL' }).fill(`${INTERNAL_BASE_URL}/wp-content/uploads/e2e-fixtures/nested-products.json`);
        await page.getByRole('button', { name: 'Get JSON roots' }).click();
        await page.getByRole('button', { name: ' Save Changes' }).click();


        // Get shortcode and create a page with it
        const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
        const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

        await createPageWithShortcode(page, 'Nested JSON table', shortcode);
    }