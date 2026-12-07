import { ADMIN_URL } from './envConfig.helper.js';
import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';

export async function createManualTable(page) {

        // Create manual table
        await page.goto(ADMIN_URL);
        await page.getByRole('link', { name: 'wpDataTables' }).first().click();
        await dismissUpdateModal(page);
        await page.getByRole('link', { name: ' Create a Table' }).click();
        await page.getByText('Create a data table manually. Define the number and type of columns, and fill').click();
        await page.getByRole('button', { name: 'Next ' }).click();
        await page.locator('.col-sm-10 > .fg-line > .form-control').first().click();
        await page.locator('.col-sm-10 > .fg-line > .form-control').first().fill('Test 1');
        await page.locator('div:nth-child(2) > .card > .card-header > .col-sm-10 > .fg-line > .form-control').click();
        await page.locator('div:nth-child(2) > .card > .card-header > .col-sm-10 > .fg-line > .form-control').fill('Test 2');
        await page.locator('div:nth-child(4) > .card > .card-header > .actions > li > a').click();
        await page.locator('div:nth-child(3) > .card > .card-header > .actions > li > a').click();
        await page.locator('#wdt-constructor-manual-table-name').click();
        await page.locator('#wdt-constructor-manual-table-name').fill('Test manual table');
        await page.getByRole('button', { name: 'Create the table ' }).click();
        await page.getByText('Open in standard editor').click();
        await page.getByRole('button', { name: ' New entry' }).click();
        await page.getByLabel('Test 1 :').click();
        await page.getByLabel('Test 1 :').fill('value 1');
        await page.getByLabel('Test 2 :').click();
        await page.getByLabel('Test 2 :').fill('value 2');
        await page.getByText('Apply and add new').click();
        await page.getByLabel('Test 1 :').click();
        await page.getByLabel('Test 1 :').fill('value 3');
        await page.getByLabel('Test 2 :').click();
        await page.getByLabel('Test 2 :').fill('value 4');
        await page.getByText('OK', { exact: true }).click();
        await page.getByRole('cell', { name: 'value 4' }).click();
        await page.getByRole('button', { name: ' Delete' }).click();
        await page.locator('#table_1_wdt-browse-delete-button').click();

        // Get shortcode and create a page with it
        const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
        const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

        await createPageWithShortcode(page, 'Manual table', shortcode);
    }