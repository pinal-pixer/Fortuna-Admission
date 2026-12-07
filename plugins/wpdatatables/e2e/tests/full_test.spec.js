import fs from 'fs';
import path from 'path';
import { test } from '@playwright/test';
import { ADMIN_URL } from './helpers/envConfig.helper.js';
import { isReachable } from './helpers/networkCheck.helper.js';
import { createSimpleTable } from './helpers/createSimpleTable.helper';
import { createCsvTable } from './helpers/createCsv.helper';
import { createExcelTable } from './helpers/createExcel.helper';
import { createGoogleSheetApi, GS_SERVICE_ACCOUNT_PATH } from './helpers/createGsApi.helper';
import { createGoogleSheetWeb } from './helpers/createGsWeb.helper';
import { createImportedManualTable } from './helpers/createImportedManualTable.helper';
import { createJsonTable } from './helpers/createJson.helper';
import { createManualTable } from './helpers/createManualTable.helper';
import { createNestedJsonTable } from './helpers/createNestedJson.helper';
import { createQueryMySqlTable } from './helpers/createQueryMySql.helper';
import { createQueryWpDbTable } from './helpers/createQueryWpDb.helper';
import { createSQLQueryTable } from './helpers/createSqlQuery.helper';
import { createPost } from './helpers/createWpPost.helper';
import { createXmlTable } from './helpers/createXml.helper';

test.beforeEach(async ({ page }) => {
    await page.goto(ADMIN_URL);
});

test('Simple Table', async ({ page }) => {
    await createSimpleTable(page);
});

test('CSV Table', async ({ page }) => {
    await createCsvTable(page);
});

test('EXCEL Table', async ({ page }) => {
    await createExcelTable(page);
});

test('Google Sheet API', async ({ page }) => {
    const hasKey = fs.existsSync(path.join(process.cwd(), GS_SERVICE_ACCOUNT_PATH));
    test.skip(!hasKey, 'GS service account not configured (see README for setup)');

    const reachable = await isReachable('https://sheets.googleapis.com');
    test.skip(!reachable, 'Google Sheets API is unreachable');

    await createGoogleSheetApi(page);
});

test('Google Sheet Web', async ({ page }) => {
    const reachable = await isReachable('https://docs.google.com');
    test.skip(!reachable, 'Google Docs is unreachable');

    await createGoogleSheetWeb(page);
});

test('Imported Manual Table', async ({ page }) => {
    await createImportedManualTable(page);
});

test('JSON Table', async ({ page }) => {
    await createJsonTable(page);
});

test('Manual Table', async ({ page }) => {
    await createManualTable(page);
});

test('Nested JSON Table', async ({ page }) => {
    await createNestedJsonTable(page);
});

test('Query MySQL Table', async ({ page }) => {
    await createQueryMySqlTable(page);
});

test('Query WpDb Table', async ({ page }) => {
    await createQueryWpDbTable(page);
});

test('SQL Query Table', async ({ page }) => {
    await createSQLQueryTable(page);
});

test('WP Post Table', async ({ page }) => {
    await createPost(page);
});

// Not implemented yet, as it requires WooCommerce to be installed and configured
// test('Woo Table', async ({ page }) => {
//     await createWooTable(page);
// });

test('XML Table', async ({ page }) => {
    await createXmlTable(page);
});
