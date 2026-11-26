import {execFileSync} from 'node:child_process';
import path from 'node:path';
import {expect, test, type Frame, type Page} from '@playwright/test';
import {login} from './helpers';

// Vorschau im Block-Editor (Plan Task 12, Step 6a). Das Ausgabe-Skript des Backends
// laeuft auch in der Vorschau: die Filterleiste sieht aus wie auf der Seite
// (Aufklappfelder, geschlossen), laesst sich aber nicht bedienen (inert).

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

const enhancedLists = (frame: Frame) => frame.locator('.wp-block-ausstello-liste .ausstello.ausstello-enhanced');

/** Sichtbare native Mehrfachauswahlen und offene Aufklappfelder der Filterleiste */
const openFilterLists = (frame: Frame) => frame.evaluate(() => {
    const visible = (el: Element) => {
        const style = getComputedStyle(el);
        const rect = el.getBoundingClientRect();
        return style.display !== 'none' && style.visibility !== 'hidden' && rect.width > 1 && rect.height > 1;
    };
    return {
        nativeLists: [...document.querySelectorAll('.ausstello form select[multiple]:not(.tomselected)')].filter(visible).length,
        dropdowns: [...document.querySelectorAll('.ausstello .ts-dropdown')].filter(visible).length,
    };
});

test('Editor: Vorschau im ausstello-Design ohne Ueberdeckung, Filterleiste wie auf der Seite', async ({page}) => {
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

    // Ausgabe-Skript lief: Aufklappfelder geschlossen, keine nativen Listen, Modul nur einmal
    await expect(enhancedLists(frame).first()).toBeVisible();
    await expect(frame.locator('.wp-block-ausstello-liste .ts-wrapper').first()).toBeVisible();
    expect(await openFilterLists(frame)).toEqual({nativeLists: 0, dropdowns: 0});
    const modules = await frame.evaluate(() => [...document.querySelectorAll<HTMLScriptElement>('script[data-ausstello-preview]')].map((script) => script.src));
    expect(modules).toHaveLength(1);
    expect(modules[0]).toContain('/output/');

    // Bedienen geht nicht: Klick auf ein Aufklappfeld oeffnet nichts, waehlt nur den Block
    await frame.locator('.wp-block-ausstello-liste .ts-control').first().click({force: true});
    await expect(frame.locator('.wp-block-ausstello-liste.is-selected')).toHaveCount(1);
    expect(await openFilterLists(frame)).toEqual({nativeLists: 0, dropdowns: 0});

    // Klick auf einen Termin waehlt nur den Block, der Editor bleibt
    const url = page.url();
    await frame.locator('.wp-block-ausstello-liste a.ausstello-list-teaser').first().click({force: true});
    await expect(frame.locator('.wp-block-ausstello-liste.is-selected')).toHaveCount(1);
    expect(page.url()).toBe(url);

    // Neu gezeichnete Vorschau (Einstellung geaendert) bekommt wieder die Aufklappfelder
    const before = await frame.locator('.wp-block-ausstello-liste a.ausstello-list-teaser').count();
    await page.evaluate(() => {
        const {select, dispatch} = (window as any).wp.data;
        const block = select('core/block-editor').getBlocks().find((b: any) => b.name === 'ausstello/liste');
        dispatch('core/block-editor').updateBlockAttributes(block.clientId, {perPage: block.attributes.perPage === 10 ? 11 : 10});
    });
    await expect.poll(() => frame.locator('.wp-block-ausstello-liste a.ausstello-list-teaser').count()).not.toBe(before);
    await expect(enhancedLists(frame).first()).toBeVisible();
    expect(await openFilterLists(frame)).toEqual({nativeLists: 0, dropdowns: 0});
    expect(await frame.locator('script[data-ausstello-preview]').count()).toBe(1);
});

test('Editor: ohne ausstello-Design bleibt die schlichte Vorschau', async ({page}) => {
    wp('option', 'update', 'ausstello_editor_styles', '0');
    try {
        const frame = await openEditor(page, '/themen/kinder');
        expect(await backendStylesheets(frame)).toEqual([]);
        expect(await frame.locator('script[data-ausstello-preview]').count(), 'kein Backend-Skript').toBe(0);
        await expect(enhancedLists(frame)).toHaveCount(0);
        await expect(frame.locator('.wp-block-ausstello-liste a.ausstello-list-teaser').first()).toBeVisible();
        await expect(frame.locator('.wp-block-ausstello-teaser .ausstello').first()).toBeVisible();
    } finally {
        wp('option', 'delete', 'ausstello_editor_styles');
    }
});

// Themes und Plugins haengen eigene Panels an jeden Block, vor oder nach dem Block.
// Die ausstello-Einstellungen stehen trotzdem oben und beisammen, auch die Vorauswahl,
// die erst nach dem Laden der Optionen erscheint.
test('Editor: ausstello-Einstellungen oben in der Seitenleiste, fremde Panels darunter', async ({page}) => {
    await openEditor(page, '/themen/kinder');

    await page.evaluate(() => {
        const {element, blockEditor, components, compose, hooks} = (window as any).wp;
        const el = element.createElement;
        const panel = (title: string) => el(blockEditor.InspectorControls, null, el(components.PanelBody, {title, initialOpen: false}, 'x'));
        hooks.addFilter('editor.BlockEdit', 'e2e/davor', compose.createHigherOrderComponent((BlockEdit: any) => (props: any) =>
            el(element.Fragment, null, panel('Fremd davor'), el(BlockEdit, props)), 'e2eDavor'));
        hooks.addFilter('editor.BlockEdit', 'e2e/danach', compose.createHigherOrderComponent((BlockEdit: any) => (props: any) =>
            el(element.Fragment, null, el(BlockEdit, props), panel('Fremd danach')), 'e2eDanach'));
    });

    const select = (name: string) => page.evaluate((blockName) => {
        const {select, dispatch} = (window as any).wp.data;
        const block = select('core/block-editor').getBlocks().find((b: any) => b.name === blockName);
        dispatch('core/block-editor').selectBlock(block.clientId);
        dispatch('core/edit-post').openGeneralSidebar('edit-post/block');
    }, name);
    const titles = page.locator('.block-editor-block-inspector .components-panel__body-title');
    const presets = ['Vorauswahl: Orte', 'Vorauswahl: Tags', 'Vorauswahl: Hauptkategorien', 'Vorauswahl: Nebenkategorien'];

    // zweimal: die Panels werden bei jeder Auswahl neu eingehaengt
    for (const name of ['ausstello/liste', 'ausstello/teaser', 'ausstello/liste']) {
        await select(name);
        await expect(titles.getByText('Vorauswahl: Nebenkategorien')).toBeVisible();
        const all = (await titles.allInnerTexts()).map((title) => title.replace(/\s*\(\d+\)$/, '').trim());
        expect(all.slice(0, 7), name).toEqual(['Darstellung', ...presets, 'Fremd davor', 'Fremd danach']);
    }

    // Einstellen geht weiter ueber die Seitenleiste
    const hidden = () => page.evaluate(() => (window as any).wp.data.select('core/block-editor').getSelectedBlock().attributes.hideFilterbar);
    const before = await hidden();
    await page.locator('.block-editor-block-inspector').getByLabel('Filterleiste ausblenden').click();
    expect(await hidden()).toBe(!before);
});
