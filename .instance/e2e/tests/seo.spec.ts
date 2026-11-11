import {expect, test, type Page} from '@playwright/test';
import {detailPageUrl, detailUrl, escapeRegExp, seo} from './helpers';

// Portiert aus integrations/typo3/.instance/e2e/tests/seo.spec.ts (e287f48). Hauptform der
// Detailadressen ist /veranstaltungen/<termin> (Praefix-Zuordnung); die Adresse unter der
// Detail-Seite /veranstaltungen/detail/<termin> zeigt denselben Termin mit demselben Canonical.

/** Jeder Kopf-Tag genau einmal; og:* je Eigenschaft einmal, nur og:image darf mehrfach stehen */
const expectNoDuplicateHeadTags = async (page: Page) => {
    const counts = await page.evaluate(() => {
        const head = document.head;
        const og: Record<string, number> = {};
        head.querySelectorAll('meta[property^="og:"]').forEach((m) => {
            const key = m.getAttribute('property') as string;
            og[key] = (og[key] ?? 0) + 1;
        });
        return {
            title: head.querySelectorAll('title').length,
            canonical: head.querySelectorAll('link[rel="canonical"]').length,
            description: head.querySelectorAll('meta[name="description"]').length,
            robots: head.querySelectorAll('meta[name="robots"]').length,
            og,
        };
    });
    expect(counts.title, 'title').toBe(1);
    expect(counts.canonical, 'canonical').toBeLessThanOrEqual(1);
    expect(counts.description, 'description').toBeLessThanOrEqual(1);
    expect(counts.robots, 'robots').toBeLessThanOrEqual(1);
    for (const [key, count] of Object.entries(counts.og)) {
        if (!key.startsWith('og:image')) {
            expect(count, key).toBe(1);
        }
    }
};

test('Detail: Titel, Canonical, OpenGraph, JSON-LD und robots im echten Kopf', async ({page}) => {
    const url = await detailUrl(page);
    expect(url).toMatch(/\/veranstaltungen\/[A-Za-z0-9-]+$/);
    const response = await page.goto(url);
    expect(response?.status()).toBe(200);
    expect(response?.url(), 'keine Weiterleitung').toBe(url);

    const title = await page.locator('h1.ausstello-detail-title').innerText();
    await expect(page).toHaveTitle(new RegExp(escapeRegExp(title.trim().slice(0, 20))));
    await expect(page.locator('head link[rel="canonical"]')).toHaveAttribute('href', url);
    await expect(page.locator('head meta[property="og:title"]')).toHaveAttribute('content', /.+/);
    await expect(page.locator('head meta[name="robots"][content*="noindex"]')).toHaveCount(0);
    // Neben unserem Event-Block steht bei Yoast/Rank Math deren Graph
    const blocks = (await page.locator('head script[type="application/ld+json"]').allInnerTexts()).map((t) => JSON.parse(t));
    const events = blocks.filter((ld) => ld['@type'] === 'Event');
    expect(events).toHaveLength(1);
    expect(events[0].url).toBe(url);
    await expectNoDuplicateHeadTags(page);
});

test('Detail: Schema-Graph des SEO-Plugins zeigt auf den Termin, nicht auf die Detail-Seite', async ({page, baseURL}) => {
    const url = await detailUrl(page);
    await page.goto(url);
    for (const text of await page.locator('script[type="application/ld+json"]').allInnerTexts()) {
        expect(text.replaceAll('\\/', '/')).not.toContain(`${baseURL}/veranstaltungen/detail`);
    }
});

test('Detail unter der Detail-Seite: derselbe Termin, Canonical auf die Hauptform', async ({page}) => {
    const url = await detailUrl(page);
    const response = await page.goto(detailPageUrl(url));
    expect(response?.status()).toBe(200);
    expect(response?.url(), 'keine Weiterleitung').toBe(detailPageUrl(url));
    await expect(page.locator('h1.ausstello-detail-title')).toHaveCount(1);
    await expect(page.locator('head link[rel="canonical"]')).toHaveAttribute('href', url);
});

test('Detail: unbekannter Slug ist ein echter 404', async ({page}) => {
    for (const path of ['/veranstaltungen/gibt-es-garantiert-nicht', '/veranstaltungen/detail/gibt-es-garantiert-nicht']) {
        const response = await page.goto(path);
        expect(response?.status(), path).toBe(404);
    }
});

test('Segment unter einer Seite ohne Detail-Plugin ist ein 404', async ({page}) => {
    for (const path of ['/impressum/foo', '/foo', '/themen/kinder/foo']) {
        const response = await page.goto(path);
        expect(response?.status(), path).toBe(404);
    }
});

test('Ungueltige Segmente sind ein 404 ohne Backend-Abruf', async ({page}) => {
    const url = await detailUrl(page);
    // %0A: die Rewrite-Regel passt auch vor einem Zeilenumbruch (Spike, Abschnitt 4)
    for (const path of [`${url}%0A`, '/veranstaltungen/a_b', '/veranstaltungen/detail/%3Cscript%3E', `/veranstaltungen/${'a'.repeat(201)}`]) {
        const response = await page.goto(path);
        expect(response?.status(), path).toBe(404);
    }
});

test('Detail bleibt 200 trotz 404-Pruefung', async ({page}) => {
    const url = await detailUrl(page);
    const response = await page.goto(url);
    expect(response?.status()).toBe(200);
    await expect(page.locator('h1.ausstello-detail-title')).toBeVisible();
});

test('Zwei Detail-Bloecke auf einer Seite: Termin nur einmal', async ({page}) => {
    await page.goto(await detailUrl(page));
    await expect(page.locator('h1.ausstello-detail-title')).toHaveCount(1);
});

test('Liste: gefiltert noindex, Canonical auf die ungefilterte Liste', async ({page}) => {
    await page.goto('/veranstaltungen?filter%5Bquery%5D=a');
    await expect(page.locator('head meta[name="robots"]')).toHaveAttribute('content', /noindex/);
    if (seo === 'none') {
        await expect(page.locator('head link[rel="canonical"]')).toHaveAttribute('href', /\/veranstaltungen$/);
    } else {
        // Yoast und Rank Math geben auf noindex-Seiten bewusst keinen Canonical aus (Spec, Abschnitt 6)
        await expect(page.locator('head link[rel="canonical"]')).toHaveCount(0);
    }
    await expectNoDuplicateHeadTags(page);
});

test('Liste: Seite 2 ist ihr eigener Canonical mit prev', async ({page}) => {
    await page.goto('/veranstaltungen');
    test.skip(await page.locator('.ausstello-pagination-next a').count() === 0, 'Testdaten haben nur eine Seite');
    const response = await page.goto('/veranstaltungen?page=2');
    expect(response?.status()).toBe(200);
    expect(response?.url(), 'keine Weiterleitung').toMatch(/\/veranstaltungen\?page=2$/);
    await expect(page.locator('head link[rel="canonical"]')).toHaveAttribute('href', /\/veranstaltungen\?page=2$/);
    await expect(page.locator('head link[rel="prev"]')).toHaveCount(1);
    await expectNoDuplicateHeadTags(page);
});

test('Besucher bekommen kein X-Robots-Tag', async ({page}) => {
    for (const path of ['/veranstaltungen', '/veranstaltungen?filter%5Bquery%5D=a', await detailUrl(page)]) {
        const response = await page.goto(path);
        expect(response?.headers()['x-robots-tag'], path).toBeUndefined();
    }
});

test('Sitemap enthaelt Kundenadressen', async ({page, baseURL}) => {
    test.fixme(true, 'Sitemap folgt mit Plan Task 14');
    // Abruf per fetch im Browser: der Browser vertraut dem DDEV-Zertifikat, und page.goto
    // wuerde bei Yoast/Rank Math das XSLT-gerenderte HTML statt des XML liefern.
    await page.goto('/');
    const get = (url: string) => page.evaluate(async (u) => {
        const r = await fetch(u);
        return {status: r.status, body: await r.text()};
    }, url);
    const index = await get(seo === 'none' ? '/wp-sitemap.xml' : '/sitemap_index.xml');
    const link = index.body.match(/<loc>([^<]*ausstello[^<]*\.xml)<\/loc>/);
    expect(link, 'Sitemap-Index enthaelt keine ausstello-Sitemap').not.toBeNull();
    const sitemap = await get((link as RegExpMatchArray)[1].replace(/&amp;/g, '&'));
    expect(sitemap.status).toBe(200);
    expect(sitemap.body).toContain(`<loc>${baseURL}/veranstaltungen/`);
});

test('Teaser und Liste auf einer Seite: Stylesheet nur einmal', async ({page}) => {
    await page.goto('/themen/kinder');
    await expect(page.locator('.ausstello-list-teaser').first()).toBeVisible();
    const sheets = await page.locator('link[rel="stylesheet"][href*="/output/"]').count();
    expect(sheets).toBe(1);
});
