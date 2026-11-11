# ausstello für WordPress

Bindet Termine aus dem ausstello-Backend in WordPress-Seiten ein: Liste mit Filtern, Teaser und
Detailseite mit vollständigen SEO-Daten im Seitenkopf. Gerendert wird im Backend; das Plugin holt
je Aufruf einen Envelope (`/einbettung/v2`) und baut ihn in die Seite ein.

Voraussetzungen: PHP ≥ 8.2, WordPress ≥ 6.5.

> Die README wird mit der Umsetzung vervollständigt (Installation, Einstellungen, SEO-Plugins,
> Seitenbaukästen, CSP, Datenschutz). Entscheidungen: `docs/superpowers/specs/2026-11-11-wordpress-plugin-design.md`.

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
  und `/themen/ohne-kinder` (Vorauswahl und Ausschluss), `/klassisch` (Shortcodes), `/impressum`.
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
