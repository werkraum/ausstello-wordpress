import {execFileSync} from 'node:child_process';
import path from 'node:path';
import {expect, test, type Frame, type Page} from '@playwright/test';
import {login} from './helpers';

// Vorschau im Block-Editor (Plan Task 12, Step 6a). Im Editor laeuft das Backend-JS
// nicht: die Vorschau zeigt die Filterleiste so, wie das Backend sie ohne JS ausliefert
// (Progressive Enhancement, MAINAUSSTELLO-162): kein Overlay, native Filterfelder.

const PLUGIN_DIR = path.resolve(__dirname, '../../..');

const wp = (...args: string[]) => execFileSync('ddev', ['wp', ...args], {cwd: PLUGIN_DIR, stdio: 'pipe'});

test.describe.configure({mode: 'serial'});

const openEditor = async (page: Page, pagePath: string): Promise<Frame> => {
    await login(page);

    await page.goto(pagePath);
    const edit = await page.locator('#wp-admin-bar-edit a').getAttribute('href');
    expect(edit, 'Link "Seite bearbeiten" in der Werkzeugleiste').toMatch(/post\.php\?post=\d+&action=edit/);
    await page.goto(edit as string);

    // Willkommens-Hinweis des Editors aus, er wuerde die Arbeitsflaeche ueberdecken
    await page.waitForFunction(() => (window as any).wp?.data?.dispatch('core/preferences'));
    await page.evaluate(() => (window as any).wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false));

    await page.locator('iframe[name="editor-canvas"]').waitFor();
    const frame = page.frame({name: 'editor-canvas'}) as Frame;
    await frame.locator('.wp-block-ausstello-liste a.ausstello-list-teaser').first().waitFor();
    await frame.locator('.wp-block-ausstello-teaser .ausstello').first().waitFor();

    return frame;
};

const backendStylesheets = (frame: Frame) => frame.evaluate(() => [...document.querySelectorAll<HTMLLinkElement>('link[rel="stylesheet"]')]
    .filter((link) => link.href.includes('/output/'))
    .map((link) => ({href: link.href, loaded: link.sheet !== null})));

test('Editor: Vorschau im ausstello-Design ohne Ueberdeckung, Filterleiste wie ohne JS', async ({page}) => {
    // Vorgabe (an), auch wenn ein abgebrochener Lauf den Schalter aus gelassen hat
    try {
        wp('option', 'delete', 'ausstello_editor_styles');
    } catch {
        // war nicht gesetzt
    }
    const frame = await openEditor(page, '/themen/kinder');

    const sheets = await backendStylesheets(frame);
    expect(sheets, 'Backend-Stylesheet im Editor').toHaveLength(1);
    expect(sheets[0].loaded).toBe(true);

    // Nichts aus der Ausgabe liegt fest ueber der Arbeitsflaeche (Filter-Modal fuer Mobilgeraete)
    const fixed = await frame.evaluate(() => [...document.querySelectorAll('.ausstello, .ausstello *')]
        .filter((el) => {
            const style = getComputedStyle(el);
            const rect = el.getBoundingClientRect();
            return style.position === 'fixed' && style.display !== 'none' && style.visibility !== 'hidden' && rect.width * rect.height > 0;
        })
        .map((el) => el.className));
    expect(fixed).toEqual([]);

    // Filterleiste im Zustand ohne JS: native Listen mit Eintraegen, keine abgeschnittenen Felder
    const selects = await frame.evaluate(() => [...document.querySelectorAll<HTMLSelectElement>('.ausstello form select[multiple]')]
        .filter((select) => getComputedStyle(select).display !== 'none')
        .map((select) => ({enhanced: select.closest('.ausstello')?.classList.contains('ausstello-enhanced') ?? false, height: select.getBoundingClientRect().height})));
    expect(selects.length, 'Filterfelder in der Vorschau').toBeGreaterThan(0);
    expect(selects.filter((select) => select.enhanced)).toEqual([]);
    expect(selects.filter((select) => select.height <= 44), 'Listen hoeher als das geschlossene Feld').toEqual([]);

    // Klick auf einen Termin waehlt nur den Block, der Editor bleibt
    const url = page.url();
    await frame.locator('.wp-block-ausstello-liste a.ausstello-list-teaser').first().click({force: true});
    await expect(frame.locator('.wp-block-ausstello-liste.is-selected')).toHaveCount(1);
    expect(page.url()).toBe(url);
});

test('Editor: ohne ausstello-Design bleibt die schlichte Vorschau', async ({page}) => {
    wp('option', 'update', 'ausstello_editor_styles', '0');
    try {
        const frame = await openEditor(page, '/themen/kinder');
        expect(await backendStylesheets(frame)).toEqual([]);
        await expect(frame.locator('.wp-block-ausstello-liste a.ausstello-list-teaser').first()).toBeVisible();
        await expect(frame.locator('.wp-block-ausstello-teaser .ausstello').first()).toBeVisible();
    } finally {
        wp('option', 'delete', 'ausstello_editor_styles');
    }
});
