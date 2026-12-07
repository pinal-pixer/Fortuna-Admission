import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';
import { pickBsOption } from './pickBsOption.helper.js';

export async function createSQLQueryTable(page) {

        await page.getByRole('link', { name: 'wpDataTables' }).first().click();
        await dismissUpdateModal(page);
        await page.getByRole('link', { name: ' Create a Table' }).click();
        await page.getByRole('heading', { name: 'Create a data table linked to an existing data source.' }).click();
        await page.getByRole('button', { name: 'Next ' }).click();
        await pickBsOption(page, 'wdt-table-type', 'SQL query');
        await page.getByText('/** * Here you can insert custom SQL query */').click();
        await page.locator('#wdt-mysql-query').getByRole('textbox').fill('select * from wp_posts');
        await page.locator('#wdt-table-title-edit').click();
        await page.locator('#wdt-table-title-edit').fill('Test SQL query table');
        await page.locator('#wdt-tour-actions').getByRole('button', { name: ' Save Changes' }).click();

        // Get shortcode and create a page with it
        const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
        const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

        await createPageWithShortcode(page, 'SQL query table', shortcode);
    }