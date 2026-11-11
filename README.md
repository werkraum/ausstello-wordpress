# ausstello für WordPress

Bindet Termine aus dem ausstello-Backend in WordPress-Seiten ein: Liste mit Filtern, Teaser und
Detailseite mit vollständigen SEO-Daten im Seitenkopf. Gerendert wird im Backend; das Plugin holt
je Aufruf einen Envelope (`/einbettung/v2`) und baut ihn in die Seite ein.

Voraussetzungen: PHP ≥ 8.2, WordPress ≥ 6.5.

> Die README wird mit der Umsetzung vervollständigt (Installation, Einstellungen, SEO-Plugins,
> Seitenbaukästen, CSP, Datenschutz). Entscheidungen: `docs/superpowers/specs/2026-11-11-wordpress-plugin-design.md`.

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
- Greyd baut auf dem Block-Editor auf und sollte sich wie dieser verhalten; geprüft ist das nicht.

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

## Lizenz

GPL-2.0-or-later, siehe `LICENSE.txt`.
