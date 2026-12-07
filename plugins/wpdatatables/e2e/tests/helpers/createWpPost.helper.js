import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';

export async function createPost(page) {

    await page.getByRole('link', { name: 'wpDataTables' }).first().click();
    await dismissUpdateModal(page);
    await page.getByRole('link', { name: ' Create a Table' }).click();
    await page.getByText('Build a WP Post Table. Automatically create a data table based on WordPress').click();
    await page.getByRole('button', { name: 'Next ' }).click();
    await page.getByRole('combobox', { name: 'All' }).first().click();
    await page.getByRole('option', { name: ' Post' }).click();
    await page.locator('div:nth-child(8) > div:nth-child(2) > div > div').first().click();
    await page.locator('#wdt-constructor-wp-posts-table-name').click();
    await page.locator('#wdt-constructor-wp-posts-table-name').fill('Test WP post table');
    await page.getByRole('button', { name: 'Next ' }).click();
    await page.getByRole('button', { name: 'Create the table ' }).click();
    await page.getByText('Open in standard editor').click();

    // Get shortcode and create a page with it
    const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
    const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

    await createPageWithShortcode(page, 'WP post table', shortcode);
}