import {execFileSync} from 'node:child_process';
import path from 'node:path';
import {expect, test, type Page} from '@playwright/test';
import {login} from './helpers';

// Admin (Plan Task 15): Einstellungen mit Basic-Auth-Passwort, Cache leeren,
// Shortcode-Generator mit Verlauf, Rechte, Abgleich des Detail-Praefixes. Aendert
// nichts, was andere Specs brauchen; Praefix, Backend-Adresse und Verlauf werden
// zurueckgesetzt.

const PLUGIN_DIR = path.resolve(__dirname, '../../..');
const wp = (...args: string[]): string => execFileSync('ddev', ['wp', ...args], {cwd: PLUGIN_DIR, stdio: 'pipe'}).toString().trim();

test.describe.configure({mode: 'serial'});

// Eigene Benutzer: WordPress speichert Sitzungen je Benutzer per Lesen-Aendern-Schreiben;
// melden sich zwei parallel laufende Specs gleichzeitig als derselbe Benutzer an, kann
// eine Sitzung verloren gehen (editor.spec nutzt werkraum).
const ADMIN = {user: 'e2e-admin', password: 'Admin123!e2e'};
const EDITOR = {user: 'e2e-redaktion', password: 'Redaktion123!'};

const ensureUser = (user: string, password: string, role: string) => {
    try {
        wp('user', 'get', user, '--field=ID');
    } catch {
        wp('user', 'create', user, `${user}@example.test`, `--role=${role}`, `--user_pass=${password}`);
    }
};

test.beforeAll(() => {
    ensureUser(ADMIN.user, ADMIN.password, 'administrator');
    ensureUser(EDITOR.user, EDITOR.password, 'editor');
});

const loginAdmin = (page: Page) => login(page, ADMIN.user, ADMIN.password);

test('Einstellungen: eigener Menuepunkt, Verbindung, Werte fuer die Integration', async ({page, baseURL}) => {
    await loginAdmin(page);
    await page.locator('#toplevel_page_ausstello > a').click();
    await page.locator('#toplevel_page_ausstello a[href="admin.php?page=ausstello-einstellungen"]').click();
    await expect(page.locator('h1')).toHaveText('ausstello Einstellungen');
    await expect(page.getByText('erreichbar', {exact: true})).toBeVisible();
    // Backend-Ziel passt (ddev console backend:integration:target ...): kein Abgleich-Hinweis
    await expect(page.locator('.ausstello-notice.notice-error')).toHaveCount(0);
    await expect(page.locator('.ausstello-field-error')).toHaveCount(0);
    // Listen-URL aus ausstello (Ziel von „zurück“), keine eigene Listen-Seite mehr
    await expect(page.locator('li', {hasText: 'Listen-URL'}).locator('code')).toHaveText(`${baseURL}/veranstaltungen`);
    await expect(page.locator('#ausstello-list-page')).toHaveCount(0);
    // Praefix aus ausstello uebernommen (seed: Feld leer, Seite gewaehlt)
    await expect(page.locator('li', {has: page.locator('code', {hasText: /^\/veranstaltungen\/$/})})).toContainText('aus ausstello übernommen');
    await expect(page.locator('#ausstello-prefix')).toHaveValue('');
    await expect(page.locator('#ausstello-prefix')).toHaveAttribute('placeholder', 'automatisch: /veranstaltungen/');
    // nichts unter Einstellungen oder Werkzeuge
    await expect(page.locator('#menu-settings a[href*="ausstello"], #menu-tools a[href*="ausstello"]')).toHaveCount(0);
});

test('Einstellungen: Detail-Praefix von Hand, das nicht zu ausstello passt, ist rot', async ({page}) => {
    const option = 'ausstello_prefix_mapping';
    const before = wp('option', 'get', option, '--format=json');
    try {
        await loginAdmin(page);
        await page.goto('/wp-admin/admin.php?page=ausstello-einstellungen');
        await page.locator('#ausstello-prefix').fill('/termine/');
        await page.locator('#submit').click();
        await expect(page.locator('#ausstello-prefix')).toHaveValue('/termine/');

        const top = page.locator('.ausstello-notice.notice-error');
        await expect(top).toHaveCount(1);
        await expect(top).toContainText('ausstello erzeugt Termin-Adressen unter /veranstaltungen/');
        await expect(top).toContainText('1:1');
        await expect(page.locator('.ausstello-field-error')).toHaveText(await top.innerText());

        // Feld leeren: wieder automatisch, keine Meldung
        await page.locator('#ausstello-prefix').fill('');
        await page.locator('#submit').click();
        await expect(page.locator('.ausstello-notice.notice-error')).toHaveCount(0);
        await expect(page.locator('.ausstello-field-error')).toHaveCount(0);
    } finally {
        wp('option', 'update', option, before, '--format=json');
    }
});

test('Einstellungen: Passwort maskiert, leeres Feld behaelt es', async ({page}) => {
    const original = wp('option', 'get', 'ausstello_backend_url');
    const host = new URL(original).host;
    try {
        await loginAdmin(page);
        await page.goto('/wp-admin/admin.php?page=ausstello-einstellungen');
        await page.locator('#ausstello-backend-url').fill(`https://e2e@${host}`);
        await page.locator('#ausstello-backend-password').fill('Zq9e2e#Pw');
        await page.locator('#submit').click();
        await expect(page.locator('#setting-error-settings_updated')).toBeVisible();
        expect(wp('option', 'get', 'ausstello_backend_url')).toBe(`https://e2e:Zq9e2e%23Pw@${host}`);

        // Seite zeigt das Passwort nie; speichern ohne Eingabe behaelt es
        await expect(page.locator('#ausstello-backend-url')).toHaveValue(`https://e2e@${host}`);
        await expect(page.locator('#ausstello-backend-password')).toHaveValue('');
        expect(await page.content()).not.toContain('Zq9e2e');
        await page.locator('#submit').click();
        expect(wp('option', 'get', 'ausstello_backend_url')).toBe(`https://e2e:Zq9e2e%23Pw@${host}`);
        await expect(page.getByText('(mit Basic Auth)')).toBeVisible();
    } finally {
        wp('option', 'update', 'ausstello_backend_url', original);
    }
});

test('Cache leeren', async ({page}) => {
    await loginAdmin(page);
    await page.goto('/wp-admin/admin.php?page=ausstello-einstellungen');
    await page.getByRole('button', {name: 'Cache leeren'}).click();
    await expect(page.getByText('Der Cache ist geleert.')).toBeVisible();
});

test('Generator: erzeugen, kopieren, benennen, laden, loeschen', async ({page, context}) => {
    wp('option', 'delete', 'ausstello_shortcode_history');
    await context.grantPermissions(['clipboard-read', 'clipboard-write']);
    await loginAdmin(page);
    await page.locator('#toplevel_page_ausstello > a').click();
    await expect(page.locator('h1')).toHaveText('ausstello Shortcodes');

    const form = page.locator('form.ausstello-generator');
    await form.getByLabel('ausstello Liste').check();
    await form.getByLabel('Termine pro Seite').fill('20');
    await form.getByLabel('Filterleiste ausblenden').check();
    const secondary = form.locator('fieldset', {has: page.locator('legend', {hasText: 'Nebenkategorien'})});
    await secondary.locator('[aria-label="nur diese"] label', {hasText: 'Für Familien'}).locator('input').check();
    // Teaser-Felder sind bei "Liste" verborgen
    await expect(form.getByLabel('Anzahl')).toBeHidden();
    await form.getByRole('button', {name: 'Shortcode erzeugen'}).click();

    const expected = '[ausstello_liste per_page="20" filterbar="0" secondary_category="9"]';
    await expect(page.locator('#ausstello-result')).toHaveValue(expected);
    await page.locator('.ausstello-result').getByRole('button', {name: 'Kopieren'}).click();
    expect(await page.evaluate(() => navigator.clipboard.readText())).toBe(expected);

    const row = page.locator('.ausstello-history tbody tr').first();
    await row.locator('input[name="name"]').fill('E2E Familien');
    await row.getByRole('button', {name: 'Benennen'}).click();
    await expect(page.locator('.ausstello-history tbody tr').first().locator('input[name="name"]')).toHaveValue('E2E Familien');

    // Derselbe Shortcode noch einmal: kein zweiter Eintrag
    await page.locator('.ausstello-history tbody tr').first().getByRole('link', {name: 'Ins Formular'}).click();
    await expect(form.getByLabel('Termine pro Seite')).toHaveValue('20');
    await expect(form.getByLabel('Filterleiste ausblenden')).toBeChecked();
    await form.getByRole('button', {name: 'Shortcode erzeugen'}).click();
    await expect(page.locator('.ausstello-history tbody tr')).toHaveCount(1);
    await expect(page.locator('.ausstello-history tbody tr').first().locator('input[name="name"]')).toHaveValue('E2E Familien');

    await page.locator('.ausstello-history tbody tr').first().getByRole('button', {name: 'Löschen'}).click();
    await expect(page.getByText('Eintrag gelöscht.')).toBeVisible();
    await expect(page.locator('.ausstello-history')).toHaveCount(0);
});

// Wie /themen/kinder (Seed): Liste und Teaser mit Nebenkategorie 9, als Shortcodes
test('Erzeugter Shortcode zeigt dieselben Termine wie der Block', async ({page}) => {
    const id = wp('post', 'create', '--post_type=page', '--post_status=publish', '--post_title=E2E Shortcode', '--post_name=e2e-shortcode',
        '--post_content=[ausstello_liste secondary_category="9"] [ausstello_teaser per_page="3" secondary_category="9"]', '--porcelain');
    try {
        const teasers = async (url: string) => {
            await page.goto(url);
            return page.locator('a.ausstello-list-teaser').evaluateAll((as) => as.map((a) => (a as HTMLAnchorElement).href));
        };
        const block = await teasers('/themen/kinder');
        expect(block.length).toBeGreaterThan(0);
        expect(await teasers('/e2e-shortcode')).toEqual(block);
    } finally {
        wp('post', 'delete', id, '--force');
    }
});

test('Redaktion: Shortcodes ja, Einstellungen nein', async ({page}) => {
    await login(page, EDITOR.user, EDITOR.password);
    await expect(page.locator('#adminmenu a[href="admin.php?page=ausstello"]').first()).toBeVisible();
    await expect(page.locator('#adminmenu a[href="admin.php?page=ausstello-einstellungen"]')).toHaveCount(0);
    const response = await page.goto('/wp-admin/admin.php?page=ausstello-einstellungen');
    expect(response?.status()).toBe(403);
});
