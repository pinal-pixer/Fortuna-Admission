import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';
import { pickBsOption } from './pickBsOption.helper.js';
import { INTERNAL_BASE_URL } from './envConfig.helper.js';

export async function createXmlTable(page) {


    await page.getByRole('link', { name: 'wpDataTables' }).first().click();
    await dismissUpdateModal(page);
    await page.getByRole('link', { name: ' Create a Table' }).click();
    await page.getByText('Create a data table linked to an existing data source. Excel, CSV, Google').click();
    await page.getByRole('button', { name: 'Next ' }).click();
    await page.locator('#wdt-table-title-edit').dblclick();
    await page.locator('#wdt-table-title-edit').fill('Create XML table');
    await pickBsOption(page, 'wdt-table-type', 'XML file');

    await page.getByRole('textbox', { name: 'Paste URL or path, or click' }).click();
    await page.getByRole('textbox', { name: 'Paste URL or path, or click' }).fill(`${INTERNAL_BASE_URL}/wp-content/uploads/e2e-fixtures/cars_dummy_db.xml`);

    await page.getByRole('button', { name: ' Save Changes' }).click();
    await page.locator('#wdt-tour-actions').getByRole('button', { name: ' Save Changes' }).click();


    const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
    const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

    await createPageWithShortcode(page, 'test XML', shortcode);
}