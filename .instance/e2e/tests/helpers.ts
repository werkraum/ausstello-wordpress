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

/**
 * Anmelden im WordPress-Admin. Die Anmeldeseite setzt per verzoegertem Skript den
 * Fokus auf das Benutzerfeld; unter Last kann das mit dem Ausfuellen kollidieren -
 * deshalb Werte pruefen und bei Bedarf neu ausfuellen.
 */
export const login = async (page: Page, user = 'werkraum', password = 'Werkraum123!') => {
    await page.goto('/wp-login.php');
    await page.waitForLoadState('load');
    for (let attempt = 0; attempt < 3; attempt++) {
        await page.locator('#user_login').fill(user);
        await page.locator('#user_pass').fill(password);
        if (await page.locator('#user_login').inputValue() === user && await page.locator('#user_pass').inputValue() === password) {
            break;
        }
    }
    await Promise.all([page.waitForURL(/\/wp-admin\//), page.locator('#wp-submit').click()]);
};
