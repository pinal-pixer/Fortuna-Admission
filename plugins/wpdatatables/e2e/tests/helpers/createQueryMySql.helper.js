import { ADMIN_URL } from './envConfig.helper.js';
import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';

export async function createQueryMySqlTable(page) {

    // Create a MySQL query table
    await page.goto(ADMIN_URL);
    await page.getByRole('link', { name: 'wpDataTables' }).first().click();
    await dismissUpdateModal(page);
    await page.getByRole('link', { name: ' Create a Table' }).click();
    await page.getByText('Generate a query to the MySQL database. Create a SQL-query-based data table by').click();
    await page.getByRole('button', { name: 'Next ' }).click();
    await page.locator('#wdt-constructor-mysql-tables-block > div:nth-child(2)').click();
    await page.getByRole('cell', { name: 'wp_posts' }).click();
    await page.getByRole('button', { name: '' }).first().click();
    await page.getByRole('cell', { name: 'wp_posts.ID' }).click();
    await page.getByRole('cell', { name: 'wp_posts.post_author' }).click();
    await page.getByRole('cell', { name: 'wp_posts.post_title' }).click();
    await page.getByRole('button', { name: '' }).nth(1).click();
    await page.getByRole('button', { name: 'Next ' }).click();
    await page.getByRole('button', { name: 'Create the table ' }).click();
    await page.getByText('Open in standard editor').click();
    await page.locator('#wdt-table-title-edit').dblclick();
    await page.locator('#wdt-table-title-edit').fill('Test MySQL query table');
    await page.locator('#wdt-tour-actions').getByRole('button', { name: ' Save Changes' }).click();

    // Get shortcode and create a page with it
    const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
    const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

    await createPageWithShortcode(page, 'MySQL query table', shortcode);
}