import type {Page} from '@playwright/test';

/** SEO-Plugin der Instanz (ddev seo none|yoast|rankmath), fuer Erwartungen je Variante */
export const seo = (process.env.AUSSTELLO_SEO ?? 'none') as 'none' | 'yoast' | 'rankmath';

/** Erster Termin der Liste in der Hauptform /veranstaltungen/<termin> */
export const detailUrl = async (page: Page): Promise<string> => {
    await page.goto('/veranstaltungen');
    return (await page.locator('a.ausstello-list-teaser').first().getAttribute('href')) as string;
};

/** Derselbe Termin unter der Adresse der Detail-Seite: /veranstaltungen/detail/<termin> */
export const detailPageUrl = (url: string): string => url.replace(/\/veranstaltungen\/(?!detail\/)/, '/veranstaltungen/detail/');

export const escapeRegExp = (value: string): string => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
