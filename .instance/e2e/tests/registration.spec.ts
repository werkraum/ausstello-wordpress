import {expect, test, type Page} from '@playwright/test';

// Anmeldung im Modal (Backend: templates/output/_registration_*.html.twig, registration.js).
// Neu, nicht aus TYPO3 portiert (die Vorlage prueft noch <ausstello-anmeldung>). Braucht
// einen buchbaren Termin aus den Entwicklungsdaten (RegistrationFixtures); ohne wird
// uebersprungen. Jeder Lauf legt eine echte Anmeldung an (Mail landet in Mailpit).

const EVENT = 'Rosenführung mit Anmeldung';

/** Detailadressen der Termine mit Anmeldung, spaeteste zuerst (dort sind am ehesten Plaetze frei) */
const registrationDetails = async (page: Page): Promise<string[]> => {
    await page.goto(`/veranstaltungen?filter%5Bquery%5D=${encodeURIComponent(EVENT)}`);
    const links = await page.locator('a.ausstello-list-teaser').evaluateAll(
        (anchors) => anchors.map((a) => (a as HTMLAnchorElement).href),
    );

    return links.reverse();
};

test('Anmeldung: Button oeffnet das Modal, Formular laedt, Absenden zeigt Erfolg', async ({page}) => {
    const violations: string[] = [];
    page.on('console', (message) => {
        if (/Content Security Policy/i.test(message.text())) {
            violations.push(message.text());
        }
    });

    let found = false;
    for (const url of await registrationDetails(page)) {
        await page.goto(url);
        if (await page.locator('.ausstello-registration-open').count() > 0) {
            found = true;
            break;
        }
    }
    test.skip(!found, `Kein buchbarer Termin "${EVENT}" in den Daten des Backends`);

    await page.locator('.ausstello-registration-open').first().click();
    const dialog = page.locator('dialog.ausstello-registration-dialog[open]');
    await expect(dialog).toBeVisible();
    await expect(dialog).toHaveAttribute('data-registration-url', /\/anmeldung\/termin\/\d+$/);
    const form = dialog.locator('form.ausstello-registration-form');
    await expect(form).toBeVisible();

    // Alle Pflichtfelder fuellen, egal welche Vorlage der Termin hat
    const stamp = Date.now();
    for (const field of await form.locator('input[required]:visible, select[required]:visible, textarea[required]:visible').all()) {
        const type = (await field.getAttribute('type')) ?? (await field.evaluate((el) => el.tagName.toLowerCase()));
        if (type === 'checkbox' || type === 'radio') {
            await field.check();
        } else if (type === 'email') {
            await field.fill(`e2e+${stamp}@example.test`);
        } else if (type === 'number') {
            await field.fill((await field.getAttribute('min')) ?? '1');
        } else if (type === 'select') {
            await field.selectOption({index: 1});
        } else if (type !== 'file' && (await field.inputValue()) === '') {
            await field.fill('E2E');
        }
    }
    await form.locator('.ausstello-registration-submit').click();

    await expect(dialog.locator('.ausstello-registration-success')).toBeVisible();
    expect(violations).toEqual([]);

    await dialog.locator('.ausstello-registration-close').click();
    await expect(page.locator('dialog.ausstello-registration-dialog[open]')).toHaveCount(0);
});
