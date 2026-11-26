import {expect, test} from '@playwright/test';
import {detailUrl} from './helpers';

// Was nur WordPress betrifft: Schraegstrich-Regel, Praefix-Zuordnung, echte Seite gewinnt,
// klassischer Inhalt mit Shortcodes, Ausschluss-Vorauswahl, page ohne Weiterleitung.

/** Erste Antwort ohne Weiterleitungen zu folgen: Status und Ziel */
const firstHop = async (request: import('@playwright/test').APIRequestContext, path: string) => {
    const response = await request.get(path, {maxRedirects: 0});
    return {status: response.status(), location: response.headers()['location'] ?? null};
};

test('Schraegstrich am Ende: genau eine 301 auf die Adresse ohne, Query bleibt', async ({request, baseURL}) => {
    expect(await firstHop(request, '/veranstaltungen/')).toEqual({status: 301, location: `${baseURL}/veranstaltungen`});
    expect(await firstHop(request, '/veranstaltungen/?page=2&filter%5Bquery%5D=a'))
        .toEqual({status: 301, location: `${baseURL}/veranstaltungen?page=2&filter%5Bquery%5D=a`});
    expect((await firstHop(request, '/veranstaltungen')).status).toBe(200);
    expect((await firstHop(request, '/themen/kinder/')).location).toBe(`${baseURL}/themen/kinder`);
    expect((await firstHop(request, '/klassisch/')).location).toBe(`${baseURL}/klassisch`);
});

test('Schraegstrich am Ende einer Detailadresse: 301 auf die Adresse ohne', async ({page, request}) => {
    const url = await detailUrl(page);
    expect(await firstHop(request, `${url}/`)).toEqual({status: 301, location: url});
    expect((await firstHop(request, url)).status).toBe(200);
});

test('Keine Weiterleitung auf fremde Hosts', async ({request, baseURL}) => {
    // Absolut, sonst liest der Client //evil.example/ als Adresse ohne Schema
    for (const path of ['//evil.example/', '/%2F%2Fevil.example/', '/%5Cevil.example/', '/\\evil.example/']) {
        const {location} = await firstHop(request, `${baseURL}${path}`);
        if (location !== null) {
            expect(new URL(location, baseURL).host, path).toBe(new URL(baseURL as string).host);
        }
    }
});

test('Uebrige Seiten behalten den Schraegstrich von WordPress', async ({request, baseURL}) => {
    expect(await firstHop(request, '/impressum')).toEqual({status: 301, location: `${baseURL}/impressum/`});
});

test('Praefix-Adresse zeigt den Termin', async ({page}) => {
    const url = await detailUrl(page);
    expect(new URL(url).pathname).toMatch(/^\/veranstaltungen\/[A-Za-z0-9-]+$/);
    const response = await page.goto(url);
    expect(response?.status()).toBe(200);
    await expect(page.locator('h1.ausstello-detail-title')).toHaveCount(1);
});

test('Direkt aufgerufener Termin: zurueck fuehrt auf die Listen-URL aus ausstello', async ({page, browser, baseURL}) => {
    const url = await detailUrl(page);
    // neuer Tab ohne Verlauf, wie aus einer Suchmaschine
    const direct = await browser.newPage();
    await direct.goto(url);
    const back = direct.locator('a.ausstello-back').first();
    // Nur das Ziel: Ein Klick nimmt den Browserverlauf, sobald es einen gibt (ein neuer
    // Playwright-Tab hat about:blank darin)
    await expect(back).toHaveAttribute('href', `${baseURL}/veranstaltungen`);
    await direct.close();
});

test('Echte Unterseite unter dem Praefix gewinnt', async ({page}) => {
    const response = await page.goto('/veranstaltungen/anfahrt');
    expect(response?.status()).toBe(200);
    await expect(page.getByText('So kommen Sie zur Landesgartenschau.')).toBeVisible();
    await expect(page.locator('h1.ausstello-detail-title')).toHaveCount(0);
});

test('Detail-Seite ohne Termin ist ein 404', async ({page}) => {
    const response = await page.goto('/veranstaltungen/detail');
    expect(response?.status()).toBe(404);
});

test('Klassischer Inhalt mit Shortcodes: Kopf und ein Stylesheet', async ({page, baseURL}) => {
    const response = await page.goto('/klassisch');
    expect(response?.status()).toBe(200);
    await expect(page.locator('a.ausstello-list-teaser').first()).toBeVisible();
    await expect(page.locator('head link[rel="canonical"]')).toHaveAttribute('href', `${baseURL}/klassisch`);
    expect(await page.locator('link[rel="stylesheet"][href*="/output/"]').count()).toBe(1);
    await expect(page.locator('script[type="module"][src*="/output/"]')).toHaveCount(1);
});

test('Ausschluss-Vorauswahl: ausgeschlossene Nebenkategorie fehlt in der Filterleiste', async ({page}) => {
    const option = 'select[name="filter[secondary_category][]"] option';
    await page.goto('/veranstaltungen');
    await expect(page.locator(option, {hasText: 'Für Familien'})).toHaveCount(1);
    await page.goto('/themen/ohne-kinder');
    await expect(page.locator('a.ausstello-list-teaser').first()).toBeVisible();
    await expect(page.locator(option, {hasText: 'Für Familien'})).toHaveCount(0);
});

test('page und filter ohne Weiterleitung', async ({request}) => {
    for (const path of ['/veranstaltungen?page=2', '/veranstaltungen?page=10001', '/veranstaltungen?filter%5Bsecondary_category%5D%5B%5D=9&page=2', '/themen/kinder?page=2']) {
        expect((await firstHop(request, path)).status, path).toBe(200);
    }
});
