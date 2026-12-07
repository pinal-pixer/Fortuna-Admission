import fs from 'fs';
import path from 'path';
import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';
import { pickBsOption } from './pickBsOption.helper.js';

export const GS_SERVICE_ACCOUNT_PATH = process.env.GS_SERVICE_ACCOUNT_PATH || 'tests/fixtures/gs-service-account.json';

export async function createGoogleSheetApi(page) {

    // Configure API key if not already set
    await page.getByRole('link', { name: 'wpDataTables' }).first().click();
    await dismissUpdateModal(page);
    await page.locator('#toplevel_page_wpdatatables-dashboard').getByRole('link', { name: 'Settings' }).click();
    await page.getByRole('tab', { name: 'Google Spreadsheet API' }).click();

    if (!(await page.getByText('Your Google service account:').isVisible())) {
        const keyJson = fs.readFileSync(
            path.join(process.cwd(), GS_SERVICE_ACCOUNT_PATH), 'utf8'
        );
        await page.locator('#wdt-google-sheet-settings').click();
        await page.locator('#wdt-google-sheet-settings').fill(keyJson);
        await page.getByRole('button', { name: 'Validate & Save' }).click();
    }
    // Create google sheet table with publish to web option
    await page.getByRole('link', { name: 'Create a Table', exact: true }).click();
    await page.getByRole('heading', { name: 'Create a data table linked to an existing data source.' }).click();
    await page.getByRole('button', { name: 'Next ' }).click();
    await page.locator('#wdt-table-title-edit').dblclick();
    await page.locator('#wdt-table-title-edit').fill('GS - publish to web');
    await pickBsOption(page, 'wdt-table-type', 'Google Spreadsheet');
    await page.getByRole('textbox', { name: 'Paste URL or path, or click' }).click();
    await page.getByRole('textbox', { name: 'Paste URL or path, or click' }).fill('https://docs.google.com/spreadsheets/d/1k3G1k-0S1Uh0tx_Dzx5uYdSLFdN5escNhBESgbOV_Ik/edit?usp=sharing');
    await page.getByRole('button', { name: ' Save Changes' }).click();

    // Get shortcode and create a page with it
    const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
    const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0];

    await createPageWithShortcode(page, 'GS - publish to web (API)', shortcode);
}
