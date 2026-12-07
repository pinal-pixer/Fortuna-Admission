import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';
import { pickBsOption } from './pickBsOption.helper.js';
import { INTERNAL_BASE_URL } from './envConfig.helper.js';

export async function createJsonTable(page) {

        await page.getByRole('link', { name: 'wpDataTables' }).first().click();
        await dismissUpdateModal(page);
        await page.getByRole('link', { name: ' Create a Table' }).click();
        await page.getByText('Create a data table linked to an existing data source. Excel, CSV, Google').click();
        await page.getByRole('button', { name: 'Next ' }).click();
        await page.locator('#wdt-table-title-edit').click();
        await page.locator('#wdt-table-title-edit').dblclick();
        await page.locator('#wdt-table-title-edit').fill('Test JSON table');
        await pickBsOption(page, 'wdt-table-type', 'JSON file');
        await page.getByRole('textbox', { name: 'Paste URL or path, or click' }).click();
        await page.getByRole('textbox', { name: 'Paste URL or path, or click' }).fill(`${INTERNAL_BASE_URL}/wp-content/uploads/e2e-fixtures/employees.json`);
        await page.getByRole('button', { name: ' Save Changes' }).click();

        // Get shortcode and create a page with it
        const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
        const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

        await createPageWithShortcode(page, 'JSON table', shortcode);
    }