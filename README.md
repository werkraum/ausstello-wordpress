# ausstello für WordPress

Bindet Termine aus dem ausstello-Backend in WordPress-Seiten ein: Liste mit Filtern, Teaser und
Detailseite mit vollständigen SEO-Daten im Seitenkopf. Gerendert wird im Backend; das Plugin holt
je Aufruf einen Envelope (`/einbettung/v2`) und baut ihn in die Seite ein.

Voraussetzungen: PHP ≥ 8.2, WordPress ≥ 6.5.

> Die README wird mit der Umsetzung vervollständigt (Installation, Einstellungen, SEO-Plugins,
> Seitenbaukästen, CSP, Datenschutz). Entscheidungen: `docs/superpowers/specs/2026-11-11-wordpress-plugin-design.md`.

## Entwicklung

```bash
composer install
vendor/bin/phpunit            # Unit-Tests (ohne WordPress, Brain Monkey)
vendor/bin/phpstan analyse    # PHPStan Level 6
```

## Lizenz

GPL-2.0-or-later, siehe `LICENSE.txt`.
