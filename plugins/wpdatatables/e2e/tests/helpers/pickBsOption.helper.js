export async function pickBsOption(page, selectId, optionText) {
    await page.locator(`button[data-id="${selectId}"]`).click();
    await page.locator('.dropdown-menu.open a[role="option"]')
        .filter({ hasText: optionText }).first().click();
}
