import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';
import { pickBsOption } from './pickBsOption.helper.js';

export async function createGoogleSheetWeb(page) {
    // Create google sheet table with publish to web option

    await page.getByRole('link', { name: 'wpDataTables' }).first().waitFor({ state: 'visible' });
    await page.getByRole('link', { name: 'wpDataTables' }).first().click();
    await dismissUpdateModal(page);
    await page.getByRole('link', { name: ' Create a Table' }).click();
    await page.getByRole('heading', { name: 'Create a data table linked to an existing data source.' }).click();
    await page.getByRole('button', { name: 'Next ' }).click();
    await page.locator('#wdt-table-title-edit').dblclick();
    await page.locator('#wdt-table-title-edit').fill('GS - publish to web');
    await pickBsOption(page, 'wdt-table-type', 'Google Spreadsheet');
    await page.getByRole('textbox', { name: 'Paste URL or path, or click' }).click();
    await page.getByRole('textbox', { name: 'Paste URL or path, or click' }).fill('https://docs.google.com/spreadsheets/d/e/2PACX-1vSVabjxtWxutfADYVhAbAkuGERXOZFfSKPbCAAFauDvs6U_N69nDYtXfbtzDMni2If5-36rTS1zEaKC/pubhtml');
    const saveChangesButton = page.getByRole('button', { name: ' Save Changes' });
    await saveChangesButton.waitFor({ state: 'visible', timeout: 10000 });
    await saveChangesButton.click();

    // Get shortcode and create a page with it
    const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
    const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

    await createPageWithShortcode(page, 'GS - publish to web', shortcode);
}