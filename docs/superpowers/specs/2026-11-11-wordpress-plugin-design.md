# WordPress-Plugin „ausstello“ 2.0 — Design

**Datum:** 2026-11-11
**Ticket:** [MAINAUSSTELLO-162](https://werkraum.atlassian.net/browse/MAINAUSSTELLO-162) Ausstello 2.0 – WordPress-Plugin
**Baut auf** (im Backend-Repo): `docs/integrations/wordpress-plugin.md` (Auftrag), `docs/superpowers/specs/2026-09-29-seo-integration-design.md` (Envelope v2, TYPO3 2.0), `docs/superpowers/specs/2026-09-30-anmeldung-im-modal-design.md`
**Betrifft:** dieses Repo (`landesgartenschau/ausstello-wordpress`, im Backend eingebunden als Submodul `integrations/wordpress`); im Backend nur `.gitmodules`, `bin/worktree` und Doku. Der Vertrag unter `/einbettung/v2` bleibt unverändert.
**Ablage:** Spec und Plan liegen hier im Plugin-Repo (`docs/superpowers/`), nicht im Backend wie im Auftrag vorgesehen – das Plugin ändert nichts am Backend und hat einen eigenen Maintainer. Das Backend verweist aus `docs/integrations/wordpress-plugin.md` hierher.
**Pfade** wie `integrations/typo3/…`, `src/…` oder `bin/…` beziehen sich auf das Backend-Repo. Referenzstand TYPO3: `main` @ `e287f48` (2.0.0 plus Worktree-Testinstanz, Basic Auth, CSP-`-elem`).

## Ziel

ausstello-Termine auf einer WordPress-Seite: Liste mit Filtern, Teaser und Detailansicht mit vollständigen SEO-Daten im echten `<head>`, echte 404/503, Sitemap mit allen Terminadressen. Gerendert wird im Backend; das Plugin holt je Aufruf einen Envelope und baut ihn in die Seite ein.

Erfolg heißt: Die Browser-Tests der TYPO3-Extension (`seo.spec.ts`, `flow.spec.ts`) laufen sinngemäß gegen die WordPress-Testinstanz grün, dazu ein neuer Anmelde-Test für das Modal – ohne SEO-Plugin, mit Yoast SEO und mit Rank Math.

## Leitlinien

- **Verhalten wie die TYPO3-Extension 2.0** (`integrations/typo3`): Cache, Kopfregeln, 404/503, Routing-Schutz, Testinstanz. Abweichungen nur, wo WordPress sie erzwingt; sie stehen unten jeweils mit Grund.
- **Funktionsumfang = alles, was das Backend und die anderen Integrationen für die Ausgabe können**, unabhängig davon, wer es zuerst hatte. Neu gegenüber TYPO3 2.0.0 deshalb: Ausschluss-Vorauswahl `preset[exclude_*]` (Backend seit `2431b510`, Next.js 0.2.0) und Basic Auth zum Backend (TYPO3 `41366f3`).
- Alles, was das Backend rendert (Ausgebucht-Kennzeichnung, Icon-Sets, Farben, Anmeldung im Modal), braucht im Plugin keinen Code.

## Getroffene Entscheidungen

| # | Frage | Entscheidung | Grund |
|---|---|---|---|
| 1a | Repo | `landesgartenschau/ausstello-wordpress`, Submodul `integrations/wordpress` | wie TYPO3 |
| 1b | Vertrieb | Öffentlicher Mirror `github.com/werkraum/ausstello-wordpress`, Releases als GitHub-Release mit ZIP, Updates im WordPress-Admin über **Plugin Update Checker**. Kein wordpress.org. | Wie TYPO3/Next.js (privates GitLab, öffentlicher GitHub-Mirror). Plugin ist ohne Vertrag nutzlos; kein Review, eigener Release-Takt (Entscheidung 11.11.). |
| 2 | Blöcke | Drei Blöcke: **ausstello Liste**, **ausstello Teaser Liste**, **ausstello Detail-Seite**; dazu je ein Shortcode und ein Shortcode-Generator im Admin. Kein „Alles in einem“. | Entschieden. „Alles in einem“ entsteht über die Präfix-Einstellung (Abschnitt 4). |
| 3 | SEO-Plugins | WordPress-Kern ohne SEO-Plugin, **Yoast SEO**, **Rank Math** | verbreitetste Plugins bei Kunden |
| 4 | 404 | 404-Template des Themes (HTTP 404). Backend weg auf einer Detailadresse: normale Seite mit Hinweis statt Block, HTTP 503 + `Retry-After` | wie TYPO3 (Fehlerseite der Site); WordPress hat kein 503-Template |
| 5 | ausstello-Seiten erkennen | Automatisch beim Speichern (Blöcke/Shortcodes im Inhalt), zusätzlich Einstellung „Weitere ausstello-Seiten“ (je Seite: Liste oder Detail-Seite) | wie TYPO3 (`DatabaseDetailPlugins`, Rückfall `limitToPages`) |
| 6 | Schrägstrich, `page` | ausstello-Seiten und Detailadressen leben **ohne** Schrägstrich am Ende; übrige Seite unverändert | Backend erzeugt nur Adressen ohne Schrägstrich (`PublicUrlGenerator::join()`), auch Canonicals und Blätterlinks |
| 7 | Mindestversionen | PHP ≥ 8.2, WordPress ≥ 6.5; geprüft mit Minimum (8.2 + 6.5) und Neuestem (8.4 + aktuelles WP) | wie TYPO3 (PHP ≥ 8.2); WP 6.5 bringt Script Modules |
| – | Wortwahl | Ausgabe zeigt **Termine** (ein Vorkommen), nicht Veranstaltungen; Texte deutsch, Textdomain `ausstello` | Begriffe des Backends (Handbuch, Glossar im Auftrag) |
| – | Ausschluss-Vorauswahl | Ja, in Blöcken, Shortcodes und Generator | Backend kann es, Kunde braucht es |
| – | Basic Auth | Zugangsdaten in der Backend-Adresse wie TYPO3 (`https://user:passwort@host`) | z. B. Staging-Backends hinter Passwort |
| – | Ablage Spec/Plan | im Plugin-Repo | eigener Maintainer, keine Backend-Änderung; mit dem Backend abgestimmt |
| – | Editoren und Seitenbaukästen | Gutenberg und Shortcodes im Seiteninhalt voll; Seitenbaukästen (Elementor u. a.) über Shortcode, **ohne baukastenspezifischen Code**: Detail-SEO vollständig über die Adresse, Liste mit Regeln aus der Adresse, Seiten unter „Weitere ausstello-Seiten“ eintragen. Neue Kunden: Prüfliste vor dem Livegang. | SEO ist Verkaufsargument; Code, der einen Baukasten kennt, bricht mit dessen Updates (Abschnitt 5) |
| – | Shortcode-Attribute | Vertragsnamen (`per_page`, `tags`, `exclude_tags` …) | Redakteure nutzen den Generator mit deutschen Feldern, niemand tippt sie |
| – | Schreibweise | „ausstello“ klein, auch in den Blocknamen | wie Backend und TYPO3 |
| – | CI | `.gitlab-ci.yml` im Plugin-Repo: PHPUnit auf PHP 8.2 und 8.4, PHPStan; E2E lokal in DDEV vor jedem Release | Backend-CI sähe nur den Submodul-Zeiger, nicht die Branches und MRs des Plugins; Next.js liegt im Backend-Repo, das Plugin nicht |
| – | Präfix-Zuordnung | Präfix aus ausstello → „Seite mit Detail-Block“ (global; bis 0.1.0 von Hand einstellbar) | `/veranstaltungen/<titel>` ohne „Alles in einem“ |
| – | Generator-Verlauf | Für alle Redakteure gemeinsam; benannte Einträge bleiben, unbenannte rotieren | Verlauf und Favoriten in einer Liste |
| – | Canonical bei `noindex` (Spike, 11.11.) | Ohne SEO-Plugin `noindex` **und** Canonical wie TYPO3; mit Yoast/Rank Math nur `noindex`, kein eigener Canonical | Beide Plugins unterdrücken den Canonical auf `noindex`-Seiten bewusst (Google rät von der Kombination ab); `noindex` hält die Filterseiten in jedem Fall aus dem Index. Nicht gegen das SEO-Plugin arbeiten (11.11.) |

## 1. Vertrag (Kurzfassung)

Unverändert aus dem Auftrag, Abschnitt 3. Für das Plugin wichtig:

- `GET /einbettung/v2/liste`, `/termin/{segment}`, `/sitemap`, `/optionen`, öffentlich, serverseitig abgerufen.
- Envelope gültig nur mit `version === 2`, `status` int, `html` string, `head`/`assets` Objekt.
- Listenparameter: Besucher `filter[query|startDate|locations|tags|primary_category|secondary_category]`, `page`; Redaktion `preset[<key>][]`, `preset[<key>_conjunction]=and`, **`preset[exclude_<key>][]`**, `view=teaser`, `perPage`, `filterbar=0`, `base`.
- `exclude_<key>`: Termine mit diesen Werten fallen weg, Termine ganz ohne Wert der Art bleiben; ausgeschlossene Werte fehlen auch in der Filterleiste.
- Alle Adressen des Backends (Canonical, Blätter-/Filterlinks, Detail, Zurück, Sitemap) haben **keinen** Schrägstrich am Ende, auch wenn er in den Einstellungen steht.

## 2. Aufbau des Plugins

PHP-Namespace `Werkraum\Ausstello`, Composer-Autoload (PSR-4), keine Laufzeitabhängigkeit außer WordPress und Plugin Update Checker (mitgeliefert). Gliederung wie TYPO3:

| Bereich | Klassen (Vorschlag) | Vorlage TYPO3 |
|---|---|---|
| Client | `Envelope`, `EnvelopeClient`, `HttpFetcher` + `WpHttpFetcher`, `Cache` + `TransientCache`, `Settings` | `Classes/Client/*`, `ExtensionSettings` – nahezu 1:1 |
| Anfrage | `ListQueryBuilder`, `Segment` (Prüfung) | `ListQueryBuilder`, `PassthroughSegmentMapper::isValid` |
| Seite | `PageScanner` (findet ausstello-Elemente), `PageState` (Envelopes und Kopf dieser Anfrage), `Prefetch` (Abruf vor der Ausgabe) | `EnvelopeContext`, `EventController` |
| Kopf | `HeadRules` (Regeln, rein), `HeadTags`, `CanonicalPage`, Adapter `CoreHead`, `YoastHead`, `RankMathHead` | `EnvelopeApplier`, `HeadTags`, `CanonicalPage`, `ApplyCanonical` |
| Routing | `DetailRoutes` (Seiten → Pfade, Präfix), `Rewrite`, `SlashPolicy` | `Ausstello.yaml`, `DetailRouteGuard` |
| Ausgabe | 3 Blöcke (`block.json`, serverseitig gerendert), 3 Shortcodes, gemeinsamer `Renderer` | `EventController` |
| Admin | Einstellungsseite, Shortcode-Generator mit Verlauf, REST `ausstello/v1/optionen`, Abgleich-Hinweis | `EventFilterValueProvider` |
| Sitemap | Kern-Provider, Yoast- und Rank-Math-Anbindung, `SitemapItems` | `EventsXmlSitemapDataProvider`, `SitemapItems` |
| Update | Plugin Update Checker gegen GitHub-Releases | (TER-Workflow) |

Die rein logischen Klassen (Client, Anfrage, `HeadRules`, `HeadTags`, `CanonicalPage`, `Segment`, `SitemapItems`) kennen WordPress nicht und werden wie in TYPO3 ohne WordPress getestet.

### Einstellungen (Settings API, Seite „ausstello“)

| Einstellung | Vorgabe | Regel (wie TYPO3 `ExtensionSettings`) |
|---|---|---|
| Backend-Adresse | leer | nur Host und Port zählen, immer `https://`; optional Basic Auth, gespeichert als `https://user:passwort@host` (Sonderzeichen URL-kodiert). Formular: Adresse ohne Zugangsdaten, Benutzer und Passwort erst nach dem Haken „zusätzlich mit Benutzer und Passwort geschützt“ (Feedback nach 0.1.0: wer die Felder sieht, sucht ein Passwort, das er nicht braucht); Haken weg löscht sie, Zugangsdaten direkt in der Adresse gelten weiter (`Admin\BackendUrlField::fromForm`) |
| Zeitlimit (s) | 3 | ≤ 0 → 3 |
| Max. Cache-Lebensdauer (s) | 300 | 0 = kein Frisch-Cache |
| ~~Listen-Seite~~ | keine | Entfernt (Feedback nach 0.0.3): Der Zurück-Link nimmt den Browserverlauf, sonst die Listen-URL aus ausstello. Die Einstellung doppelte diese nur und konnte ihr widersprechen. Detail-Abrufe gehen ohne `base`; die Einstellungsseite meldet rot, wenn die Listen-URL fehlt oder auf keine Seite mit ausstello-Liste führt (`Admin\BackendCheck::listProblems`). |
| Seite mit Detail-Block | automatisch | Auswahl nur unter Seiten mit Detail-Block, genau eine gilt automatisch; eigene Zeile mit Erklärung für Nicht-Fachleute (Feedback nach 0.1.0). Abschnitt 4 |
| ~~Detail-Präfix~~ | – | Entfernt nach 0.1.0: kommt nur aus ausstello, wird angezeigt; Abschnitt 4 |
| Weitere ausstello-Seiten | keine | Seiten, deren Inhalt der Scanner nicht sieht (Seitenbaukästen mit eigenem Speicherformat wie Elementor, Bricks, Oxygen; Theme-Vorlagen), je Seite mit Art „Liste“ oder „Detail-Seite“. Baukästen, die Shortcodes in `post_content` speichern (Avada, Divi, WPBakery), findet der Scanner selbst. Beliebig viele Zeilen vor dem Speichern („Weitere Seite hinzufügen“, `assets/admin/settings.js`; ohne JavaScript eine leere Zeile je Speichern); Abschnitt 4 und 5 |

**Basic Auth** wie TYPO3 (`ExtensionSettings::backendCredentials()`): Benutzer und Passwort aus der Adresse, URL-dekodiert, gehen nur als `Authorization: Basic …` an den Server-zu-Server-Abruf. Die Basisadresse, mit der alles andere arbeitet (Cache-Schlüssel, Logs, Abgleich-Hinweis, CSP-Doku), enthält sie nie. Auf der Einstellungsseite erscheint das Passwort maskiert; ein leer gelassenes Passwortfeld behält das gespeicherte. Besucher laden Assets weiter direkt vom Backend – `/output/` und `/files/` müssen ohne Basic Auth erreichbar sein (README, wie TYPO3).

Alle drei Backend-Werte lassen sich per Konstante in `wp-config.php` festlegen (`AUSSTELLO_BACKEND_URL`, `AUSSTELLO_TIMEOUT`, `AUSSTELLO_CACHE_MAX_LIFETIME`, Namen wie bei Next.js); dann ist das Feld gesperrt. Dazu ein Knopf „Cache leeren“ und ein Hinweis auf die passenden Werte unter „Veröffentlichung → Integration“.

## 3. Client und Cache

Eins zu eins nach `EnvelopeClient` (TYPO3), mit Transients statt TYPO3-Cache:

- HTTP über `wp_remote_get`: `timeout`, `redirection => 0`, `sslverify => true`, `Accept: application/json`, User-Agent `ausstello-wordpress/2.0`, bei Basic Auth `Authorization: Basic base64(user:pass)`, keine Besucher-Header. `connect_timeout` kennt die WordPress-HTTP-API nicht direkt; in der Umsetzung über `http_api_curl` setzen oder als bekannte Abweichung dokumentieren.
- Schlüssel `sha1(url)`. Frisch `min(cache.maxAge, max. Lebensdauer)`; Reservekopie 24 h nur bei `status 200` ohne Besucher-`filter` und mit `page` leer/1; Ausfall → Reservekopie und 30 s Back-off bzw. „nicht verfügbar“ 30 s; HTTP 404/400 ohne Envelope → Not-Found 60 s und Log-Warnung; `/sitemap` und `/optionen` nur HTTP 200, Fehler 30 s, keine Reservekopie.
- **Cache leeren** ohne Aufzählen der Transients (mit Objekt-Cache nicht möglich): eine Generationsnummer steckt im Schlüssel; „Cache leeren“ erhöht sie.
- `cache.generatedAt` wird nicht gebraucht: Transients liefern nach Ablauf nichts mehr aus (kein stale-while-revalidate wie im Next-Data-Cache).
- Log über `error_log` mit Präfix `ausstello:` (nur bei `WP_DEBUG_LOG` sichtbar), dieselben Meldungen wie TYPO3.

## 4. Routing, Detailadressen und Schrägstrich

### Detailseiten

Eine **Detailseite** ist eine veröffentlichte Seite mit dem Block „ausstello Detail-Seite“ oder dem Shortcode `[ausstello_detail]`. Erkannt wird beim Speichern (`save_post`, `delete_post`, Statuswechsel): `PageScanner` durchsucht den Inhalt; ändert sich die Menge der Detailseiten oder ihr Pfad, werden die Rewrite-Regeln neu erzeugt (`flush_rewrite_rules` nur dann). Dazu kommen die Seiten aus „Weitere ausstello-Seiten“ mit Art „Detail-Seite“ (für Inhalte, die der Scanner nicht findet). Ebenso gelten als **ausstello-Seiten** (Schrägstrich, `page`/`filter`, unten) alle Seiten mit gefundenem Element und alle unter „Weitere ausstello-Seiten“.

Je Detailseite eine Regel `^<seitenpfad>/([A-Za-z0-9-]{1,200})$` → `page_id=<id>&ausstello_termin=$1`.

### Präfix-Zuordnung („Alles in einem“)

Präfix aus ausstello mit der „Seite mit Detail-Block“, z. B. `/veranstaltungen/` → Seite „Termin“: zusätzliche Regel `^veranstaltungen/([A-Za-z0-9-]{1,200})$` → diese Seite. Damit Liste auf `/veranstaltungen`, Termine unter `/veranstaltungen/<titel>`; im Backend Listen-URL `/veranstaltungen`, Detail-Präfix `/veranstaltungen/` (wie Next.js).

- **Echte Seiten gewinnen:** Gibt es unter dem Präfix eine echte Seite (`/veranstaltungen/anfahrt`), zeigt WordPress diese Seite, nicht einen Termin „anfahrt“.
- Die eigene Adresse der Detailseite ohne Segment ist ein 404 (wie TYPO3: Detail ohne Termin). Sie fehlt deshalb in der WordPress-Sitemap (Kern, Yoast, Rank Math – jeweilige Ausschluss-Möglichkeit, in der Umsetzung prüfen).
- **Präfix nur aus ausstello (Feedback nach 0.0.3, Feld entfernt nach 0.1.0):** Das Präfix muss 1:1 mit dem Detail-Pfad im Backend („Veröffentlichung → Integration“) übereinstimmen; die Detail-Links baut ohnehin allein das Backend (Domain + Detail-Pfad), ein abweichendes Präfix in WordPress erzeugte nur Adressen, auf die nichts verlinkt und deren Canonical woandershin zeigt. Deshalb gibt es in WordPress kein Feld dafür: Das Plugin liest das Präfix aus der ersten Termin-Adresse der Backend-Sitemap ab (`Routing\DetailPrefix::detect`, alles vor dem letzten Segment) und speichert es in `ausstello_detected_prefix` (`Routing\PrefixSync`: beim Aufruf der Einstellungen und stündlich per WP-Cron, damit nach dem ersten veröffentlichten Termin oder einem geänderten Pfad keine Detailseite lange 404 ist). Ohne Termine oder ohne Backend bleibt der letzte Wert. Kein neuer Backend-Endpunkt: Das Plugin soll mit jedem Backend-Stand laufen.
- **Andere Domain:** Baut das Backend die Links für eine andere Domain (Staging gegen das Live-Backend, `www`), gilt der Pfad trotzdem; die Einstellungsseite meldet die Domain nur. Einen Unterordner der WordPress-Adresse zieht `detect` nur bei gleicher Domain ab.
- **Seite mit Detail-Block:** Option `ausstello_prefix_mapping` (Name historisch) enthält nur noch `pageId`; gewählt, sonst die einzige Detailseite; eine gewählte Seite ohne Detail-Block zählt nicht. Ist das Präfix selbst der Pfad einer Detailseite, braucht es keine eigene Regel (`DetailPrefix::resolve`). Ein früher von Hand eingetragenes `prefix` wird ignoriert und fällt beim nächsten Speichern weg; die Rewrite-Regeln folgen über ihre Signatur von selbst.
- **Mögliche Erweiterung:** Das Backend könnte `remoteDetailPrefixUrl` direkt ausgeben (dann auch ohne veröffentlichte Termine und unabhängig vom Sitemap-Format); der Sitemap-Abgleich bliebe Rückfall für ältere Backends.
- **Abgleich:** Die Einstellungsseite meldet rot, oben und am Feld „Seite mit Detail-Block“ (`Admin\BackendCheck::problems`): Termin-Adressen auf einer anderen Domain (nur Hinweis, Pfad gilt); Präfix noch nicht ermittelt; keine oder keine gewählte Detail-Seite; Präfix `/` (Termine direkt unter der Domain, nicht unterstützt).

### Schrägstrich am Ende (Entscheidung 6)

Für ausstello-Seiten (gefunden oder unter „Weitere ausstello-Seiten“) und für alle Detailadressen:

- Adresse ohne Schrägstrich → 200, keine Weiterleitung. Mit Schrägstrich → 301 auf die Adresse ohne (Query-String bleibt).
- `redirect_canonical` ist dort aus. WordPress' eigene Links auf diese Seiten (`get_permalink`, Menüs) werden ohne Schrägstrich ausgegeben, damit interne Links nicht weiterleiten.
- Übrige Seiten der Installation bleiben, wie sie sind.

### `page` und `filter`

- Auf ausstello-Seiten sieht WordPress die Query-Var `page` nicht (sonst Weiterleitung `/x/2/`, Entfernen oder 404 bei `page` > Anzahl `<!--nextpage-->`). Das Plugin liest `page` und `filter` roh aus `$_GET`.
- Im Test belegen: `?page=2` und `?filter[tags][]=1` ohne Weiterleitung, 200, richtiger Inhalt.
- `filter` ist keine WordPress-Query-Var; bekannte Kollisionen mit verbreiteten Plugins in der Umsetzung prüfen und in der README nennen.

## 5. Ablauf je Aufruf

Problem (Auftrag 5.1): Blöcke rendern in `the_content`, also **nach** `wp_head` und Statuscode. Deshalb:

1. **Action `wp`, Priorität 20** (nach der Schrägstrich-Regel auf `wp` 19; nicht erst `template_redirect`, weil Rank Math auf `wp` 25 Titel und Canonical festlegt). Was auf der Seite steht, kommt aus zwei Quellen:
   - **Die Adresse (Detail):** Hat die Rewrite-Regel ein Segment geliefert (Query-Var `ausstello_termin`), ist das ein Detail-Aufruf – unabhängig davon, womit die Seite gebaut ist. Der Detail-Envelope hängt nur vom Segment ab (der Block hat keine Einstellungen), also wird er hier immer geholt.
   - **Der Inhalt (Liste, Teaser):** `PageScanner` sucht in `post_content` – `parse_blocks()` rekursiv inkl. wiederverwendbarer Blöcke (`core/block`) und Muster, Shortcodes per Regex. Für jedes Element baut `ListQueryBuilder` die Anfrage und `EnvelopeClient` holt den Envelope.
   `PageState` merkt sich jeden Envelope unter einem Schlüssel aus Elementtyp und Anfrage.
2. **Status festlegen** (Reihenfolge wie `EventController::detailAction`), gilt für jeden Detail-Aufruf, auch in Seitenbaukästen:
   1. Segment fehlt (Detailseite ohne Termin aufgerufen) oder verletzt `^[A-Za-z0-9-]{1,200}\z` → 404 ohne Backend-Abruf.
   2. Backend nicht verfügbar → 503 + `Retry-After: 30`.
   3. Envelope-Status 404 → 404.
   404 heißt: `$wp_query->set_404()`, `status_header(404)`, Theme-Template `404.php`.
3. **Kopf:** `HeadRules` führt die Envelopes der Seite zusammen (Abschnitt 6); der Adapter für Kern/Yoast/Rank Math setzt das Ergebnis.
4. **Assets:** CSS per `wp_enqueue_style('ausstello-css-<md5(url)>')`, `inlineCss` einmal per `wp_add_inline_style` am ersten ausstello-Stylesheet; JS per `wp_enqueue_script_module('ausstello-js-<md5(src)>', $src)` (Typ `module`, auch wenn `type` fehlt). Teaser und Liste laden jede Datei nur einmal.
5. **Rendern:** Block/Shortcode holt den Envelope aus `PageState` und gibt `html` unverändert aus. Zweites Detail-Element auf der Seite gibt nichts aus (nur ein `h1`).
6. **Rückfall:** Findet der Scanner eine Liste oder einen Teaser nicht (Seitenbaukasten), holt der Renderer den Envelope beim Rendern selbst. HTML kommt vollständig; CSS und JS werden spät eingereiht und von WordPress am Seitenende ausgegeben (kurzes ungestyltes Aufblitzen möglich).

Liste mit Backend weg: `<div class="ausstello"><p class="ausstello-unavailable">Termine derzeit nicht verfügbar.</p></div>`, Status 200. Liste mit Envelope-Status 404: HTML trotzdem ausgeben, Warnung „backendUrl prüfen“ ins Log.

### Seitenbaukästen (Elementor, Divi, …)

Grundsatz: **Das Plugin kennt keinen Seitenbaukasten.** Es verlässt sich nur auf zwei Dinge, die es selbst in der Hand hat – die eigene Rewrite-Regel und die eigene Shortcode-Funktion, die jeder Baukasten über WordPress aufrufen muss, damit Shortcodes bei ihm überhaupt funktionieren. Baukästen speichern ihren Inhalt woanders (Elementor in `_elementor_data`); das Plugin liest diese Formate nie, also können deren Updates nichts brechen.

| Teil | Gutenberg / klassisch | Seitenbaukasten (Shortcode) |
|---|---|---|
| Detail: Titel, Description, OG, JSON-LD, Canonical, Robots, 404, 503 | vollständig | **vollständig** (aus der Adresse) |
| Detail: Seite als Detailseite erkennen | automatisch | Eintrag „Weitere ausstello-Seiten“, Art „Detail-Seite“ |
| Liste: Schrägstrich, `page`/`filter` ohne Weiterleitung | automatisch | Eintrag „Weitere ausstello-Seiten“, Art „Liste“ |
| Liste: Kopf | alle Regeln aus dem Envelope | **Regeln aus der Adresse:** `filter` gesetzt → `noindex,follow`, Canonical = Seite; `page` 2–10000 → Canonical mit `page=N`, Titel „– Seite N“ |
| Liste: `rel=prev/next`, `noindex` für Seiten jenseits der letzten | ja | nein (Google wertet `prev/next` seit 2019 nicht mehr aus) |
| Assets | im `<head>` | am Seitenende (Punkt 6) |
| Teaser | vollständig (hat keinen Kopf) | vollständig |

Kein baukastenspezifischer Code, auch nicht auf Kundenwunsch – stattdessen eine **Prüfliste vor dem Livegang** in der README: Detail-Adresse hat Termintitel, Canonical auf die Termin-Adresse des Backends (ein Termin, eine Hauptadresse) und JSON-LD; unbekannter Termin ist 404; `?filter[query]=a` auf der Liste ist `noindex`; `?page=2` ohne Weiterleitung; Seiten unter „Weitere ausstello-Seiten“ eingetragen. Greyd ist kein Seitenbaukasten: es nutzt den nativen Block-Editor, dort gelten die Blöcke wie überall (11.11.).

## 6. Kopf

Regeln wie TYPO3 (`EnvelopeApplier`, `ApplyCanonical`), als reine Klasse `HeadRules` getestet:

- **Titel:** `title` (sonst Seitentitel) + ` – ` + `titleSuffix`, nur wenn eins von beiden da ist.
- **Meta** (`description`, `robots`, `meta[]`): erster Wert je Schlüssel ersetzt den der Seite/des SEO-Plugins, weitere ergänzen (mehrere `og:image`).
- **Robots nur verschärfen:** ohne `noindex`/`nofollow` ignoriert.
- **Links und JSON-LD** nur vom ersten Envelope, JSON-LD mit `JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE`.
- **Canonical:** Envelope-Canonical gewinnt; ein Envelope ohne Canonical (Teaser) löscht keinen, egal in welcher Reihenfolge. Liste ohne Filter und ohne Envelope-Canonical: Canonical der Seite + `page=N` für 2–10000 (`CanonicalPage`). Gefilterte Liste: Canonical der ungefilterten Liste aus dem Envelope, `noindex,follow`. Mit Yoast oder Rank Math entfällt der Canonical auf `noindex`-Seiten, weil das SEO-Plugin ihn unterdrückt; das Plugin gibt dann keinen eigenen aus (`docs/spike-wordpress-mechanik.md`, Abschnitt 5).

**Adapter** – jeder sorgt dafür, dass jeder Tag genau einmal im Kopf steht:

| | Titel | Description, Open Graph, Twitter | Robots | Canonical | Links, JSON-LD |
|---|---|---|---|---|---|
| Kern | `pre_get_document_title` / `document_title_parts` | selbst in `wp_head` | `wp_robots` | `get_canonical_url` | `wp_head` |
| Yoast | Werte in Yoasts Presentation (`wpseo_frontend_presentation`, dazu `wpseo_robots_array` für den Weg über `wp_robots`), damit Yoasts Schema-Graph denselben Titel, Canonical und Permalink nutzt; eigene Tags nur für Schlüssel, die Yoast nicht ausgibt (z. B. `og:image:alt`) | ebenso | ebenso | ebenso | `wp_head` (JSON-LD als eigener Block neben Yoasts Graph) |
| Rank Math | `rank_math/frontend/title` | `rank_math/frontend/description`, `rank_math/opengraph/{facebook\|twitter}/*` (ausgegebene Schlüssel werden vermerkt, der Rest kommt selbst), Bilder über `…/add_images` statt der Seitenbilder | `rank_math/frontend/robots` | `rank_math/frontend/canonical` | `wp_head` |

**Titel mit SEO-Plugin:** In dessen Titel ersetzt das Plugin den Seitennamen (als ganzes Wort) bzw. Yoasts `%%title%%` durch den Titel aus dem Envelope; Trennzeichen und Name der Website bleiben wie eingestellt. Ein eigener SEO-Titel ohne den Seitennamen wird ganz durch den Envelope-Titel ersetzt. Rank Math legt Titel und Canonical schon auf `wp` (Priorität 25) fest, deshalb läuft der Vorababruf auf `wp` 20 (Abschnitt 5).

Die Filternamen sind der Stand der Planung; der Umsetzungsplan prüft sie gegen die aktuellen Versionen, die E2E-Tests (keine doppelten Tags) sichern sie ab. Gibt es ein SEO-Plugin außer Yoast/Rank Math, greift der Kern-Adapter; doppelte Tags sind dann möglich (README).

## 7. Blöcke, Shortcodes und Generator

### Blöcke

Kategorie „ausstello“, serverseitig gerendert (`render_callback`), Einstellungen in der Seitenleiste, Vorschau im Editor über `ServerSideRender`.

| Block | Slug | Einstellungen |
|---|---|---|
| ausstello Liste | `ausstello/liste` | Termine pro Seite (10–50, Vorgabe 10 wie TYPO3), Filterleiste ausblenden, Vorauswahl |
| ausstello Teaser Liste | `ausstello/teaser` | Anzahl (1–24, Vorgabe 3), Vorauswahl |
| ausstello Detail-Seite | `ausstello/detail` | keine |

**Vorauswahl** je Art (Orte, Tags, Hauptkategorien, Nebenkategorien): Mehrfachauswahl „nur diese“, Schalter „alle müssen zutreffen“, Mehrfachauswahl „ausschließen“. Werte über den REST-Endpunkt `ausstello/v1/optionen` (serverseitig von `/optionen`, gecacht, nur für Nutzer mit `edit_posts`). Orte mit `areaOf` eingerückt unter ihrem Bereich.

Teaser ignoriert Besucherparameter vollständig (nur Vorauswahl, Seite 1). Liste schickt `base` = aktueller Pfad (ohne Schrägstrich) mit – wie TYPO3 ohne `listPid`.

Editor-JavaScript mit `@wordpress/scripts`; der Build (`build/`) wird nicht eingecheckt, sondern in der Testinstanz und im Release-Workflow erzeugt.

### Shortcodes

`[ausstello_liste]`, `[ausstello_teaser]`, `[ausstello_detail]` mit denselben Einstellungen und demselben Renderer wie die Blöcke. Attributnamen (Vorschlag, nah am Vertrag, damit nichts übersetzt werden muss):

```
[ausstello_liste per_page="10" filterbar="0" tags="3,7" tags_conjunction="and" exclude_primary_category="1"]
[ausstello_teaser per_page="3" locations="2"]
[ausstello_detail]
```

Schlüssel: `per_page`, `filterbar`, `locations`, `tags`, `primary_category`, `secondary_category`, je `<key>_conjunction="and"` und `exclude_<key>`. Unbekannte Attribute und Werte, die keine Id-Liste sind, werden verworfen.

### Shortcode-Generator

Admin-Seite „ausstello → Shortcodes“ (für Nutzer mit `edit_pages`):

- Formular wie die Block-Seitenleiste: Art (Liste/Teaser/Detail), Anzahl, Filterleiste, Vorauswahl inkl. „ausschließen“. Erzeugt wird beim Absenden auf dem Server, mit derselben Logik wie bei den Blöcken; „Ins Formular“ lädt einen Verlaufseintrag zum Abwandeln.
- Menü: „ausstello“ oben in der Seitenleiste mit „Shortcodes“ (Recht `edit_pages`) und „Einstellungen“ (`manage_options`).
- Darunter der fertige Shortcode mit „Kopieren“. Jeder erzeugte Shortcode landet im Verlauf.
- **Verlauf** (eine Option je Seite, gemeinsam für alle): Shortcode, Datum, Nutzer, optionaler Name. Einträge lassen sich kopieren, benennen und einzeln löschen. Unbenannte rotieren nach den letzten 30 heraus; **benannte bleiben**, bis sie jemand löscht (Favoriten). Gleicher Shortcode ein zweites Mal → kein neuer Eintrag, sondern nach oben.

## 8. Sitemap

- Kern: eigener Provider (`wp_sitemaps_add_provider`) mit den Einträgen aus `/einbettung/v2/sitemap`.
- Yoast und Rank Math ersetzen die Kern-Sitemaps: dort eine eigene Sub-Sitemap einhängen (Mechanismus im Plan prüfen).
- `SitemapItems` wie TYPO3: `loc` nur `http(s)`, `lastmod` ISO 8601 parsen, sonst Abrufzeit.
- Mehrere Dateien, so viele Einträge je Datei wie das jeweilige System vorgibt (Kern 2000, Yoast 1000 über `wpseo_sitemap_entries_per_page`, Rank Math nach Einstellung); Yoast/Rank Math: `ausstello-sitemap.xml`, `ausstello-sitemap2.xml` …, Kern: `wp-sitemap-ausstello-1.xml` ….
- Detailseiten ohne Liste/Teaser (ohne Termin ein 404) fehlen in allen drei Sitemaps.
- Rank Math cacht Sitemaps und leert sie nur bei Änderungen in WordPress; für die ausstello-Sitemap und den Index ist sein Cache aus (die Termine ändern sich im Backend). Es gilt der eigene Cache (höchstens die eingestellte Lebensdauer). Yoasts Sitemap-Cache ist von Haus aus aus.

## 9. CSP, Datenschutz, Seitencache

- WordPress hat keine CSP. README nennt die Quellen: Backend-Host in `script-src`, `style-src`, `img-src`, `font-src`, `connect-src` (Anmeldung, Ausgebucht-Status) – und in `script-src-elem`/`style-src-elem`, falls die Seite diese setzt (sie überstimmen `script-src`/`style-src`, TYPO3 `294f10e`); `'unsafe-inline'` oder Nonce für `inlineCss` und `style=""`; `img-src data:`. Ein Filter `ausstello_csp_nonce` erlaubt, den Nonce eines CSP-Plugins an den Inline-Style zu hängen (wie `nonce` bei Next.js).
- Hinweis auf Datenschutzerklärung und Consent-Banner wie in der Next.js-README.
- Seitencache-Plugins: Detailseiten dürfen gecacht werden (höchstens Cache-Lebensdauer), Listen hängen am Query-String; README gibt Hinweise. `X-Robots-Tag` des Backends erreicht Besucher nie (keine Header-Weitergabe).

## 10. Vertrieb und Updates

- Lizenz GPL-2.0-or-later (wie TYPO3), Plugin-Header mit `Update URI: https://github.com/werkraum/ausstello-wordpress`, damit WordPress nicht bei wordpress.org nach Updates sucht.
- **Plugin Update Checker** (YahnisElsts, MIT) liest die GitHub-Releases des öffentlichen Mirrors.
- Mirror GitLab → GitHub einrichten (GitLab-Push-Mirror; Rechte in der GitHub-Organisation `werkraum` nötig – Team).
- Release: Tag `x.y.z` → GitHub Action prüft Version im Plugin-Header, baut Editor-JS, packt ein ZIP ohne `.ddev`, `.instance`, Tests und Doku (wie TYPO3 `ExcludeFromPackaging.php`), hängt es ans Release.
- Pipeline kommt nach Version 1, ist aber Teil dieses Tickets.

## 11. Testinstanz und Tests

### Testinstanz (`integrations/wordpress/.ddev`, `.instance`)

- DDEV-Projekt `ausstello-wp-plugin`, Typ `wordpress`, Docroot `.instance/public`, PHP 8.3, MariaDB 10.11, Node 22 (Node 20 ist seit April 2026 ohne Support; `@wordpress/scripts` ab 36.1 verlangt 22, Entscheidung 11.11.).
- `docker-compose.ausstello.yaml` wie Next.js: `external_links` und Backend-Adresse über `AUSSTELLO_BACKEND_HOST` (Vorgabe `ausstello.de.ddev.site`), damit `bin/worktree` sie umbiegen kann.
- `post-start` → `.ddev/commands/web/setup` (idempotent, `-f` erzwingt): WP-CLI installiert WordPress (Login `werkraum` / `Werkraum123!` wie TYPO3), verlinkt und aktiviert das Plugin, Permalinks „Beitragsname“ (`/%postname%/` – bewusst mit Schrägstrich, damit Entscheidung 6 getestet wird), Backend-Adresse, Zeitlimit 3, Cache 60, baut Editor-JS.
- `ddev seed` legt die Seiten an (nach TYPO3 `SeedCommand`, ohne „Alles in einem“):

  | Seite | Inhalt |
  |---|---|
  | `/` | Teaser Liste (3) |
  | `/veranstaltungen` | Liste (10) |
  | `/veranstaltungen/detail` | **zwei** Detail-Seite-Blöcke (ein Termin, ein `h1`) |
  | `/themen/kinder` | Liste und Teaser Liste mit Vorauswahl Nebenkategorie „Für Familien“ aus `/optionen` (die Entwicklungsdaten des Backends haben keine Tags) |
  | `/themen/ohne-kinder` | Liste, die dieselbe Nebenkategorie ausschließt (`exclude_secondary_category`) |
  | `/veranstaltungen/anfahrt` | normale Unterseite (prüft „echte Seite gewinnt“) |
  | `/klassisch` | Shortcodes `[ausstello_liste]` und `[ausstello_teaser]` im klassischen Inhalt |
  | `/baukasten` und `/baukasten-termin` | Liste bzw. Detail-Seite **außerhalb** von `post_content` gerendert (ein Must-use-Plugin der Testinstanz ruft die Shortcodes per `do_shortcode` im Seiten-Template auf, wie es ein Baukasten tut); beide unter „Weitere ausstello-Seiten“ eingetragen. Simuliert jeden Seitenbaukasten, ohne einen zu installieren. |
  | `/impressum` | normale Seite |

  Präfix-Zuordnung `/veranstaltungen/` → `/veranstaltungen/detail`: `/veranstaltungen/<termin>` ist die Hauptform der Detailadressen (Canonical, Links, Sitemap), `/veranstaltungen/detail/<termin>` zeigt denselben Termin. Prüft, dass `/veranstaltungen/<slug>` den Termin zeigt und `/veranstaltungen/anfahrt` die echte Unterseite bleibt.
- `ddev seo none|yoast|rankmath` schaltet das SEO-Plugin um (installiert per WP-CLI).
- Backend-Ziel: `ddev console backend:integration:target https://ausstello-wp-plugin.ddev.site /veranstaltungen /veranstaltungen/` (Hauptform über das Präfix).

### Unit-Tests (PHPUnit + Brain Monkey)

Die TYPO3-Fälle portieren (`integrations/typo3/Tests/Unit/`, rund 85, Stand `e287f48`): Client/Cache (17), Einstellungen und Basic Auth (Zugangsdaten nur im Abruf, nie in Basisadresse, Cache-Schlüssel oder Log; URL-dekodiert), `ListQueryBuilder` (+ `exclude_*`), Segment (inkl. `"abc\n"`, `Rosengärten`, `a_b`, 201 Zeichen), `HeadRules`/`HeadTags` (Titel, Meta, Robots, Canonical mit Teaser davor/danach, JSON-LD kann `</script>` nicht schließen), `CanonicalPage` (2–10000, führende Nullen), `SitemapItems`. Neu: Shortcode-Attribute, Generator-Verlauf (Rotation, benannte bleiben, Duplikat nach oben), `PageScanner` (verschachtelte und wiederverwendbare Blöcke, Shortcodes), `DetailRoutes` (Regeln, Präfix, echte Seite gewinnt).

### Browser-Tests (Playwright, `.instance/e2e`)

- **SEO** (`seo.spec.ts` portiert): Detail mit `<title>` = h1, Canonical = aufgerufene Adresse ohne Redirect, `og:title`, kein `noindex`, JSON-LD `Event` mit `url`; unbekannter Slug → 404; `/impressum/foo`, `/foo`, `/themen/kinder/foo` → 404; zwei Detail-Blöcke → ein `h1`; `?filter[query]=a` → `noindex`, Canonical `/veranstaltungen` (mit Yoast/Rank Math: kein Canonical); `?page=2` → Canonical mit `page=2`, `rel=prev`, kein Redirect; kein `X-Robots-Tag`; Sitemap mit `…/veranstaltungen/<termin>`; Teaser + Liste → Stylesheet einmal; keine doppelten Title-/Canonical-/Description-/`og:*`-Tags.
- **Neu für WordPress:** `/veranstaltungen/` → 301 auf `/veranstaltungen`; Präfix-Adresse 200; `/klassisch` mit Kopf und Assets; Ausschluss-Seite zeigt die ausgeschlossene Nebenkategorie nicht in der Filterleiste; **Baukasten:** `/baukasten-termin/<slug>` mit Termintitel, Canonical, JSON-LD, unbekannter Slug 404; `/baukasten?filter[query]=a` `noindex`; `/baukasten?page=2` ohne Weiterleitung, Canonical mit `page=2` (das ist die Prüfliste aus Abschnitt 5 als Test).
- **Ablauf** (`flow.spec.ts` portiert): Tag-Chip filtert, Weiter blättert, Detail, Lightbox, mobiles Filtermodal, keine Konsolenfehler, Filterfelder in ihrer Spalte.
- **Anmeldung** (neu, nicht von TYPO3 kopiert – die Vorlage prüft noch `<ausstello-anmeldung>`): Button öffnet Modal, Formular lädt, Absenden zeigt Erfolg; überspringen ohne Termin mit Anmeldung.
- Die SEO-Tests laufen dreimal: ohne SEO-Plugin, mit Yoast, mit Rank Math.
- Minimum (PHP 8.2 + WP 6.5): vor jedem Release ein Lauf gegen eine so aufgesetzte Instanz (`ddev setup -f --min`, Umsetzung im Plan).

## 12. Änderungen im Backend-Repo

- `.gitmodules` + Submodul `integrations/wordpress` (schon vorbereitet, nicht committet).
- `bin/worktree integrations` kennt `wordpress` (`typo3|nextjs|wordpress|all`), setzt `backend:integration:target` passend.
- `readme.md` (Doku-Liste, Integrationen), `CLAUDE.md` (Architektur: `integrations/wordpress`), `docs/integrations/wordpress-plugin.md` verweist auf diese Spec im Plugin-Repo.
- Der Submodul-Zeiger muss nicht jedem Plugin-Commit folgen (TYPO3 steht im Backend auch hinter `main`); nachziehen bei Bedarf, etwa nach einem Release, per kleinem MR ans Backend-Team.
- Keine Änderung an `src/`.

## Offene Punkte

1. **GitHub-Mirror** anlegen (Team, Rechte in `werkraum`).
