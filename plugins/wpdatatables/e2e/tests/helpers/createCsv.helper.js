import { createPageWithShortcode } from './createPageWithShortcode.helper.js';
import { dismissUpdateModal } from './dismissUpdateModal.helper.js';
import { pickBsOption } from './pickBsOption.helper.js';

export async function createCsvTable(page) {

  await page.getByRole('link', { name: 'wpDataTables' }).first().click();
  await dismissUpdateModal(page);

  await page.getByRole('link', { name: ' Create a Table' }).click();
  await page.getByText('Create a data table linked to an existing data source. Excel, CSV, Google').click();
  await page.getByRole('button', { name: 'Next ' }).click();
  await page.locator('#wdt-table-title-edit').click();
  await page.locator('#wdt-table-title-edit').fill('New wpDataTaCSVble');
  await page.locator('#wdt-table-title-edit').dblclick();
  await page.locator('#wdt-table-title-edit').fill('CSV test');
  await pickBsOption(page, 'wdt-table-type', 'CSV file');
  await page.getByRole('button', { name: 'Browse...' }).click();
  const uploadFilesTab = page.getByRole('tab', { name: 'Upload files' });
  if (await uploadFilesTab.isVisible().catch(() => false)) {
    await page.getByRole('tab', { name: 'Media Library' }).click();
  }
  await page.getByLabel(/Travel-Agency/).click();
  await page.getByRole('button', { name: 'Use selected file' }).click();
  await page.getByRole('button', { name: ' Save Changes' }).click();

  await page.locator('#wdt-tour-actions').getByRole('button', { name: ' Save Changes' }).click();
  await page.getByRole('tab', { name: 'Table Tools' }).click();
  await page.getByRole('tab', { name: 'Sorting and filtering' }).click();
  await page.getByRole('tab', { name: 'Display' }).click();
  await page.getByLabel('Show table title on the page').uncheck();
  await page.locator('#wdt-tour-actions').getByRole('button', { name: ' Save Changes' }).click();

  const shortcodeText = await page.locator('#wdt-table-shortcode-id').textContent();
  const shortcode = shortcodeText.match(/\[wpdatatable id=\d+\]/)[0]; // Extract shortcode with number

  await createPageWithShortcode(page, 'test CSV', shortcode);
}