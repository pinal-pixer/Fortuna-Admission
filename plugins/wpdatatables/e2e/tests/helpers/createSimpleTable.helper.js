import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';

export async function createSimpleTable(page) {
    await page.getByRole('link', { name: 'wpDataTables' }).first().click();
    await dismissUpdateModal(page);

    await page.getByRole('link', { name: 'Create a Table', exact: true }).click();
    await page.getByRole('heading', { name: 'Create a simple table from' }).click();
    await page.getByRole('button', { name: 'Next ' }).click();
    await page.locator('#wdt-constructor-simple-table-name').dblclick();
    await page.locator('#wdt-constructor-simple-table-name').dblclick();
    await page.locator('#wdt-constructor-simple-table-name').dblclick();
    await page.locator('#wdt-constructor-simple-table-name').fill('Test lite');
    await page.getByRole('button', { name: 'Generate table' }).click();
    await page.locator('td').first().click();
    await page.locator('#wpdt-table-editor').getByRole('textbox').fill('aaa');
    // Column headers are <th>, which Playwright maps to the columnheader role, not cell.
    // (Up to 1.51 it resolved them as cell, so this read getByRole('cell') before.)
    await page.getByRole('columnheader', { name: 'B', exact: true }).locator('div').click();
    await page.getByRole('button', { name: '' }).click();
    await page.locator('.pcr-swatches > button:nth-child(2)').click();
    await page.getByLabel('save and close').click();
    await page.getByRole('button', { name: ' Save Changes' }).click();

    const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
    const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

    await createPageWithShortcode(page, 'Simple table', shortcode);
}