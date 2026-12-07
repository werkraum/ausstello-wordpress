# WordPress-Plugin „ausstello“ — Implementation Plan

> **For agentic workers:** Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ein WordPress-Plugin, das Liste, Teaser und Detail aus dem ausstello-Backend (Envelope v2) einbindet – mit vollständigen SEO-Daten im echten `<head>`, echten 404/503, Sitemap, drei Blöcken, Shortcodes mit Generator und Updates über GitHub-Releases.

**Architecture:** Dünne Hülle wie die TYPO3-Extension 2.0. Reine Logik (Client, Anfrage, Kopfregeln, Segment, Sitemap) ohne WordPress, aus `integrations/typo3/Classes` portiert und ohne WordPress getestet. Darum herum WordPress-Anbindung: Rewrite-Regeln und Schrägstrich-Regel für ausstello-Seiten, Vorababruf auf `wp` (Detail aus der Adresse, Liste/Teaser aus dem Inhalt), Kopf-Adapter für Kern/Yoast/Rank Math, Blöcke und Shortcodes über einen gemeinsamen Renderer.

**Tech Stack:** PHP ≥ 8.2, WordPress ≥ 6.5 (Script Modules), Composer (PSR-4), PHPUnit 11 + Brain Monkey, PHPStan, `@wordpress/scripts` für das Editor-JS, Plugin Update Checker 5, DDEV + WP-CLI, Playwright.

**Spec:** `docs/superpowers/specs/2026-11-11-wordpress-plugin-design.md` (dieses Repo). Referenz: TYPO3-Extension in `integrations/typo3` @ `e287f48` (Pfade relativ zum Backend-Repo).

## Global Constraints

- Arbeitsverzeichnis ist dieses Repo (`integrations/wordpress`, eigenes Git-Repo `landesgartenschau/ausstello-wordpress`). Commits hier; gepusht wird nur auf Zuruf. Änderungen am Backend-Repo nur in Task 17.
- Commit-Nachrichten: `type(scope): Beschreibung (MAINAUSSTELLO-162)`, deutsch, Umlaute als ae/oe/ue. Kein `Co-Authored-By`.
- Plugin-Ordner und Slug `ausstello`, Hauptdatei `ausstello.php`, Namespace `Werkraum\Ausstello`, Textdomain `ausstello`, Texte deutsch. Kommentare deutsch ohne Umlaute (wie TYPO3).
- Keine Laufzeitabhängigkeit außer WordPress und `yahnsiselsts/plugin-update-checker` (Task 17).
- Versionsnummer im Plugin-Header bleibt `0.0.0` bis zum ersten Release; der User-Agent liest sie aus der Konstante `AUSSTELLO_VERSION` (`ausstello-wordpress/<version>`).
- HTTP zum Backend: nur `wp_remote_get`, `sslverify => true`, `redirection => 0`, keine Besucher-Header. `X-Robots-Tag` des Backends nie weiterreichen.
- Endpunkte und Parameter exakt nach Vertrag (Spec Abschnitt 1). Das Plugin baut keine Termin-Links selbst.
- Das `html` des Envelopes wird unverändert ausgegeben; alles, was das Plugin selbst ausgibt, wird escaped (`esc_html`, `esc_attr`, `esc_url`).
- Logik, die WordPress nicht braucht, bekommt keine WordPress-Aufrufe (Unit-Tests ohne WordPress). WordPress-Funktionen in Tests über Brain Monkey.
- Kein Code, der einen Seitenbaukasten kennt (Spec Abschnitt 5).
- Tests: `ddev exec vendor/bin/phpunit` und `ddev exec vendor/bin/phpstan analyse` im Plugin-DDEV; E2E `npm --prefix .instance/e2e test` auf dem Host.

## Review Focus

- **Offene Weiterleitung:** Die Schrägstrich-Regel leitet `/pfad/` auf `/pfad` um. `//evil.example/`, `/\evil.example/`, `/%2F%2Fevil.example/` dürfen nie zu einer Weiterleitung auf fremde Hosts werden – Test in Task 9.
- **Weiterleitungsschleifen:** Startseite `/`, Seiten mit Query-String, Detailadressen mit und ohne Schrägstrich – genau eine 301 oder keine – Tests in Task 9 und 12.
- **Basic Auth:** Zugangsdaten dürfen weder in Cache-Schlüssel, Log, Admin-Hinweise, HTML noch Asset-Adressen gelangen – Tests in Task 3 und 4.
- **Segment:** `../x`, `<script>`, `a/b`, `"abc\n"`, 201 Zeichen erzeugen 404 ohne Backend-Abruf – Test in Task 5 und 12.
- **Doppelte Tags mit SEO-Plugins:** genau ein `<title>`, ein Canonical, eine Description, je `og:*`-Schlüssel ein erster Wert – E2E in Task 13 für Kern, Yoast, Rank Math.
- **`page` und Blättern:** `?page=2` auf einer ausstello-Seite ohne Weiterleitung und ohne WordPress-404 – Test in Task 9 und 12.
- **Echte Seite gewinnt:** `/veranstaltungen/anfahrt` bleibt die Unterseite, auch mit Präfix-Zuordnung – Test in Task 8 und 12.
- **Generator-Verlauf:** benannte Einträge rotieren nie heraus; Nonce und Rechte bei allen Aktionen – Tests in Task 15.

---

### Task 1: Plugin-Gerüst, Composer, Tests, CI

**Files:**
- Create: `ausstello.php`, `composer.json`, `phpunit.xml.dist`, `phpstan.neon.dist`, `.gitignore`, `.gitattributes`, `.gitlab-ci.yml`, `LICENSE.txt` (GPL-2.0, Text wie `integrations/typo3/LICENSE.txt`), `CHANGELOG.md`, `README.md` (Gerüst)
- Create: `src/Plugin.php` (Bootstrap, registriert später alle Teile)
- Test: `tests/Unit/PluginTest.php` (Rauchtest: Klasse lädt, Konstanten gesetzt)

- [ ] **Step 1:** `ausstello.php` mit Plugin-Header: `Plugin Name: ausstello`, `Description` (deutsch), `Version: 0.0.0`, `Requires at least: 6.5`, `Requires PHP: 8.2`, `Author: werkraum Digitalmanufaktur GmbH`, `License: GPL-2.0-or-later`, `Text Domain: ausstello`, `Update URI: https://github.com/werkraum/ausstello-wordpress`. Konstanten `AUSSTELLO_VERSION`, `AUSSTELLO_FILE`, `AUSSTELLO_DIR`. Lädt `vendor/autoload.php`; fehlt er, Admin-Hinweis statt Fatal Error. Ruft `Werkraum\Ausstello\Plugin::boot()` auf `plugins_loaded`.
- [ ] **Step 2:** `composer.json`: Name `werkraum/ausstello-wordpress`, Typ `wordpress-plugin`, Lizenz `GPL-2.0-or-later`, `require: php >=8.2`, PSR-4 `Werkraum\Ausstello\` → `src/`, `Werkraum\Ausstello\Tests\` → `tests/`. Dev: `phpunit/phpunit ^11`, `brain/monkey ^2`, `phpstan/phpstan ^2`, `szepeviktor/phpstan-wordpress ^2`. Scripts `test`, `stan`.
- [ ] **Step 3:** `phpunit.xml.dist` (Suite `Unit`, `tests/Unit`), `phpstan.neon.dist` (Level 6 wie Backend, Pfade `src`, `tests`, Extension phpstan-wordpress), `tests/bootstrap.php` (Autoload, Brain-Monkey-Setup in einer Basisklasse `tests/Unit/TestCase.php`).
- [ ] **Step 4:** `.gitignore`: `vendor/`, `node_modules/`, `build/`, `.instance/public/`, `.instance/.setup`, `.instance/e2e/node_modules/`, `.instance/e2e/test-results/`, `.ddev/config.local.yaml`, `.ddev/.env`. `.gitattributes` `export-ignore` für `.ddev`, `.instance`, `tests`, `docs`, `.gitlab-ci.yml`, `.github`, `phpunit.xml.dist`, `phpstan.neon.dist`.
- [ ] **Step 5:** `.gitlab-ci.yml`: Stage `test`, Jobs `phpunit:8.2` und `phpunit:8.4` (Image `php:8.x-cli` + Composer, `composer install`, `vendor/bin/phpunit`), Job `phpstan` (8.4). Kein E2E.
- [ ] **Step 6:** Rauchtest schreiben, `composer install` und `vendor/bin/phpunit` laufen lassen (vorerst auf dem Host mit PHP 8.4 oder im DDEV aus Task 2), PHPStan grün.
- [ ] **Step 7:** Commit `chore: Plugin-Geruest mit Composer, PHPUnit, PHPStan und CI (MAINAUSSTELLO-162)`. Spec und dieser Plan gehen in einem eigenen Commit davor: `docs(spec): WordPress-Plugin, Spec und Umsetzungsplan (MAINAUSSTELLO-162)`.

**Abnahme:** Plugin lässt sich in einer leeren WordPress-Installation aktivieren, ohne Fehler und ohne Wirkung. Erste Pipeline in GitLab läuft (oder meldet „kein Runner“ → Team fragen).

---

### Task 2: DDEV-Testinstanz

Vorbild: `integrations/typo3/.ddev`, `integrations/nextjs/.ddev` (Backend-Adresse über Umgebungsvariable).

**Voraussetzung auf dem Rechner:** DDEV, mkcert (`mkcert -install`), Backend-DDEV `ausstello.de` läuft mit Fixtures (`ddev reset` im Backend). Auf diesem Rechner belegt der Docker-Stack `wpsite_*` Port 80 und 8025: vorher `ddev config global --router-http-port=8080 --mailpit-http-port=8027 --mailpit-https-port=8028`.

**Files:**
- Create: `.ddev/config.yaml`, `.ddev/docker-compose.ausstello.yaml`, `.ddev/commands/web/setup`, `.ddev/commands/web/seed` (Gerüst, Inhalt in Task 12), `.ddev/commands/web/seo` (Gerüst, Inhalt in Task 13)
- Create: `.instance/wp-cli.yml`, `.instance/mu-plugins/` (leer, für Task 14)

- [ ] **Step 1:** `config.yaml`: `name: ausstello-wp-plugin`, `type: wordpress`, `docroot: .instance/public`, `php_version: "8.3"`, MariaDB 10.11, `nodejs_version: "20"`, `timezone: Europe/Berlin`, `disable_settings_management: true` (wir schreiben `wp-config.php` selbst per WP-CLI), `hooks.post-start: exec: /var/www/html/.ddev/commands/web/setup`.
- [ ] **Step 2:** `docker-compose.ausstello.yaml` wie Next.js:

```yaml
# Der Server-Abruf erreicht das Backend-DDEV ueber den Router (wie bei TYPO3).
# Backend-Host per AUSSTELLO_BACKEND_HOST in .ddev/.env umbiegbar (bin/worktree integrations).
services:
    web:
        external_links:
            - "ddev-router:${AUSSTELLO_BACKEND_HOST:-ausstello.de.ddev.site}"
        environment:
            - AUSSTELLO_BACKEND_URL=https://${AUSSTELLO_BACKEND_HOST:-ausstello.de.ddev.site}
```

- [ ] **Step 3:** `setup` (idempotent über `.instance/.setup`, `-f` erzwingt): `composer install` im Plugin; `wp core download --locale=de_DE --path=.instance/public` (falls fehlt); `wp config create` (DB `db/db/db@db`); `wp core install --url=$DDEV_PRIMARY_URL --title='ausstello Testinstanz' --admin_user=werkraum --admin_password='Werkraum123!' --admin_email=dev@werkraum.net --skip-email`; Symlink `.instance/public/wp-content/plugins/ausstello` → `/var/www/html`; Symlink `.instance/mu-plugins` → `wp-content/mu-plugins`; `wp plugin activate ausstello`; `wp rewrite structure '/%postname%/' --hard`; Optionen `ausstello_backend_url=$AUSSTELLO_BACKEND_URL`, `ausstello_timeout=3`, `ausstello_cache_max_lifetime=60`; `npm ci && npm run build` (Editor-JS, sobald Task 10 existiert; vorher überspringen, wenn `package.json` fehlt); `touch .instance/.setup`.
- [ ] **Step 4:** Mkcert-Vertrauen im Container für den Abruf: PHP vertraut dem DDEV-Zertifikat des Backends über das gemeinsame mkcert-CA (wie TYPO3); prüfen mit `ddev exec curl -sI https://ausstello.de.ddev.site/einbettung/v2/optionen`.
- [ ] **Step 5:** `printf 'y\n' | ddev start` im Plugin-Ordner; Login unter `https://ausstello-wp-plugin.ddev.site/wp-admin` klappt; Plugin aktiv.
- [ ] **Step 6:** README-Abschnitt „Entwicklung“ (Start, Login, Tests).
- [ ] **Step 7:** Commit `feat(ddev): Testinstanz mit WordPress und Backend-Anbindung (MAINAUSSTELLO-162)`.

---

### Task 3: Spike – WordPress-Mechanik vorab klären

Wie TYPO3 Task 4: bevor darauf aufgebaut wird, in der Testinstanz von Hand belegen. Ergebnis in `docs/spike-wordpress-mechanik.md`; weichen Ergebnisse von der Spec ab, **anhalten und mit dem Maintainer des Plugins besprechen**.

- [ ] **Step 1: Script Modules mit externer URL.** Mu-Plugin, das `wp_enqueue_script_module('ausstello-test', 'https://ausstello.de.ddev.site/output/assets/<aktuelle Datei>.js', [], null)` aufruft: Landet `<script type="module" src="…">` ohne `?ver=`? In WP 6.5 und aktuell? Und wenn erst während `the_content` eingereiht (Rückfall Baukasten) – wird es im Footer ausgegeben?
- [ ] **Step 2: Späte Styles.** `wp_enqueue_style` während `the_content`: landet das `<link>` im Footer (`print_late_styles`)? `wp_add_inline_style` daran ebenso?
- [ ] **Step 3: Schrägstrich und `page`.** Seite `/test` bei Struktur `/%postname%/`: Was tut `redirect_canonical` mit `/test`, `/test?page=2`, `/test/?page=2`, `/test?filter[tags][]=1`? Was passiert mit `?page=5` ohne `<!--nextpage-->` (404?) – und nach `unset($query_vars['page'])` im Filter `request`?
- [ ] **Step 4: Rewrite-Regel für Detail.** `add_rewrite_rule('^test/([A-Za-z0-9-]{1,200})$', 'index.php?page_id=<id>&ausstello_termin=$matches[1]', 'top')`: Greift sie vor der Seiten-Regel? Was bei einer echten Unterseite `/test/anfahrt`?
- [ ] **Step 5: SEO-Plugin-Filter.** Yoast und Rank Math (aktuelle Versionen) installieren: Filternamen aus Spec Abschnitt 6 je Ausgabe prüfen (Titel, Description, Canonical, Robots, `og:*`, `twitter:*`), dazu: Wie entfernt man einen Wert ganz? Wie hängt man eine eigene Sitemap ein, wie schließt man eine Seite aus? Tabelle mit den tatsächlichen Namen und Signaturen.
- [ ] **Step 6:** Spike-Mu-Plugin wieder löschen, Ergebnisdokument committen: `docs(spike): WordPress-Mechanik fuer Assets, Routing und SEO-Plugins (MAINAUSSTELLO-162)`.

**Abnahme:** Alle sechs Fragen beantwortet; Tasks 9, 11, 13, 14 verwenden die Namen aus dem Spike-Dokument.

---

### Task 4: Einstellungen und Basic Auth

Port von `integrations/typo3/Classes/Configuration/ExtensionSettings.php` (Stand `e287f48`, inkl. `backendCredentials()`) und `Tests/Unit/Configuration/ExtensionSettingsTest.php`.

**Files:**
- Create: `src/Config/Settings.php`
- Test: `tests/Unit/Config/SettingsTest.php`

**Interfaces:**
- `Settings::fromWordPress(): self` liest Konstanten (`AUSSTELLO_BACKEND_URL`, `AUSSTELLO_TIMEOUT`, `AUSSTELLO_CACHE_MAX_LIFETIME`) vor den Optionen `ausstello_backend_url`, `ausstello_timeout`, `ausstello_cache_max_lifetime`; `new Settings(array $values)` für Tests.
- `backendBaseUrl(): string` (nur `https://host[:port]`, nie Zugangsdaten), `backendHost(): string`, `backendCredentials(): ?array{0:string,1:string}` (URL-dekodiert), `timeout(): float` (≤0 → 3), `cacheMaxLifetime(): int` (≥0, Vorgabe 300), `isLocked(string $key): bool` (Konstante gesetzt), `listPagePath(): ?string`, `prefixMapping(): ?array{prefix:string,pageId:int}`, `extraPages(): list<array{pageId:int,type:'list'|'detail'}>`.

- [ ] **Step 1:** Tests aus TYPO3 übernehmen (Pfad wird verworfen, immer `https`, Port bleibt, Zugangsdaten nie in `backendBaseUrl()`, `%23` → `#`, Benutzer ohne Passwort, Timeout/Cache-Grenzen) plus: Konstante schlägt Option, `isLocked`.
- [ ] **Step 2:** Implementieren, Tests grün, PHPStan grün.
- [ ] **Step 3:** Commit `feat(einstellungen): Backend-Adresse mit Basic Auth, Zeitlimit, Cache (MAINAUSSTELLO-162)`.

---

### Task 5: Client mit Cache, Reservekopie und Back-off

Port von `integrations/typo3/Classes/Client/*` und `Tests/Unit/Client/*` (17 Fälle `EnvelopeClientTest`, `EnvelopeTest`, Fetcher-Test).

**Files:**
- Create: `src/Client/Envelope.php`, `EnvelopeClient.php`, `HttpFetcher.php`, `WpHttpFetcher.php`, `FetchResult.php`, `FetchFailed.php`, `Cache.php` (Interface: `get`, `set(key, value, ttl)`), `TransientCache.php`, `Log.php`
- Test: `tests/Unit/Client/EnvelopeTest.php`, `EnvelopeClientTest.php` (mit `ArrayCache` und `FakeFetcher` in `tests/Unit/Support/`), `WpHttpFetcherTest.php`, `TransientCacheTest.php`

**Abweichungen von TYPO3:**
- `WpHttpFetcher::fetch(string $url, float $timeout, ?array $basicAuth)`: `wp_remote_get($url, ['timeout' => $timeout, 'redirection' => 0, 'sslverify' => true, 'headers' => ['Accept' => 'application/json', 'User-Agent' => 'ausstello-wordpress/' . AUSSTELLO_VERSION] + ($basicAuth ? ['Authorization' => 'Basic ' . base64_encode($basicAuth[0] . ':' . $basicAuth[1])] : [])])`. `WP_Error` → `FetchFailed`. Verbindungs-Zeitlimit `min(2, timeout)` per `http_api_curl` nur für unsere Anfragen setzen (Spike: geht das sauber? sonst weglassen und in README nennen).
- `TransientCache`: Schlüssel `ausstello_<generation>_<name>` mit `<name>` = `fresh_<sha1>`, `stale_<sha1>`, `json_<sha1>`; Generation aus Option `ausstello_cache_generation` (Vorgabe 1); `flush()` erhöht sie. Transient-Namen bleiben < 172 Zeichen.
- `Log::warning/error` → `error_log('ausstello: …')` mit Kontext als JSON; die URL im Kontext ist immer ohne Zugangsdaten (kommt ohnehin aus `backendBaseUrl()`).

- [ ] **Step 1:** Envelope-Tests portieren (Vertrag lesen, falsche Versionen/Formen, `notFound`, `unavailable`).
- [ ] **Step 2:** Client-Tests portieren, alle 17, plus: Zugangsdaten gehen an den Fetcher, aber nie in Cache-Schlüssel oder Log; `exclude_*` im Preset hält Reservekopie nicht ab (nur Besucher-`filter` und `page` ≥ 2 tun das).
- [ ] **Step 3:** Fetcher-Test mit Brain Monkey (`wp_remote_get` erwartet genau diese Argumente; `WP_Error` → `FetchFailed`; Status und Body werden durchgereicht).
- [ ] **Step 4:** Implementieren, grün.
- [ ] **Step 5:** Commit `feat(client): Envelope-Client mit Cache, Reservekopie und Back-off (MAINAUSSTELLO-162)`.

---

### Task 6: Anfrage – Listenparameter, Segment, Element-Einstellungen

Port von `integrations/typo3/Classes/Plugin/ListQueryBuilder.php`, `Classes/Routing/Aspect/PassthroughSegmentMapper.php` und Tests.

**Files:**
- Create: `src/Request/ElementSettings.php` (readonly: `string $type` `list|teaser|detail`, `?int $perPage`, `bool $filterbar`, `array $preset` je Schlüssel `ids`, `conjunctionAnd`, `exclude`)
- Create: `src/Request/ListQueryBuilder.php`, `src/Request/Segment.php`, `src/Request/ShortcodeAttributes.php`
- Test: `tests/Unit/Request/ListQueryBuilderTest.php`, `SegmentTest.php`, `ShortcodeAttributesTest.php`

**Interfaces:**
- `ListQueryBuilder::build(ElementSettings $s, array $get, string $currentPath): array` – wie TYPO3, aber: `base` immer = `$currentPath` ohne Schrägstrich am Ende (außer `/`); Teaser ignoriert `$get` komplett; `exclude` → `preset[exclude_<key>][]`.
- `Segment::isValid(string $value): bool` mit `/^[A-Za-z0-9-]{1,200}\z/`.
- `ShortcodeAttributes::toSettings(string $type, array $atts): ElementSettings` – Schlüssel `per_page`, `filterbar`, `locations`, `tags`, `primary_category`, `secondary_category`, `<key>_conjunction`, `exclude_<key>`; Id-Listen `"3,7"`; Unsinn verworfen. Umkehrung `fromSettings(ElementSettings): string` für den Generator.
- Dieselbe `ElementSettings` entsteht aus Block-Attributen (`ElementSettings::fromBlockAttributes(string $type, array $attrs)`); Blockattribute heißen in camelCase (`perPage`, `hideFilterbar`, `presetTags`, `presetTagsAnd`, `excludeTags` …).

- [ ] **Step 1:** TYPO3-Fälle portieren (Filter-Whitelist, Werte unverändert inkl. Unsinn, `page` unverändert, Preset inkl. `_conjunction`, Teaser, `filterbar=0` verwirft Filter, unbekannte Filterschlüssel fallen weg), dazu: `exclude_*`, `base` ohne Schrägstrich, mehrere Werte bleiben Liste.
- [ ] **Step 2:** Segment-Fälle aus `PassthroughSegmentMapperTest` (gültig; abgelehnt: `../x`, `<script>`, `a/b`, `a?b=c`, leer, 201 Zeichen, `Rosengärten`, `a_b`, `"abc\n"`).
- [ ] **Step 3:** Shortcode-Attribute hin und zurück (Rundreise ergibt denselben Shortcode; Leerzeichen, doppelte Ids, negative/0-Ids, `filterbar` nur bei Liste).
- [ ] **Step 4:** Implementieren, grün. Commit `feat(anfrage): Listenparameter, Segment und Shortcode-Attribute (MAINAUSSTELLO-162)`.

---

### Task 7: Kopfregeln, Canonical, JSON-LD

Port von `integrations/typo3/Classes/Seo/EnvelopeApplier.php` (Regeln), `HeadTags.php`, `CanonicalPage.php`, `ApplyCanonical.php` und deren Tests – als **reine** Klassen ohne Ausgabe.

**Files:**
- Create: `src/Head/HeadState.php` (Ergebnis: `?string $title`, `list<array{0:string,1:string,2:bool}> $meta` (Schlüssel, Inhalt, ersetzt?), `?string $robots`, `?string $canonical`, `list $links`, `list $jsonLd`, `array $css`, `array $js`, `?string $inlineCss`)
- Create: `src/Head/HeadRules.php` (`apply(Envelope, string $pageTitle): void`, `state(): HeadState`), `src/Head/HeadTags.php`, `src/Head/CanonicalPage.php`, `src/Head/UrlHeadRules.php`
- Test: `tests/Unit/Head/HeadRulesTest.php`, `HeadTagsTest.php`, `CanonicalPageTest.php`, `UrlHeadRulesTest.php`

**Regeln (Spec Abschnitt 6):** Titelvarianten (nur Titel, Titel + Zusatz, nur Zusatz → Seitentitel + Zusatz, nur Zusatz bei leerem Seitentitel → unverändert, nichts → unverändert); erster Meta-Wert je Schlüssel ersetzt, weitere ergänzen; Robots nur mit `noindex`/`nofollow`; Links und JSON-LD nur vom ersten Envelope, der welche hat; Detail-Canonical übersteht Teaser davor und danach; Assets mit Kennung `md5(url)`, Duplikate fallen weg; `inlineCss` einmal.

`UrlHeadRules::forList(array $get, string $pageCanonical): HeadState` für Listen, deren Envelope vor der Ausgabe nicht bekannt ist (Baukasten): `filter` nicht leer → `robots noindex,follow`, Canonical = Seite; sonst `page` 2–10000 → Canonical über `CanonicalPage::withPage`, Titelzusatz `Seite N`.

- [ ] **Step 1:** Tests aus `EnvelopeApplierTest` (13 Fälle), `HeadTagsTest` (3), `CanonicalPageTest` (14 Datensätze inkl. führender Nullen, 10000/10001, Fragment), `ApplyCanonicalTest` (gefiltert → ungefiltert, leerer Filter hängt `page` an, Detail-Canonical gewinnt) portieren; `UrlHeadRules`-Fälle neu.
- [ ] **Step 2:** Implementieren, grün. Commit `feat(kopf): Kopfregeln, Canonical mit Seitenzahl und JSON-LD (MAINAUSSTELLO-162)`.

---

### Task 8: ausstello-Seiten erkennen

**Files:**
- Create: `src/Pages/PageScanner.php` (rein: `scan(string $postContent): list<FoundElement>`; Blöcke rekursiv inkl. `innerBlocks`, `core/block` über Callback zum Laden des Musters, Tiefe begrenzt (10) gegen Zyklen; Shortcodes `ausstello_liste|ausstello_teaser|ausstello_detail` per `get_shortcode_regex`-äquivalenter Regex mit Attributen)
- Create: `src/Pages/FoundElement.php` (`type`, `ElementSettings`)
- Create: `src/Pages/PageRegistry.php` (Option `ausstello_pages`: `pageId → {path, hasList, hasDetail}` aus Scanner + „Weitere ausstello-Seiten“; `isAusstelloPath(string $path)`, `detailPages()`, `pageByPath()`; `rebuild()` und `hash()`)
- Create: `src/Pages/RegistryHooks.php` (`save_post_page`, `deleted_post`, `transition_post_status`, `post_updated` bei Pfadwechsel inkl. Kindseiten → `rebuild()`; ändert sich `hash()`, Option `ausstello_rewrite_dirty=1`)
- Test: `tests/Unit/Pages/PageScannerTest.php`, `PageRegistryTest.php`

- [ ] **Step 1:** Scanner-Tests: einfacher Block, verschachtelt in Gruppe/Spalten, `core/block` mit Muster, Zyklus `core/block` → sich selbst endet, Shortcode mit Attributen, Shortcode in klassischem HTML, zwei Detail-Elemente, keine Elemente; Block-Attribute → `ElementSettings`.
- [ ] **Step 2:** Registry-Tests: nur veröffentlichte Seiten; Pfad aus `get_page_uri`; „Weitere ausstello-Seiten“ ergänzen Typ; Hash ändert sich nur bei relevanter Änderung.
- [ ] **Step 3:** Implementieren, grün. Commit `feat(seiten): ausstello-Seiten beim Speichern erkennen (MAINAUSSTELLO-162)`.

---

### Task 9: Routing – Detailadressen, Präfix, Schrägstrich, `page`

Grundlage: Spike-Ergebnisse (Task 3, Steps 3 und 4).

**Files:**
- Create: `src/Routing/DetailRoutes.php` (rein: aus Registry + Präfix-Einstellung die Liste `regex → pageId`)
- Create: `src/Routing/Rewrite.php` (`init`: `add_rewrite_rule(..., 'top')` je Eintrag, Query-Var `ausstello_termin`; ist `ausstello_rewrite_dirty` gesetzt, einmal `flush_rewrite_rules(false)` und Flag löschen; Aktivierung/Deaktivierung flushen)
- Create: `src/Routing/RealPageWins.php` (Filter `request`: `ausstello_termin` gesetzt und `get_page_by_path(<präfix>/<segment>)` existiert → Anfrage auf diese Seite umschreiben)
- Create: `src/Routing/SlashPolicy.php` (Filter `page_link` ohne Schrägstrich für ausstello-Seiten; `redirect_canonical` → `false` auf ausstello-Seiten und Detailadressen; `wp` Priorität 19 (ursprünglich `template_redirect` 1): Pfad endet auf `/` und ist nicht `/` → `wp_safe_redirect(home_url(untrailingslashit($path)) . query, 301)`)
- Create: `src/Routing/PageParam.php` (Filter `request`: auf ausstello-Seiten `page` aus den Query-Vars entfernen)
- Test: `tests/Unit/Routing/DetailRoutesTest.php`, `SlashPolicyTest.php` (reine Zielberechnung `redirectTarget(string $requestUri): ?string`)

- [ ] **Step 1:** `DetailRoutes`-Tests: eine Regel je Detailseite (`^veranstaltungen/detail/([A-Za-z0-9-]{1,200})$`), Präfix-Regel zusätzlich, Pfade mit Regex-Sonderzeichen werden escaped (`preg_quote`), Startseite als Detailseite ergibt keine Regel für `^/…`.
- [ ] **Step 2:** `SlashPolicy::redirectTarget`-Tests: `/veranstaltungen/` → `/veranstaltungen`; `/veranstaltungen/?page=2&filter%5Btags%5D%5B%5D=1` → Query bleibt; `/` → null; `/veranstaltungen` → null; `//evil.example/` → null oder eigener Host; `/\evil.example/` → null; `/%2F%2Fevil.example/` → null.
- [ ] **Step 3:** Implementieren; in der Testinstanz von Hand: Seite mit Listen-Block `/liste-test` → `/liste-test` 200, `/liste-test/` 301, `/liste-test?page=2` 200 ohne Weiterleitung; Detailseite mit Block → `/<pfad>/abc` landet mit `ausstello_termin=abc`.
- [ ] **Step 4:** Commit `feat(routing): Detailadressen, Praefix, Schraegstrich und page (MAINAUSSTELLO-162)`.

---

### Task 10: Ablauf je Aufruf, Kern-Kopf, Assets, Renderer

**Files:**
- Create: `src/Request/PageState.php` (je Anfrage: Envelopes nach Schlüssel `type|sha1(query)`, `detailRendered`, `HeadRules`)
- Create: `src/Request/Prefetch.php` (Action `wp` Priorität 20, nach `SlashPolicy` auf `wp` 19 und vor Rank Math auf `wp` 25; ursprünglich `template_redirect` 2, in Task 13 vorgezogen)
- Create: `src/Output/Renderer.php` (`render(ElementSettings): string`)
- Create: `src/Output/Assets.php` (CSS/JS/Inline aus `HeadState`; früh im `wp_enqueue_scripts`, spät beim Rendern)
- Create: `src/Head/CoreHead.php` (Ausgabe über Kern-Filter, Namen laut Spike)
- Create: `src/Head/HeadOutput.php` (wählt Adapter: Yoast aktiv → Task 13, Rank Math → Task 13, sonst `CoreHead`)
- Test: `tests/Unit/Request/PrefetchTest.php` (Ablauf mit Fakes: Statusentscheidung), `tests/Unit/Output/RendererTest.php`

**Ablauf `Prefetch` (Spec Abschnitt 5):**
1. Nur für einzelne Seiten (`is_page()`), sonst nichts.
2. `ausstello_termin` gesetzt oder Seite ist Detailseite: Segment leer/ungültig → 404; sonst Detail-Envelope (`termin/<rawurlencode(segment)>`, `base` = Listen-Seite aus Einstellungen) holen; nicht verfügbar → 503 + `Retry-After: 30`; Status 404 → 404; sonst in `HeadRules`.
3. Elemente aus `PageScanner` (Liste/Teaser): Envelope je Element holen, in `HeadRules`.
4. ausstello-Seite mit Art „Liste“ aus „Weitere ausstello-Seiten“ und keine Liste gefunden → `UrlHeadRules::forList`.
5. 404: `global $wp_query; $wp_query->set_404(); status_header(404); nocache_headers();` – das Theme nimmt `404.php`.

**Renderer:** Teaser/Liste: Envelope aus `PageState` oder (Rückfall) jetzt holen und Assets spät einreihen; nicht verfügbar → `<div class="ausstello"><p class="ausstello-unavailable">Termine derzeit nicht verfügbar.</p></div>`; Listen-Status 404 → HTML ausgeben, Log-Warnung. Detail: schon gerendert → `''`; ohne Detail-Envelope (z. B. im Editor) → Platzhalter nur im Editor-Kontext, sonst `''`; 503 → Hinweis; sonst `html` und `markDetailRendered()`.

- [ ] **Step 1:** Prefetch-Tests (Fakes für Client, Scanner, Registry): Reihenfolge der Statusentscheidung exakt wie TYPO3 `EventController::detailAction`; Teaser bekommt keine Besucherparameter; zwei Elemente gleicher Anfrage holen einmal.
- [ ] **Step 2:** Renderer-Tests: zweites Detail leer, Liste nicht verfügbar, Rückfall holt und reiht Assets ein.
- [ ] **Step 3:** `CoreHead` nach Spike: Titel über `document_title_parts['title']` (Seitenname bleibt), Canonical über `get_canonical_url`, Robots über `wp_robots` (nur verschärfen), Description/`og:*`/`twitter:*`/Links/JSON-LD in `wp_head` Priorität 1 escaped.
- [ ] **Step 4:** Implementieren; von Hand in der Testinstanz eine Seite mit Shortcode `[ausstello_liste]` und eine Detailseite prüfen (Quelltext: ein Title, Canonical, JSON-LD, ein Stylesheet).
- [ ] **Step 5:** Commit `feat(ausgabe): Vorababruf, Status, Kopf ohne SEO-Plugin und Assets (MAINAUSSTELLO-162)`.

---

### Task 11: Blöcke, Shortcodes, REST-Optionen

**Files:**
- Create: `blocks/liste/block.json`, `blocks/teaser/block.json`, `blocks/detail/block.json` (Kategorie `ausstello`, Titel „ausstello Liste“, „ausstello Teaser Liste“, „ausstello Detail-Seite“, Beschreibungen nach Spec, `"render"` über PHP-Callback, `supports.html: false`)
- Create: `src/Output/Blocks.php` (`register_block_type` × 3, Kategorie registrieren, Render → `Renderer`)
- Create: `src/Output/Shortcodes.php` (`add_shortcode` × 3 → `ShortcodeAttributes` → `Renderer`)
- Create: `src/Rest/OptionsController.php` (`GET ausstello/v1/optionen`, `permission_callback`: `current_user_can('edit_posts')`, Daten über `EnvelopeClient::json('optionen')`)
- Create: `package.json` (`@wordpress/scripts`), `assets/editor/{liste,teaser,detail}.js`, `assets/editor/components/PresetControl.js` (je Art: Mehrfachauswahl „nur diese“, Schalter „alle müssen zutreffen“, Mehrfachauswahl „ausschließen“; Orte mit `areaOf` eingerückt), `assets/editor/components/useOptions.js`
- Test: `tests/Unit/Rest/OptionsControllerTest.php`

- [ ] **Step 1:** REST-Test (Rechte, Antwort, Fehler → leere Listen + Hinweis).
- [ ] **Step 2:** Blöcke: Seitenleiste mit `InspectorControls`; Vorschau mit `ServerSideRender` (Detail zeigt Platzhalter „Hier erscheint der Termin“). Liste: „Termine pro Seite“ 10–50 (Vorgabe 10), „Filterleiste ausblenden“; Teaser: „Anzahl“ 1–24 (Vorgabe 3); beide Vorauswahl.
- [ ] **Step 3:** `npm run build` erzeugt `build/`; `setup` aus Task 2 baut mit.
- [ ] **Step 4:** Von Hand: alle drei Blöcke einfügen, Einstellungen speichern, Frontend zeigt Termine; Shortcodes im klassischen Block ebenso.
- [ ] **Step 5:** Commit `feat(bloecke): drei Bloecke, Shortcodes und Optionen fuer den Editor (MAINAUSSTELLO-162)`.

---

### Task 12: Seed und Browser-Tests ohne SEO-Plugin

Vorbild: `integrations/typo3/.instance/packages/ausstello_testsite/Classes/Command/SeedCommand.php`, `integrations/typo3/.instance/e2e/`.

**Files:**
- Create: `.instance/seed.php` (per `wp eval-file`), `.ddev/commands/web/seed`
- Create: `.instance/e2e/package.json`, `playwright.config.ts`, `tests/seo.spec.ts`, `tests/flow.spec.ts`, `tests/registration.spec.ts`, `tests/wordpress.spec.ts`
- Modify: `README.md` (Testbefehle)

- [ ] **Step 1: Seed** (löscht vorher alle Seiten mit Meta `_ausstello_seed`): `/` Teaser Liste (3); `/veranstaltungen` Liste (10); `/veranstaltungen/detail` zwei Detail-Seite-Blöcke; `/veranstaltungen/anfahrt` normaler Text; `/themen/kinder` Liste + Teaser Liste mit Nebenkategorie „Für Familien“ aus `/optionen` (Entwicklungsdaten ohne Tags); `/themen/ohne-kinder` Liste mit `exclude_secondary_category` = dieselbe; `/klassisch` Shortcodes im klassischen Inhalt; `/impressum`. Startseite = `/`. Präfix `/veranstaltungen/` → `/veranstaltungen/detail` (Hauptform `/veranstaltungen/<termin>`). Danach Registry neu aufbauen und Rewrite flushen. Hinweis am Ende: Backend-Ziel setzen mit `ddev console backend:integration:target https://ausstello-wp-plugin.ddev.site /veranstaltungen /veranstaltungen/` (im Backend-Ordner).
- [ ] **Step 2: Playwright** wie Next.js (Zertifikat über `mkcert -CAROOT`, `baseURL` aus `DDEV_PRIMARY_URL` oder `https://ausstello-wp-plugin.ddev.site`, `locale de-DE`, Chromium).
- [ ] **Step 3: `seo.spec.ts`** aus TYPO3 portieren (alle 10 Tests, Spec Abschnitt 11), Detail-Slug aus der Sitemap oder dem ersten Listenlink. Beide Formen (`/veranstaltungen/<termin>` und `/veranstaltungen/detail/<termin>`, Canonical immer die Hauptform); unbekannter Termin in beiden Formen 404; `/impressum/foo`, `/foo`, `/themen/kinder/foo` 404; keine doppelten Title/Canonical/Description/`og:*`.
- [ ] **Step 4: `flow.spec.ts`** aus TYPO3 portieren (4 Tests).
- [ ] **Step 5: `registration.spec.ts`** neu für das Modal (Button „Anmeldung“ bzw. Text aus den Backend-Einstellungen → `dialog[data-registration-url]` offen → Formular geladen → Absenden → Erfolgsmeldung); `test.skip`, wenn kein Termin mit Anmeldung gefunden wird.
- [ ] **Step 6: `wordpress.spec.ts`:** `/veranstaltungen/` → genau eine 301 auf `/veranstaltungen`; `/veranstaltungen/<slug>` (Präfix) 200 mit Termin-h1; `/veranstaltungen/anfahrt` zeigt die Unterseite; `/veranstaltungen/detail` ohne Segment 404; `/klassisch` mit Kopf und einem Stylesheet; `/themen/ohne-kinder` hat die Nebenkategorie nicht in der Filterleiste; `?page=2` auf `/veranstaltungen` ohne Weiterleitung.
- [ ] **Step 6a: `editor.spec.ts`** (Vorschau im Block-Editor, ergänzt 11.11.): Anmelden, `/themen/kinder` im Editor öffnen; im Editor-iframe sind Teaser und Liste sichtbar und gestylt (Backend-Stylesheet geladen), kein `position: fixed`-Element überdeckt die Arbeitsfläche, Filterleiste wie auf der Seite (geschlossene Aufklappfelder, keine offenen Listen), Klick auf einen Termin-Link wählt nur den Block (Adresse bleibt). Mit `ausstello_editor_styles=0`: kein Backend-Stylesheet im iframe, Vorschau trotzdem sichtbar. Ergänzt 12.11.: Das Backend liefert die Filterleiste jetzt mit Progressive Enhancement aus (Backend-Spec `2026-11-12-ausgabe-progressive-enhancement-design.md`); in `EditorAssets::EDITOR_CSS` bleibt nur die Modal-Regel für ältere Backends. Ergänzt 13.11.: Das Ausgabe-Skript des Backends läuft auch in der Vorschau (Adressen aus dem Listen-Envelope über `window.ausstelloEditor.modules`, das Editor-JS lädt sie in das Dokument der Vorschau und löst nach jedem Neuzeichnen `ausstello:scan` aus); die Vorschau bleibt `inert`. Der Test prüft geschlossene Aufklappfelder, dass ein Klick nichts öffnet, ein Neuzeichnen wieder eingerichtet wird und ohne ausstello-Design kein Skript lädt.
- [ ] **Step 7:** Alles grün (ohne SEO-Plugin). Commit `test(e2e): Seed und Browser-Tests ohne SEO-Plugin (MAINAUSSTELLO-162)`.

---

### Task 13: Yoast SEO und Rank Math

**Files:**
- Create: `src/Head/YoastHead.php`, `src/Head/RankMathHead.php` (Filter laut Spike-Dokument; je Schlüssel, den das SEO-Plugin ausgibt, dessen Wert ersetzen; nur fehlende Schlüssel selbst ausgeben; JSON-LD als eigener Block)
- Modify: `src/Head/HeadOutput.php` (Erkennung: `defined('WPSEO_VERSION')`, `class_exists('RankMath')`)
- Modify: `.ddev/commands/web/seo` (`none|yoast|rankmath`: per WP-CLI installieren/aktivieren, die anderen deaktivieren)
- Modify: `.instance/e2e/package.json` (Skript `test:all`: für jede Variante `ddev seo <x>` und `seo.spec.ts` + `wordpress.spec.ts`)
- Test: `tests/Unit/Head/YoastHeadTest.php`, `RankMathHeadTest.php` (Filter-Callbacks mit Brain Monkey)

- [ ] **Step 1:** Unit-Tests je Adapter: Titel ersetzt, Description ersetzt, Robots nur verschärft, Canonical aus Envelope bzw. mit `page=N`, `og:title` ersetzt, zweites `og:image` ergänzt, nichts geändert auf Seiten ohne ausstello.
- [ ] **Step 2:** Implementieren.
- [ ] **Step 3:** E2E: `ddev seo yoast` → `seo.spec.ts` + `wordpress.spec.ts` grün; `ddev seo rankmath` → grün; `ddev seo none` → grün.
- [ ] **Step 4:** Commit `feat(seo): Anbindung an Yoast SEO und Rank Math (MAINAUSSTELLO-162)`.

---

### Task 14: Sitemap

Port von `integrations/typo3/Classes/Seo/SitemapItems.php` und Test.

**Files:**
- Create: `src/Sitemap/SitemapItems.php`, `src/Sitemap/CoreProvider.php` (`WP_Sitemaps_Provider`, Name `ausstello`), `src/Sitemap/YoastSitemap.php`, `src/Sitemap/RankMathSitemap.php` (Mechanik laut Spike), `src/Sitemap/ExcludeDetailPages.php` (eigene Adressen der Detailseiten aus Kern/Yoast/Rank Math)
- Test: `tests/Unit/Sitemap/SitemapItemsTest.php`

- [ ] **Step 1:** `SitemapItems`-Tests portieren (`loc` nur `http(s)`, `lastmod` ISO 8601, Rückfall Abrufzeit).
- [ ] **Step 2:** Kern-Provider und Ausschluss; E2E aus `seo.spec.ts` („Sitemap enthält `…/veranstaltungen/<termin>`“, in `seo.spec.ts` bis dahin `test.fixme`) läuft in allen drei SEO-Varianten; zusätzlich: Detailseite `/veranstaltungen/detail` steht nicht als eigene Adresse in der Sitemap.
- [ ] **Step 3:** Commit `feat(sitemap): Termine in Kern-, Yoast- und Rank-Math-Sitemap (MAINAUSSTELLO-162)`.

---

### Task 15: Admin – Einstellungen, Shortcode-Generator mit Verlauf

**Files:**
- Create: `src/Admin/Menu.php` (eigener Menüpunkt „ausstello“ auf oberster Ebene der Admin-Seitenleiste mit „Einstellungen“ und „Shortcodes“ – nichts unter „Einstellungen“ oder „Werkzeuge“ versteckt)
- Create: `src/Admin/SettingsPage.php` (Settings API: Backend-Adresse mit maskiertem Passwort – leeres Passwortfeld behält das gespeicherte; Zeitlimit; Cache; Listen-Seite; Präfix → Detail-Seite; Weitere ausstello-Seiten (Seite + Art); gesperrte Felder bei Konstante; Knopf „Cache leeren“ über `admin-post` mit Nonce; Hinweis auf „Veröffentlichung → Integration“; Schalter „Editor-Vorschau im ausstello-Design“ (Option `ausstello_editor_styles`, Vorgabe an; aus = schlichte Vorschau ohne Backend-CSS, falls eine Backend-Änderung den Editor stört); Speichern ändert Registry/Rewrite)
- Create: `src/Admin/BackendCheck.php` (Abgleich-Hinweis: Detail-Links aus `/sitemap` gegen Detailseiten/Präfix; Backend-Adresse ohne Zugangsdaten anzeigen)
- Create: `src/Admin/ShortcodeHistory.php` (rein: Einträge `{id, shortcode, name, userId, created}`; `add` (Duplikat → nach oben), `rename`, `delete`; unbenannte rotieren nach 30, benannte bleiben), `src/Admin/ShortcodePage.php` (Formular wie Block-Seitenleiste, deutsche Beschriftungen; Shortcode wird beim Absenden auf dem Server mit `ShortcodeAttributes::fromSettings` erzeugt – keine Live-Vorschau im JS, damit es nur eine Logik gibt und nur Erzeugtes in den Verlauf kommt; „Kopieren“; Verlauf mit Kopieren/Benennen/Löschen über `admin-post` + Nonce; Recht `edit_pages`), `assets/admin/shortcodes.js`
- Test: `tests/Unit/Admin/ShortcodeHistoryTest.php`, `SettingsPageTest.php` (Passwort-Behandlung, Sanitizing)

- [ ] **Step 1:** Verlauf-Tests: Rotation bei 31 unbenannten, benannte bleiben auch bei 100 neuen, Duplikat wandert nach oben, Löschen per Id, Umbenennen.
- [ ] **Step 2:** Einstellungs-Tests: leeres Passwort behält altes; Zugangsdaten nie in `BackendCheck`-Ausgabe; Präfix wird normalisiert (`veranstaltungen` → `/veranstaltungen/`).
- [ ] **Step 3:** Implementieren; von Hand: Shortcode erzeugen, kopieren, auf `/klassisch` einfügen, Ergebnis wie Block.
- [ ] **Step 4:** Commit `feat(admin): Einstellungen und Shortcode-Generator mit Verlauf (MAINAUSSTELLO-162)`.

---

### Task 16: Seitenbaukasten-Simulation und Prüfliste

**Files:**
- Create: `.instance/mu-plugins/ausstello-baukasten.php` (für die Seiten mit Meta `_ausstello_baukasten=liste|detail`: Inhalt per `the_content`-Filter durch `do_shortcode('[ausstello_liste]')` bzw. `[ausstello_detail]` ersetzen, ohne dass der Shortcode in `post_content` steht – so wie ein Baukasten rendert)
- Modify: `.instance/seed.php` (`/baukasten` Liste, `/baukasten-termin` Detail, beide unter „Weitere ausstello-Seiten“)
- Create: `.instance/e2e/tests/baukasten.spec.ts`
- Modify: `README.md` (Abschnitt „Seitenbaukästen“ mit der Prüfliste)

- [ ] **Step 1:** E2E: `/baukasten-termin/<slug>` mit Termintitel, Canonical auf sich, JSON-LD `Event`; `/baukasten-termin/unbekannt` 404; `/baukasten?filter[query]=a` `noindex,follow`; `/baukasten?page=2` ohne Weiterleitung, Canonical mit `page=2`; Seite zeigt Termine und lädt das Stylesheet.
- [ ] **Step 2:** In allen drei SEO-Varianten grün.
- [ ] **Step 3:** Commit `test(baukasten): Seitenbaukaesten ohne eigenen Code abgesichert (MAINAUSSTELLO-162)`.

---

### Task 17: Updates, Release, README, Backend-Anbindung

**Files:**
- Modify: `composer.json` (`yahnsiselsts/plugin-update-checker ^5`)
- Create: `src/Update/Updater.php` (`PucFactory::buildUpdateChecker('https://github.com/werkraum/ausstello-wordpress/', AUSSTELLO_FILE, 'ausstello')`, `getVcsApi()->enableReleaseAssets()`)
- Create: `.github/workflows/release.yml` (Tag `x.y.z` → Version im Plugin-Header prüfen wie TYPO3 `ter-release.yml`; `composer install --no-dev -o`; `npm ci && npm run build`; Ordner `ausstello/` ohne `export-ignore`-Pfade; `ausstello.zip` ans GitHub-Release)
- Modify: `README.md` (vollständig: Installation über ZIP aus GitHub-Releases, Updates, Einstellungen und Abstimmung mit „Veröffentlichung → Integration“, Präfix-Beispiel `/veranstaltungen/`, Auswirkungen auf die Seite (Schrägstrich, `page`, `redirect_canonical`), Seitenbaukästen und Prüfliste, CSP inkl. `-elem`, Datenschutz/Consent, unterstützte SEO-Plugins, Seitencache, Basic Auth, Entwicklung)
- Backend-Repo (eigener Branch `MAINAUSSTELLO-162-wordpress`, MR an das Team):
  - Modify: `bin/worktree` (`integrations` kennt `wordpress`; `all` = typo3, wordpress, nextjs – Next.js bleibt zuletzt; Ziel für WordPress `"$url" /veranstaltungen /veranstaltungen/`, danach `ddev seed`)
  - Modify: `readme.md`, `CLAUDE.md` (Integrationen um `integrations/wordpress` ergänzen)
  - `.gitmodules` und Submodul-Zeiger (vorbereitet), `docs/integrations/wordpress-plugin.md` (Verweis, vorbereitet)

- [ ] **Step 1:** Updater einbauen; prüfen, dass ohne GitHub-Mirror nichts bricht (Fehler beim Abruf werden still geloggt, kein Admin-Fehler).
- [ ] **Step 2:** Release-Workflow schreiben; lokal das ZIP einmal mit denselben Schritten bauen und in einer frischen WordPress-Installation installieren (aktiviert, Blöcke da, keine Dev-Dateien im ZIP).
- [ ] **Step 3:** README fertig.
- [ ] **Step 4:** Backend: `bin/worktree integrations wordpress` in einem Worktree ausprobieren.
- [ ] **Step 5:** Minimum-Lauf: Testinstanz mit PHP 8.2 und WordPress 6.5 (`ddev config --php-version=8.2`, `wp core download --version=6.5 --force`), `seo.spec.ts`, `flow.spec.ts`, `wordpress.spec.ts` grün; zurück auf den Normalstand.
- [ ] **Step 6:** Commits: Plugin `feat(update): Updates ueber GitHub-Releases (MAINAUSSTELLO-162)`, `ci(release): Release-ZIP per GitHub Action (MAINAUSSTELLO-162)`, `docs(readme): Installation, Einstellungen, SEO, Seitenbaukaesten (MAINAUSSTELLO-162)`. Backend `chore(integrations): WordPress-Plugin als Submodul, Worktree-Unterstuetzung (MAINAUSSTELLO-162)`.

**Erst wenn der GitHub-Mirror steht (Team):** ersten Tag setzen, Release-ZIP prüfen, Update-Anzeige in einer Installation mit älterem Stand prüfen. Version und Tag nur auf ausdrücklichen Zuruf.

---

## Abhängigkeiten

```
1 ─ 2 ─ 3 ─┬─ 4 ─ 5 ─┐
           ├─ 6 ─────┤
           ├─ 7 ─────┼─ 8 ─ 9 ─ 10 ─ 11 ─ 12 ─┬─ 13 ─ 14
           │         │                         ├─ 15
           │         │                         └─ 16
           └─────────┴──────────────────────────────── 17
```

Tasks 4–7 sind reine Logik und können nach dem Spike parallel laufen. 13, 15 und 16 hängen nur an 12.
