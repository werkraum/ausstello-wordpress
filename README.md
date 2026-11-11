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

## Lizenz

GPL-2.0-or-later, siehe `LICENSE.txt`.
