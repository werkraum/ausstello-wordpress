import {expect, test} from '@playwright/test';

// Portiert aus integrations/typo3/.instance/e2e/tests/flow.spec.ts (e287f48).

test('Liste filtern per Tag-Chip, blaettern, Detail oeffnen, Lightbox', async ({page}) => {
    await page.goto('/veranstaltungen');
    const chip = page.locator('.ausstello-form-tags-item-name').first();
    if (await chip.count()) {
        await chip.click();
        await page.waitForURL(/filter%5Btags%5D|filter\[tags\]/);
        await expect(page.locator('.ausstello-form-tags-item-name[data-selected="1"]')).toHaveCount(1);
        await page.goto('/veranstaltungen');
    }

    const next = page.locator('.ausstello-pagination-next a');
    if (await next.count()) {
        await next.click();
        await expect(page).toHaveURL(/\/veranstaltungen\?page=2$/);
        await expect(page.locator('a.ausstello-list-teaser').first()).toBeVisible();
    }

    await page.locator('a.ausstello-list-teaser').first().click();
    await expect(page).toHaveURL(/\/veranstaltungen\/[A-Za-z0-9-]+$/);
    await expect(page.locator('h1.ausstello-detail-title')).toBeVisible();

    const gallery = page.locator('#lightbox-gallery a').first();
    if (await gallery.count()) {
        await gallery.click();
        await expect(page.locator('.pswp')).toBeVisible();
    }
});

test('Mobiles Filtermodal oeffnet und schliesst', async ({page}) => {
    await page.setViewportSize({width: 390, height: 844});
    await page.goto('/veranstaltungen');
    await page.locator('.ausstello-form-modal-button').click();
    await expect(page.locator('.ausstello-form-modal.active #filter-form')).toBeVisible();
    await page.locator('#close-modal').click();
    await expect(page.locator('.ausstello-form-modal')).toBeHidden();
});

test('Keine Fehler in der Konsole', async ({page}) => {
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));
    await page.goto('/veranstaltungen');
    await page.goto('/');
    await page.goto('/themen/kinder');
    expect(errors).toEqual([]);
});

test('Filterfelder bleiben in ihrer Spalte (auch ohne globales box-sizing der Seite)', async ({page}) => {
    await page.goto('/veranstaltungen');
    const sizes = await page.evaluate(() => {
        const group = document.querySelector('.ausstello-form-date .input-group')!.getBoundingClientRect();
        const input = document.querySelector('#ausstello-form-date')!.getBoundingClientRect();
        const primary = document.querySelector('.ausstello-form-primary-category')!.getBoundingClientRect();
        return {groupWidth: group.width, inputWidth: input.width, inputHeight: input.height, primaryHeight: primary.height};
    });
    expect(sizes.inputWidth).toBeLessThanOrEqual(sizes.groupWidth + 0.5);
    expect(sizes.inputHeight).toBe(sizes.primaryHeight);
});
