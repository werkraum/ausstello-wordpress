# Spike: WordPress-Mechanik für Assets, Routing und SEO-Plugins

**Datum:** 2026-11-11 · **Plan:** Task 3 · **Spec:** `docs/superpowers/specs/2026-11-11-wordpress-plugin-design.md`

Von Hand in der Testinstanz belegt, mit einem Must-use-Plugin (danach gelöscht) und `curl`.
Geprüft mit WordPress **6.5** (Minimum) und **7.1.4** (aktuell), Block-Theme (Twenty Twenty-Four/-Five)
und klassischem Theme (Twenty Twenty-One), Yoast SEO **28.8**, Rank Math **1.0.282**.
Backend-Assets: `npm run build:output` im Backend, sonst sind `assets.css`/`assets.js` leer.

## 1. Script Modules mit externer URL

`wp_enqueue_script_module($id, 'https://…/ausstello-….js', [], null)`:

| | 6.5 Block | 6.5 klassisch | 7.1 Block | 7.1 klassisch |
|---|---|---|---|---|
| `type="module"`, kein `?ver=` | ja | ja | ja | ja |
| früh eingereiht (`wp_enqueue_scripts`) | `<head>` | Footer | `<head>` | Footer |
| spät eingereiht (in `the_content`) | `<head>` | Footer | `<head>` | Footer |

- Version `null` → `src` unverändert, kein `?ver=`.
- Klassische Themes geben Module immer im Footer aus, auch früh eingereiht. Harmlos: Module laufen ohnehin verzögert.
- Block-Themes rendern den Inhalt **vor** `wp_head`; was beim Rendern eingereiht wird, landet trotzdem im `<head>`.
- Ein Modul je Kennung, auch bei mehrfachem Einreihen.

## 2. Späte Styles

`wp_enqueue_style` + `wp_add_inline_style` während `the_content`:

| | 6.5 Block | 6.5 klassisch | 7.1 Block | 7.1 klassisch |
|---|---|---|---|---|
| früh: `<link>` + Inline-Style | `<head>` | `<head>` | `<head>` | `<head>` |
| spät: `<link>` + Inline-Style | `<head>` | **Footer** | `<head>` | `<head>` |

- Klassisch bis 6.8: `print_late_styles()` im Footer, Inline-Style direkt dahinter (wie Spec, kurzes Aufblitzen möglich).
- Klassisch ab 6.9: WordPress puffert die Seite und hebt spät gedruckte Styles in den `<head>` (`wp_hoist_late_printed_styles`, `wp-includes/script-loader.php`). Kein Aufblitzen.
- Block-Themes: immer `<head>` (Inhalt wird vor `wp_head` gerendert).

## 3. Schrägstrich, `page`, `filter`

Seite `/test`, Struktur `/%postname%/`, ohne Eingriff (6.5 und 7.1 gleich):

| Aufruf | Ergebnis |
|---|---|
| `/test` | 301 → `/test/` |
| `/test?page=2`, `/test/?page=2`, `/test?page=5`, `/test/2` | 301 → `/test/` (**`page` geht verloren**) |
| `/test?filter[tags][]=1` | 301 → `/test/?filter[tags][]=1` (Query bleibt) |
| `/test/?filter[tags][]=1` | 200 |

Mit Eingriffen:

| `redirect_canonical` aus | `page` aus Query-Vars (`request`) | `/test` | `/test?page=2` | `/test?page=5` |
|---|---|---|---|---|
| ja | nein | 200 | **404** | **404** |
| nein | ja | 301 → `/test/` | 301 → `/test/?page=2` | 301 |
| ja | ja | 200 | 200 | 200 |

Beides zusammen ist nötig (wie Spec Abschnitt 4). `page=10001` und `filter[tags][]=1&page=3` ebenfalls 200.
`filter` ist keine WordPress-Query-Var und löst nichts aus.

## 4. Rewrite-Regel für Detailadressen

`add_rewrite_rule('^test/([A-Za-z0-9-]{1,200})$', 'index.php?page_id=5&ausstello_termin=$matches[1]', 'top')` plus Query-Var `ausstello_termin`:

| Aufruf | Ergebnis |
|---|---|
| `/test/abc`, `/test/abc/` | 200, Seite 5, `ausstello_termin=abc` (WordPress entfernt den Schrägstrich vor dem Abgleich) |
| `/test/abc` mit `redirect_canonical` an | 301 → `/test/abc/` |
| `/test/a_b`, `/test/..%2Fx`, `/test/%3Cscript%3E`, 201 Zeichen | 404 (Regel greift nicht) |
| **`/test/abc%0A`** | **200, `ausstello_termin=abc`** |
| **`/test/anfahrt` (echte Unterseite)** | **Regel gewinnt**: Seite 5 mit `ausstello_termin=anfahrt` |

- Die Regel greift vor der Seiten-Regel (`top`).
- **Echte Seite verliert** ohne Gegenmaßnahme → `RealPageWins` (Plan Task 9) ist nötig.
- **`$` in den Rewrite-Regeln passt auch vor einem abschließenden Zeilenumbruch** (PCRE ohne `D`), und die Query-Var enthält ihn nicht mehr. `Segment::isValid()` auf die Query-Var allein reicht deshalb nicht: Das Segment muss zusätzlich aus dem rohen Pfad (`REQUEST_URI`, dekodiert) geprüft werden – sonst ist `/…/abc%0A` eine zweite Adresse für denselben Termin statt 404 (Review Focus „Segment“).

## 5. SEO-Plugins

Geprüft durch Setzen von Markierungswerten über die Filter und Zählen der Tags im `<head>`.

### Filter (tatsächliche Namen)

| Ausgabe | Kern | Yoast SEO 28.8 | Rank Math 1.0.282 |
|---|---|---|---|
| Titel | `document_title_parts` (`['title']`, Seitenname bleibt) | `wpseo_title` (ganzer Titel) | `rank_math/frontend/title` (ganzer Titel) |
| Description | – (Kern gibt keine aus, selbst in `wp_head`) | `wpseo_metadesc` | `rank_math/frontend/description` |
| Canonical | `get_canonical_url` | `wpseo_canonical` | `rank_math/frontend/canonical` |
| Robots | `wp_robots` (Array `['noindex' => true]`) | `wpseo_robots` (String) | `rank_math/frontend/robots` (Array `['index' => 'noindex', 'follow' => 'follow']`) |
| `og:title` / `og:description` / `og:url` | – | `wpseo_opengraph_title` / `wpseo_opengraph_desc` / `wpseo_opengraph_url` | `rank_math/opengraph/facebook/og_title` / `…/og_description` / `…/og_url` |
| `og:image` (mehrere) | – | Filter `wpseo_add_opengraph_images` (`$container->add_image_by_url()`), ergibt mehrere Tags | `rank_math/opengraph/facebook/og_image` (ein Wert); weitere selbst ausgeben |
| `twitter:*` | – | `wpseo_twitter_title`, `wpseo_twitter_description`, `wpseo_twitter_image` | `rank_math/opengraph/twitter/twitter_title` usw. (`:` → `_`) |
| JSON-LD | – | eigener Graph (`yoast-schema-graph`); unser Block daneben in `wp_head` | eigener Graph (`rank-math-schema`); unser Block daneben |

Rank Math: allgemein `rank_math/opengraph/{facebook|twitter}/{eigenschaft mit _ statt :}`.

### Wert ganz entfernen

- Yoast: `false` zurückgeben (Titel fällt dann auf den WordPress-Titel zurück). **Ausnahme `wpseo_robots`: `false` ergibt `noindex, nofollow`** – dort nie `false` zurückgeben.
- Rank Math: `''` zurückgeben.
- Kern: `get_canonical_url` → `false` entfernt den Canonical.

### Canonical bei `noindex`

**Yoast und Rank Math geben keinen Canonical aus, sobald Robots `noindex` enthält** – auch wenn der Filter einen liefert:
- Yoast `src/presenters/canonical-presenter.php:39`
- Rank Math `includes/frontend/class-head.php:235` (mit Verweis auf Googles Aussage, `noindex` und `rel=canonical` nicht zu kombinieren)

Ohne `noindex` setzt der Filter den Canonical bei beiden (je einmal geprüft). Der Kern gibt beides aus.

### Rank Math: erst nach Einrichtung aktiv

- Ohne abgeschlossenen oder übersprungenen Einrichtungsassistenten gibt Rank Math im Frontend **nichts** aus (`Helper::is_invalid_registration()` → `init_frontend` bricht ab); die Seite sieht aus wie ohne SEO-Plugin. `class_exists('RankMath')` ist trotzdem `true`.
- Testinstanz: `wp plugin activate` führt die Rank-Math-Installation nicht aus (Optionen fehlen). Nötig: `wp eval '(new \RankMath\Installer())->activation(false);'` und Option `rank_math_registration_skip=1` (wie „Überspringen“ im Assistenten).

### Sitemaps

| | Eigene Sitemap | Seite ausschließen |
|---|---|---|
| Kern | `wp_register_sitemap_provider('ausstello', new class extends WP_Sitemaps_Provider)` → `/wp-sitemap-ausstello-1.xml` im Index | `wp_sitemaps_posts_query_args` → `post__not_in` |
| Yoast | `$wpseo_sitemaps->register_sitemap('ausstello', cb)` auf `init` + `set_sitemap($xml)` im Callback; Index-Eintrag über `wpseo_sitemap_index` → `/ausstello-sitemap.xml` | `wpseo_exclude_from_sitemap_by_post_ids` |
| Rank Math | Filter `rank_math/sitemap/providers`, Objekt mit `RankMath\Sitemap\Providers\Provider` (`handles_type`, `get_index_links`, `get_sitemap_links`) → `/ausstello-sitemap.xml` im Index | `rank_math/sitemap/entry` → `false` für die Seite |

Alle drei geprüft: Termin-Eintrag erscheint, ausgeschlossene Seite fehlt. Mit Yoast/Rank Math leitet `/wp-sitemap.xml` per 301 auf deren Index. Beide cachen Sitemaps (Yoast `WPSEO_Sitemaps_Cache::clear()`, Rank Math `\RankMath\Sitemap\Cache::invalidate_storage()`).

## Nebenbefund: Verbindungs-Zeitlimit (Plan Task 5)

`add_action('http_api_curl', fn ($h, $args, $url) => … curl_setopt($h, CURLOPT_CONNECTTIMEOUT_MS, …), 10, 3)` wirkt (unerreichbare Adresse: 1,0 s statt 4 s) und lässt sich über `$url` auf unsere Abrufe begrenzen.

## Abweichungen von der Spec

1. **Canonical bei `noindex` mit Yoast/Rank Math** (Spec Abschnitt 6, gefilterte Liste „Canonical der ungefilterten Liste, `noindex,follow`“): beide Plugins unterdrücken den Canonical. **Entschieden (Kaith, 11.11.):** dem SEO-Plugin folgen. Ohne SEO-Plugin `noindex` und Canonical wie TYPO3; mit Yoast/Rank Math nur `noindex`, das Plugin gibt keinen eigenen Canonical aus. Spec (Entscheidungen, Abschnitt 6 und 11) ist nachgezogen; E2E prüft je Variante.
2. **Segment-Prüfung** (Spec Abschnitt 5, Punkt 2.1): Die Rewrite-Regel liefert bei `abc%0A` die Query-Var `abc`. Prüfung zusätzlich am rohen Pfad nötig (Umsetzung, keine Spec-Änderung).
3. **Assets** (Spec Abschnitt 5, Punkt 6, und Tabelle Seitenbaukästen): Rückfall-Assets landen in Block-Themes und ab WordPress 6.9 auch in klassischen Themes im `<head>`, nur klassisch bis 6.8 im Footer. Module in klassischen Themes immer im Footer. Besser als angenommen, keine Änderung nötig.
4. **Rank Math ohne Einrichtung** gibt nichts aus: Die Adapter-Wahl (Plan Task 10/13: `class_exists('RankMath')`) muss prüfen, ob das Rank-Math-Frontend tatsächlich läuft, sonst setzt das Plugin Filter, die nie aufgerufen werden, und die Seite bekommt gar keinen Termin-Kopf.

## Nachtrag aus Task 13 (Yoast 28.8, Rank Math 1.0.282)

- **Yoast:** Die Einzelfilter (`wpseo_title`, `wpseo_canonical` …) ändern nur die Meta-Tags; Yoasts Schema-Graph liest Titel, Canonical und Permalink (`@id`) direkt aus der Presentation und zeigte weiter auf die Detail-Seite ohne Termin (404). Deshalb setzt das Plugin die Werte in der Presentation (`wpseo_frontend_presentation`). Yoasts `wp_robots`-Anbindung holt die Presentation ohne diesen Filter; `wpseo_robots_array` (mit der Presentation als zweitem Argument) fängt diesen Weg ab. Der Titel steht dort noch als Vorlage (`%%title%% %%sep%% %%sitename%%`).
- **Rank Math** legt Titel und Canonical schon auf der Action `wp` (Priorität 25, `Replace_Variables\Manager::setup`) fest und behält sie. Vorababruf und Schrägstrich-Regel laufen deshalb auf `wp` 20 bzw. 19 statt auf `template_redirect`. Rank Maths Graph (WebPage, Article) folgt dann den Filtern.
- Rank Math gibt jeden Social-Tag über `rank_math/opengraph/{facebook|twitter}/{eigenschaft}` aus; daran lässt sich ablesen, welche Schlüssel es ausgegeben hat. Bilder: `rank_math/opengraph/facebook/add_images` und `rank_math/opengraph/pre_set_{featured|content|default}_image` (truthy = Seitenbild überspringen).
- Rank Math gibt auf Seiten Lesezeit-Labels (`twitter:label1`/`data1`) und ein `Article`-Rich-Snippet aus; beides bleibt (Einstellung im SEO-Plugin).

