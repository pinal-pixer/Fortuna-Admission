import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';

export async function createImportedManualTable(page) {
        // Create imported manual table
        //await page.goto(ADMIN_URL);
        await page.getByRole('link', { name: 'wpDataTables' }).first().waitFor({ state: 'visible' });

        await page.getByRole('link', { name: 'wpDataTables' }).first().click();
        await dismissUpdateModal(page);
        await page.getByRole('link', { name: ' Create a Table' }).click();
        await page.getByText('Create a data table by importing data from a data source. Excel, CSV, Google').click();
        await page.getByRole('button', { name: 'Next ' }).click();
        await page.getByRole('button', { name: 'Browse...' }).click();
        await page.getByRole('searchbox', { name: 'Search media' }).click();
        await page.getByRole('searchbox', { name: 'Search media' }).fill('travel ');
        await page.getByRole('checkbox', { name: /Travel-Agency/ }).click();
        await page.getByRole('button', { name: 'Choose file' }).click();
        await page.getByRole('button', { name: 'Next ' }).click();
        await page.getByRole('button', { name: 'Create the table ' }).click();
        await page.getByText('Open in standard editor').click();
        await page.locator('#wdt-table-title-edit').click();
        await page.locator('#wdt-table-title-edit').press('ArrowRight');
        await page.locator('#wdt-table-title-edit').press('ArrowRight');
        await page.locator('#wdt-table-title-edit').press('ArrowRight');
        await page.locator('#wdt-table-title-edit').fill('Imported manual table');
        await page.locator('#wdt-tour-actions').getByRole('button', { name: ' Save Changes' }).click();

        // Get shortcode and create a page with it
        const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
        const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

        await createPageWithShortcode(page, 'Imported manual table', shortcode);
    }