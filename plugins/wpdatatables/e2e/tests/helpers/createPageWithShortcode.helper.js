import { expect } from '@playwright/test';
import { ADMIN_URL } from './envConfig.helper.js';

export async function createPageWithShortcode(page, title, shortcode) {
    await page.goto(ADMIN_URL);
    await page.waitForLoadState('domcontentloaded');

    const { link } = await page.evaluate(async ({ title, shortcode }) => {
        const nonce = window.wpApiSettings?.nonce;
        const res = await fetch('/index.php?rest_route=/wp/v2/pages', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': nonce,
            },
            body: JSON.stringify({ title, content: shortcode, status: 'publish' }),
        });

        if (!res.ok) {
            throw new Error(`Failed to create page "${title}": ${res.status} ${await res.text()}`);
        }

        return res.json();
    }, { title, shortcode });

    await page.goto(link);

    const table = page.locator('table.wpDataTable');
    await expect(table).toBeVisible();
    await expect(table.locator('tbody tr').first()).toBeVisible();
}
