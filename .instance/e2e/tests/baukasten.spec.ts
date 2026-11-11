import {expect, test} from '@playwright/test';
import {detailUrl, escapeRegExp, seo} from './helpers';

// Seitenbaukasten ohne baukastenspezifischen Code (Spec Abschnitt 5, Plan Task 16): Die
// Seiten /baukasten und /baukasten-termin rendern die Shortcodes ausserhalb von
// post_content (Must-use-Plugin ausstello-baukasten.php) und stehen unter "Weitere
// ausstello-Seiten". Das ist die Pruefliste aus der README als Test.

/** /veranstaltungen/<termin> -> /baukasten-termin/<termin> */
const builderDetail = (url: string): string => url.replace(/\/veranstaltungen\//, '/baukasten-termin/');

test('Baukasten-Detail: Termintitel, Canonical, JSON-LD aus der Adresse', async ({page}) => {
    const url = await detailUrl(page);
    const response = await page.goto(builderDetail(url));
    expect(response?.status()).toBe(200);
    expect(response?.url(), 'keine Weiterleitung').toBe(builderDetail(url));

    const title = await page.locator('h1.ausstello-detail-title').innerText();
    await expect(page.locator('h1.ausstello-detail-title')).toHaveCount(1);
    await expect(page).toHaveTitle(new RegExp(escapeRegExp(title.trim().slice(0, 20))));
    // Ein Termin, eine Hauptadresse: der Canonical zeigt auf /veranstaltungen/<termin>
    await expect(page.locator('head link[rel="canonical"]')).toHaveAttribute('href', url);
    await expect(page.locator('head meta[name="robots"][content*="noindex"]')).toHaveCount(0);
    const events = (await page.locator('head script[type="application/ld+json"]').allInnerTexts())
        .map((t) => JSON.parse(t))
        .filter((ld) => ld['@type'] === 'Event');
    expect(events).toHaveLength(1);
    expect(events[0].url).toBe(url);
    await expect(page.locator('link[rel="stylesheet"][href*="/output/"]')).toHaveCount(1);
});

test('Baukasten-Detail: unbekannter Termin und Seite ohne Termin sind 404', async ({page}) => {
    for (const path of ['/baukasten-termin/gibt-es-garantiert-nicht', '/baukasten-termin', '/baukasten-termin/a_b']) {
        const response = await page.goto(path);
        expect(response?.status(), path).toBe(404);
    }
});

test('Baukasten-Liste: Termine und Stylesheet, ohne Schraegstrich', async ({page, request, baseURL}) => {
    const response = await page.goto('/baukasten');
    expect(response?.status()).toBe(200);
    await expect(page.locator('a.ausstello-list-teaser').first()).toBeVisible();
    await expect(page.locator('link[rel="stylesheet"][href*="/output/"]')).toHaveCount(1);
    await expect(page.getByText('Diesen Inhalt ersetzt der Seitenbaukasten.')).toHaveCount(0);

    const slash = await request.get('/baukasten/', {maxRedirects: 0});
    expect(slash.status()).toBe(301);
    expect(slash.headers()['location']).toBe(`${baseURL}/baukasten`);
});

test('Baukasten-Liste: gefiltert noindex,follow', async ({page, baseURL}) => {
    await page.goto('/baukasten?filter%5Bquery%5D=a');
    await expect(page.locator('head meta[name="robots"]')).toHaveAttribute('content', /noindex/);
    await expect(page.locator('head meta[name="robots"]')).not.toHaveAttribute('content', /nofollow/);
    if (seo === 'none') {
        await expect(page.locator('head link[rel="canonical"]')).toHaveAttribute('href', `${baseURL}/baukasten`);
    } else {
        await expect(page.locator('head link[rel="canonical"]')).toHaveCount(0);
    }
});

test('Baukasten-Liste: Seite 2 ohne Weiterleitung, Canonical mit page=2', async ({page, baseURL}) => {
    const response = await page.goto('/baukasten?page=2');
    expect(response?.status()).toBe(200);
    expect(response?.url(), 'keine Weiterleitung').toBe(`${baseURL}/baukasten?page=2`);
    await expect(page.locator('head link[rel="canonical"]')).toHaveAttribute('href', `${baseURL}/baukasten?page=2`);
    await expect(page).toHaveTitle(/Seite 2/);
    await expect(page.locator('a.ausstello-list-teaser').first()).toBeVisible();
});
