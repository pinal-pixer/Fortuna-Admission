import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';
import { pickBsOption } from './pickBsOption.helper.js';
export async function createExcelTable(page) {

    await page.getByRole('link', { name: 'wpDataTables' }).first().click();
    await dismissUpdateModal(page);
    await page.getByRole('link', { name: ' Create a Table' }).click();
    await page.locator('div:nth-child(2) > .card > .card-header').first().click();
    await page.getByRole('button', { name: 'Next ' }).click();
    await page.locator('#wdt-table-title-edit').click();
    await page.locator('#wdt-table-title-edit').dblclick();
    await page.locator('#wdt-table-title-edit').fill('Test EXCEL');
    await pickBsOption(page, 'wdt-table-type', 'Excel file');
    await page.getByRole('button', { name: 'Browse...' }).click();

    const uploadFilesTab = page.getByRole('tab', { name: 'Upload files' });
    if (await uploadFilesTab.isVisible().catch(() => false)) {
        await page.getByRole('tab', { name: 'Media Library' }).click();
    }

    await page.getByRole('checkbox', { name: 'FRUITS' }).first().click();
    await page.getByRole('button', { name: 'Use selected file' }).click();
    await page.locator('#wdt-tour-actions').getByRole('button', { name: ' Save Changes' }).click();


    const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
    const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

    await createPageWithShortcode(page, 'test EXCEL', shortcode);
}