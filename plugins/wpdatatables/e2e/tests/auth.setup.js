import { test, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import { loginToPro } from './helpers/login.helper.js';
import { ADMIN_URL, LOGIN_URL } from './helpers/envConfig.helper.js';

const USERNAME = process.env.WP_ADMIN_USER || 'root';
const PASSWORD = process.env.WP_ADMIN_PASS || 'pass';

const FIXTURES = [
  { file: path.join(process.cwd(), 'tests', 'fixtures', 'New-Travel-Agency.csv'), mime: 'text/plain' },
  { file: path.join(process.cwd(), 'tests', 'fixtures', 'FRUITS.xlsx'), mime: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' },
];

test('authenticate admin session', async ({ page }) => {
  await page.goto(LOGIN_URL);
  await loginToPro(page, USERNAME, PASSWORD);

  await page.goto(ADMIN_URL);
  await expect(page.locator('#wpadminbar')).toBeVisible();

  for (const { file, mime } of FIXTURES) {
    const fileName = path.basename(file);

    const result = await page.evaluate(async ({ fileName, mime, fileBase64 }) => {
      const nonce = window.wpApiSettings?.nonce;
      const check = await fetch(
        `/index.php?rest_route=/wp/v2/media&search=${encodeURIComponent(fileName)}&per_page=1`,
        { headers: { 'X-WP-Nonce': nonce } }
      );
      if (check.ok) {
        const existing = await check.json();
        if (existing.length > 0) return 'skipped';
      }

      const binary = atob(fileBase64);
      const bytes = new Uint8Array(binary.length);
      for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);

      const upload = await fetch('/index.php?rest_route=/wp/v2/media', {
        method: 'POST',
        headers: {
          'Content-Disposition': `attachment; filename="${fileName}"`,
          'Content-Type': mime,
          'X-WP-Nonce': nonce,
        },
        body: new Blob([bytes], { type: mime }),
      });
      return upload.ok ? 'uploaded' : `failed:${upload.status}:${await upload.text()}`;
    }, {
      fileName,
      mime,
      fileBase64: fs.readFileSync(file).toString('base64'),
    });

    console.log(`[auth.setup] "${fileName}": ${result}`);

    if (result.startsWith('failed:')) {
      throw new Error(`[auth.setup] Fixture upload failed for "${fileName}": ${result}`);
    }
  }

  fs.mkdirSync('.auth', { recursive: true });
  await page.context().storageState({ path: '.auth/admin.json' });
});
