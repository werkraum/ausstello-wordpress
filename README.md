# ausstello für WordPress

Termine aus ausstello auf der eigenen WordPress-Seite: Liste mit Filtern, Teaser und Detailseite.
Gerendert wird im ausstello-Backend; das Plugin holt je Seitenaufruf das fertige HTML samt SEO-Daten
(`/einbettung/v2`) und trägt Titel, Canonical, Meta-Tags, JSON-LD und die Assets in den echten
Seitenkopf ein – ohne SEO-Plugin, mit Yoast SEO oder mit Rank Math.

## Voraussetzungen

PHP 8.2 oder neuer, WordPress 6.5 oder neuer. Getestet mit PHP 8.2 + WordPress 6.5 (Minimum) und
PHP 8.3 + der aktuellen WordPress-Version. Permalinks mit „Beitragsname“ oder einer anderen
sprechenden Struktur (nicht „Einfach“).

## Installation

1. `ausstello.zip` aus den Releases unter https://github.com/werkraum/ausstello-wordpress/releases
   laden (das ZIP am Release, nicht „Source code“ – nur das ZIP enthält `vendor/` und das
   Editor-JavaScript).
2. In WordPress unter **Plugins → Installieren → Plugin hochladen** hochladen und aktivieren.
3. Unter **ausstello → Einstellungen** die Backend-Adresse eintragen (siehe unten).

## Updates

Neue Versionen erscheinen im WordPress-Admin wie bei Plugins aus wordpress.org (Plugin Update
Checker liest die GitHub-Releases). Ein Release ohne angehängtes `ausstello.zip` wird nie als
Update angeboten. Ist GitHub nicht erreichbar, prüft WordPress später erneut; die Seite bleibt
unberührt.

## Einstellungen

**ausstello → Einstellungen** (Administratoren):

- **Backend-Adresse** – z. B. `https://mein.ausstello.de`. Nur Host und Port zählen.
  - Steht das Backend hinter HTTP Basic Auth (z. B. Staging), den Haken „Das Backend ist zusätzlich
    mit Benutzer und Passwort geschützt“ setzen; erst dann erscheinen die Felder **Benutzer** und
    **Passwort**. Haken entfernen löscht die Zugangsdaten. Eine Adresse mit Zugangsdaten
    (`https://benutzer:passwort@host`) geht weiterhin auch direkt ins Adressfeld. Das Passwort
    wird nie angezeigt; ein leer gelassenes Feld behält das gespeicherte. Die Zugangsdaten gehen
    nur beim Abruf durch WordPress mit und erscheinen nie in Seiten, Asset-Adressen, Logs oder
    Cache-Schlüsseln. Besucher laden Stylesheets, Skripte und Bilder aber weiterhin direkt vom
    Backend – `/output/` und `/files/` müssen deshalb ohne Basic Auth erreichbar sein.
- **Zeitlimit** – so lange wartet die Seite höchstens auf das Backend (Vorgabe 3 Sekunden).
- **Max. Cache-Lebensdauer** – höchstens so lange wird eine Antwort gehalten (Vorgabe 300
  Sekunden, 0 = immer frisch). „Cache leeren“ auf derselben Seite holt alles neu.
- **Seite mit Detail-Block** – die Seite, die einzelne Termine anzeigt. Zur Auswahl stehen nur
  Seiten mit dem Block „ausstello Detail-Seite“ (oder `[ausstello_detail]`); gibt es genau eine,
  gilt sie automatisch. Siehe „Detailadressen“.
- **Weitere ausstello-Seiten** – nur für Blöcke und Shortcodes außerhalb des normalen
  Seiteninhalts (Elementor, Bricks, Oxygen, Theme-Vorlagen), siehe unten. „Weitere Seite
  hinzufügen“ legt beliebig viele Zeilen an, gespeichert wird alles auf einmal.
- **Editor-Vorschau im ausstello-Design** – Vorschau im Block-Editor mit Stylesheet, Farben
  und Skript des Backends (Vorgabe an): sie sieht aus wie die Seite, lässt sich aber nicht
  bedienen. Ausschalten, falls eine Änderung im Backend die Vorschau stört.

Backend-Adresse, Zeitlimit und Cache-Lebensdauer lassen sich in `wp-config.php` festlegen
(`AUSSTELLO_BACKEND_URL`, `AUSSTELLO_TIMEOUT`, `AUSSTELLO_CACHE_MAX_LIFETIME`); die Felder sind dann
gesperrt.

### Abstimmung mit dem Backend

Im ausstello-Backend unter **Veröffentlichung → Integration** müssen **Domain**, **Listen-URL**
und **Detail-Präfix** genau zur WordPress-Seite passen – daraus baut das Backend alle Links,
Canonicals und die Sitemap. Den Detail-Pfad übernimmt das Plugin von dort (siehe
„Detailadressen“). Die Einstellungsseite zeigt die Werte an und meldet rot, was nicht passt:
andere Domain (auf Staging normal), Detail-Pfad noch nicht ermittelbar, keine Seite mit
Detail-Block, Listen-URL fehlt oder führt auf keine Seite mit ausstello-Liste.

Der „zurück“-Link im Termin nimmt den Browserverlauf, wenn es einen gibt. Wird ein Termin direkt
aufgerufen (Suchmaschine, geteilter Link), führt er auf die **Listen-URL** aus ausstello; eine
eigene Einstellung dafür hat das Plugin nicht.

## Einbindung

Drei Blöcke in der Kategorie „ausstello“:

| Block | Einstellungen |
|---|---|
| ausstello Liste | Termine pro Seite (10–50), Filterleiste ausblenden, Vorauswahl |
| ausstello Teaser Liste | Anzahl (1–24), Vorauswahl |
| ausstello Detail-Seite | keine – zeigt den Termin aus der Adresse |

**Vorauswahl** je Art (Orte, Tags, Haupt- und Nebenkategorien): „nur diese“, „alle müssen
zutreffen“ und „ausschließen“. Ausgeschlossene Werte fehlen auch in der Filterleiste.

Für den klassischen Editor und Seitenbaukästen gibt es dieselben Elemente als Shortcodes. Fertige
Shortcodes erzeugt **ausstello → Shortcodes** (für alle, die Seiten bearbeiten dürfen) mit einem
gemeinsamen Verlauf; benannte Einträge bleiben, bis jemand sie löscht.

```
[ausstello_liste per_page="20" filterbar="0" tags="3,7" tags_conjunction="and" exclude_primary_category="1"]
[ausstello_teaser per_page="3" locations="2"]
[ausstello_detail]
```

### Detailadressen

Termine stehen unter `/<detailseite>/<termin>`, also unter der Seite mit dem Block „ausstello
Detail-Seite“ (z. B. `/veranstaltungen/detail/<termin>`). Mit einem **Detail-Präfix** aus ausstello
gehen sie auch kürzer: Präfix `/veranstaltungen/` mit der Detail-Seite „Termin“ → `/veranstaltungen/<termin>`,
die Liste kann dabei auf `/veranstaltungen` liegen. Im Backend dann Listen-URL `/veranstaltungen`
und Detail-Präfix `/veranstaltungen/`.

Das Präfix gibt es nur in ausstello (Detail-Pfad unter „Veröffentlichung → Integration“); in
WordPress lässt es sich nicht eintragen, damit es nie abweicht. Das Plugin liest es aus den
Termin-Adressen der Backend-Sitemap ab – bei jedem Aufruf der Einstellungen und stündlich
(WP-Cron) – und merkt sich den letzten Wert. Das gilt auch, wenn ausstello die Links für eine
andere Domain baut (Staging gegen das Live-Backend); die Einstellungsseite weist dann darauf hin.
Die Detail-Seite dazu wählt man unter „Seite mit Detail-Block“; gibt es nur eine, gilt sie
automatisch. Ohne veröffentlichte Termine gibt es noch kein Präfix (und keine Detail-Links).

- Echte Seiten gewinnen: `/veranstaltungen/anfahrt` bleibt die Unterseite „Anfahrt“.
- Unbekannte Termine sind ein echter 404 (Theme-Vorlage `404.php`). Die Detail-Seite ohne Termin
  ebenso; sie steht deshalb in keiner Sitemap.
- Ist das Backend nicht erreichbar, antwortet eine Detailadresse mit 503 und `Retry-After`;
  Listen zeigen „Termine derzeit nicht verfügbar.“

## SEO

- **Ohne SEO-Plugin** setzt das Plugin Titel, Description, Open Graph, Twitter, Robots, Canonical,
  `rel=prev/next` und JSON-LD selbst.
- **Yoast SEO** und **Rank Math**: Das Plugin übergibt die Werte an das SEO-Plugin, das sie ausgibt
  (auch in dessen Schema-Graph); was es nicht ausgibt (z. B. `og:image:alt`, `rel=prev/next`,
  das `Event`-JSON-LD), ergänzt das Plugin. Jeder Tag steht genau einmal im Kopf.
- Der Seitentitel folgt der Titelvorlage des SEO-Plugins; der Seitenname wird durch den
  Termintitel ersetzt.
- Gefilterte Listen sind `noindex,follow`. Ohne SEO-Plugin zeigt ihr Canonical auf die
  ungefilterte Liste; Yoast und Rank Math geben auf `noindex`-Seiten bewusst keinen Canonical aus,
  das Plugin auch nicht. Ab Seite 2 ist der Canonical die Seite selbst (`?page=N`).
- Robots aus dem Backend verschärfen nur (`noindex`, `nofollow`), nie umgekehrt.
- Andere SEO-Plugins: Es greift die Ausgabe ohne SEO-Plugin; doppelte Tags sind dann möglich.

## Sitemap

Alle Termin-Adressen kommen in die Sitemap: ohne SEO-Plugin als `wp-sitemap-ausstello-1.xml` …
im Index `/wp-sitemap.xml`, mit Yoast oder Rank Math als `ausstello-sitemap.xml` … im jeweiligen
Index, aufgeteilt nach deren Einträgen je Datei. Detailseiten ohne Termin fehlen in allen.

## Auswirkungen auf die Seite

- **Schrägstrich:** Seiten mit ausstello-Elementen und alle Detailadressen leben ohne Schrägstrich
  am Ende (`/veranstaltungen`); mit Schrägstrich leitet das Plugin per 301 um, Query-String bleibt.
  WordPress' eigene Links auf diese Seiten (Menüs, `get_permalink`) kommen ohne Schrägstrich. Alle
  übrigen Seiten bleiben, wie sie sind.
- **`page` und `filter`:** Auf ausstello-Seiten sieht WordPress den Parameter `page` nicht (es
  würde sonst auf `/seite/2/` umleiten oder einen 404 liefern); `redirect_canonical` ist dort aus.
  Besucherparameter `filter[...]` und `page` gehen unverändert ans Backend, andere nicht.
  `filter` ist keine WordPress-Abfragevariable; WooCommerce nutzt `filter_<attribut>` und
  kollidiert nicht. Ein Plugin, das selbst `filter[...]` auswertet, würde auf ausstello-Seiten
  mitreagieren.
- **Assets:** Stylesheet und Skripte kommen vom Backend, je Seite nur einmal, auch bei Teaser und
  Liste zusammen.
- **Seitencache** (WP Rocket, W3 Total Cache …): Detailseiten dürfen gecacht werden, höchstens so
  lange wie die Cache-Lebensdauer des Plugins. Listen hängen am Query-String (`filter`, `page`);
  Caches, die Query-Strings ignorieren, zeigen sonst allen Besuchern dieselbe gefilterte Liste.
  404 und 503 schickt das Plugin mit `no-cache`. Das `X-Robots-Tag` des Backends erreicht
  Besucher nie.

## Datenschutz und CSP

Besucher laden Stylesheets, Skripte, Bilder und Schriften direkt vom ausstello-Backend und schicken
Anmeldungen dorthin. Die Einbindung gehört in die Datenschutzerklärung – und in den Text eines
Cookie- oder Consent-Banners, wenn der aufzählt, welche externen Inhalte die Seite lädt.

WordPress setzt keine Content-Security-Policy. Setzt die Seite eine (Server, Sicherheits-Plugin),
braucht sie den Origin des Backends in `script-src`, `style-src`, `img-src`, `font-src` und
`connect-src` (Anmeldung, Ausgebucht-Status) – und in `script-src-elem`/`style-src-elem`, falls die
Policy diese setzt, denn sie überstimmen `script-src`/`style-src`. Dazu `img-src data:` und für
die Farbvariablen und `style=""` im HTML `'unsafe-inline'` in `style-src` – oder einen Nonce:

```php
// z. B. in einem kleinen Plugin: Nonce des CSP-Plugins an Stylesheet, Module und Inline-Style
add_filter('ausstello_csp_nonce', fn () => mein_csp_nonce());
```

## Seitenbaukästen (Elementor, Divi …)

Das Plugin kennt keinen Seitenbaukasten und liest deren Daten nie – Updates eines Baukastens
können es deshalb nicht brechen. In einem Baukasten die Shortcodes verwenden (Generator unter
„ausstello → Shortcodes“) und die Seiten unter „ausstello → Einstellungen → Weitere
ausstello-Seiten“ eintragen (Art „Liste“ bzw. „Detail-Seite“).

- **Detailseite:** vollständig wie im Block-Editor. Titel, Description, Open Graph, JSON-LD,
  Canonical, Robots, 404 und 503 kommen aus der Adresse `/<seite>/<termin>`.
- **Liste:** Termine, Filter und Blättern wie gewohnt; der Kopf folgt Regeln aus der Adresse:
  mit Filter `noindex,follow` und Canonical auf die Seite, ab Seite 2 Canonical mit `page=N` und
  „– Seite N“ im Titel. Es fehlen `rel=prev/next` (wertet Google nicht mehr aus) und `noindex`
  für Seiten hinter der letzten.
- **Stylesheet und Skripte** reiht das Plugin erst beim Rendern ein; mit klassischen Themes bis
  WordPress 6.8 stehen sie am Seitenende (kurzes ungestyltes Aufblitzen möglich).

**Prüfliste vor dem Livegang** (im Quelltext der Seite bzw. mit `curl -I`):

1. Detailadresse `/<detailseite>/<termin>`: `<title>` mit dem Termintitel, Canonical auf die
   Termin-Adresse des Backends, `<script type="application/ld+json">` mit `"@type":"Event"`.
2. `/<detailseite>/gibt-es-nicht` antwortet mit 404.
3. Liste mit `?filter[query]=a`: `noindex` im Robots-Tag.
4. Liste mit `?page=2`: keine Weiterleitung, Canonical mit `page=2`.
5. Beide Seiten stehen unter „Weitere ausstello-Seiten“; unter „ausstello → Einstellungen“
   erscheint kein Hinweis, dass die Termin-Adressen des Backends nicht passen.

In der Testinstanz simuliert das Must-use-Plugin `.instance/mu-plugins/ausstello-baukasten.php`
einen Baukasten (Seiten `/baukasten` und `/baukasten-termin`); `baukasten.spec.ts` prüft die
Liste oben in allen drei SEO-Varianten.

## Entwicklung

Testinstanz in DDEV (Projekt `ausstello-wp-plugin`, WordPress unter `.instance/public`, das Plugin
ist dorthin verlinkt). Voraussetzungen: DDEV, mkcert (`mkcert -install`) und das Backend-DDEV
`ausstello.de` mit Fixtures (im Backend `ddev start`).

```bash
printf 'y\n' | ddev start     # beim ersten Start richtet setup alles ein
ddev setup -f                 # Einrichtung erzwingen (WordPress bleibt, Optionen neu)
ddev wp <befehl>              # WP-CLI
```

- Admin: https://ausstello-wp-plugin.ddev.site/wp-admin, Login `werkraum` / `Werkraum123!`
- Backend-Adresse kommt aus `AUSSTELLO_BACKEND_HOST` (Vorgabe `ausstello.de.ddev.site`, in
  `.ddev/.env` umbiegbar). Dem mkcert-Zertifikat des Backends vertraut der Abruf über den
  Zertifikatsspeicher des Containers (wie TYPO3); die TLS-Prüfung bleibt an.
- Liegt das Plugin als Submodul im Backend, fragt DDEV nach dem verschachtelten Projekt:
  `printf 'y\n' | ddev start`.
- Permalinks bewusst `/%postname%/` (mit Schrägstrich), damit die Schrägstrich-Regel getestet wird.

Tests:

```bash
ddev exec vendor/bin/phpunit            # Unit-Tests (ohne WordPress, Brain Monkey)
ddev exec vendor/bin/phpstan analyse    # PHPStan Level 6
```

Browser-Tests (Playwright, auf dem Host gegen die Testinstanz):

```bash
ddev seed                               # Testseiten anlegen (wiederholbar)
# im Backend-Ordner, damit Canonical, Detail-Links und Sitemap auf die Testinstanz zeigen:
ddev console backend:integration:target https://ausstello-wp-plugin.ddev.site /veranstaltungen /veranstaltungen/
npm --prefix .instance/e2e ci
npm --prefix .instance/e2e test         # alle Specs; einzelne: npm --prefix .instance/e2e test -- tests/seo.spec.ts
```

- Seiten: `/` (Teaser), `/veranstaltungen` (Liste), `/veranstaltungen/detail` (Detail-Seite, Präfix
  `/veranstaltungen/` zeigt darauf), `/veranstaltungen/anfahrt` (echte Unterseite), `/themen/kinder`
  und `/themen/ohne-kinder` (Vorauswahl und Ausschluss), `/klassisch` (Shortcodes), `/impressum`,
  `/baukasten` und `/baukasten-termin` (Seitenbaukasten-Simulation).
- Termine haben die Adresse `/veranstaltungen/<termin>`; `/veranstaltungen/detail/<termin>` geht ebenso.
- Der Anmelde-Test legt bei jedem Lauf eine echte Anmeldung im Backend an (Mail in Mailpit).
- Chromium muss dem mkcert-CA vertrauen (`mkcert -install` mit `~/.pki/nssdb`). Geht das auf dem
  Rechner nicht (Server ohne Desktop): `AUSSTELLO_E2E_INSECURE=1 npm --prefix .instance/e2e test`.
- `admin.spec.ts` und `editor.spec.ts` laufen nacheinander (Playwright-Projekte), weil beide
  Einstellungen ändern; `admin.spec.ts` legt die Benutzer `e2e-admin` und `e2e-redaktion` an.
- SEO-Plugin umschalten: `ddev seo none|yoast|rankmath` (installiert beim ersten Mal); die Tests
  erwarten dazu `AUSSTELLO_SEO=<variante>`. Alle drei Varianten nacheinander (SEO- und
  WordPress-Tests, danach wieder ohne SEO-Plugin): `npm --prefix .instance/e2e run test:seo`.

### Mindestversionen

Vor jedem Release einmal gegen PHP 8.2 und WordPress 6.5:

```bash
ddev minimum on                         # sichert die Datenbank, PHP 8.2, WordPress 6.5
npm --prefix .instance/e2e test
ddev minimum off                        # zurück auf den vorherigen Stand samt Datenbank
```

Die aktuellen Versionen von Yoast SEO (ab WordPress 7.0) und Rank Math (ab 6.7) laufen nicht auf 6.5;
geprüft wird dort deshalb nur die Variante ohne SEO-Plugin.

### Release

Version in `ausstello.php` (Plugin-Header und `AUSSTELLO_VERSION`) und `CHANGELOG.md` anheben,
committen, Tag `x.y.z` setzen und pushen. Der GitLab-Push-Mirror bringt das Tag nach
github.com/werkraum/ausstello-wordpress; dort baut `.github/workflows/release.yml` mit
`bin/build-zip` das `ausstello.zip` und hängt es an das GitHub-Release. Lokal dasselbe ZIP:

```bash
git archive -o .build-src.tar HEAD && ddev exec env BUILD_ZIP_ARCHIVE=.build-src.tar bin/build-zip && rm .build-src.tar
```

## Lizenz

GPL-2.0-or-later, siehe `LICENSE.txt`.
