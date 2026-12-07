import { ADMIN_URL } from './envConfig.helper.js';
import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';

export async function createWooTable(page) {

        // Create WooCommerce table
        await page.goto(ADMIN_URL);
        await page.getByRole('link', { name: 'wpDataTables' }).first().click();
        await dismissUpdateModal(page);
        await page.getByRole('link', { name: ' Create a Table' }).click();
        await page.getByText('Build a WooCommerce Table. Create a detailed WooCommerce product table with').click();
        await page.getByRole('button', { name: 'Next ' }).click();
        await page.getByRole('combobox', { name: 'All', exact: true }).click();
        await page.getByRole('option', { name: ' Published' }).click();
        await page.locator('#wdt-constructor-wp-woo-table-name').click();
        await page.locator('#wdt-constructor-wp-woo-table-name').fill('Test Woo table');
        await page.getByRole('button', { name: 'Next ' }).click();
        await page.getByRole('button', { name: 'Create the table' }).click();

        // Get shortcode and create a page with it
        const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
        const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

        await createPageWithShortcode(page, 'Woo table', shortcode);
    }