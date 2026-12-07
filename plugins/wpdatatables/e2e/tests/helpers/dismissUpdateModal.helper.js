export async function dismissUpdateModal(page) {
    const modal = page.locator('#wdt-update-modal');

    // The modal can render a few seconds after the click (fresh installs fetch
    // update info from wpdatatables.com), so poll instead of a one-shot check.
    const appeared = await modal
        .waitFor({ state: 'visible', timeout: 4000 })
        .then(() => true)
        .catch(() => false);
    if (!appeared) return;

    await modal.locator('.wdt-update-modal-close').click();
    await modal.waitFor({ state: 'hidden' }).catch(() => {});
}
