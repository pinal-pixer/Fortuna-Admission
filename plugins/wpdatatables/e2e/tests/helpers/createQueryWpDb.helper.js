import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';

export async function createQueryWpDbTable(page) {

        // Create a WPDB query table
        await page.getByRole('link', { name: 'wpDataTables' }).first().click();
        await dismissUpdateModal(page);
        await page.getByRole('link', { name: ' Create a Table' }).click();
        await page.getByText('Generate a query to the WordPress database. Create a MySQL-query-based data').click();
        await page.getByRole('button', { name: 'Next ' }).click();
        await page.getByRole('cell', { name: 'post', exact: true }).click();
        await page.getByRole('button', { name: '' }).first().click();
        await page.getByRole('cell', { name: 'post.ID' }).click();
        await page.getByRole('cell', { name: 'post.post_date', exact: true }).click();
        await page.getByRole('button', { name: '' }).nth(1).click();
        await page.getByRole('button', { name: 'Next ' }).click();
        await page.getByRole('button', { name: 'Create the table ' }).click();
        await page.getByText('Open in standard editor').click();
        await page.locator('#wdt-table-title-edit').click();
        await page.locator('#wdt-table-title-edit').press('ArrowRight');
        await page.locator('#wdt-table-title-edit').press('ArrowRight');
        await page.locator('#wdt-table-title-edit').press('ArrowRight');
        await page.locator('#wdt-table-title-edit').fill('Test WPDB query table');
        await page.locator('#wdt-tour-actions').getByRole('button', { name: ' Save Changes' }).click();

        // Get shortcode and create a page with it
        const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
        const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

        await createPageWithShortcode(page, 'WPDB query table', shortcode);
    }