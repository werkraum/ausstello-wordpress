<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Routing;

use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Sitemap\SitemapSource;

/**
 * Uebernimmt das Detail-Praefix aus ausstello (Spec Abschnitt 4): liest es aus der
 * ersten Termin-Adresse der Backend-Sitemap und speichert es in der Option
 * ausstello_detected_prefix. Laeuft beim Aufruf der Einstellungen und stuendlich per
 * WP-Cron (nach dem ersten veroeffentlichten Termin oder einem geaenderten Pfad soll
 * die Detail-Seite nicht lange 404 sein). Auch bei fremder Domain (Staging); ohne
 * Termine oder ohne Backend bleibt der zuletzt ermittelte Wert. Aendert er sich, erzeugt Rewrite die Regeln beim naechsten Aufruf neu.
 */
final class PrefixSync
{
    public const CRON = 'ausstello_detect_prefix';

    public function __construct(private readonly SitemapSource $sitemap)
    {
    }

    public function register(): void
    {
        add_action(self::CRON, function (): void {
            $this->sync();
        });
        add_action('admin_init', static function (): void {
            // Bis 0.1.0 zweimal am Tag: alten Plan ersetzen
            if (wp_get_schedule(self::CRON) !== 'hourly') {
                wp_clear_scheduled_hook(self::CRON);
                wp_schedule_event(time(), 'hourly', self::CRON);
            }
        });
    }

    /**
     * @return string|null das ermittelte Praefix, null wenn es sich gerade nicht ermitteln laesst
     */
    public function sync(): ?string
    {
        $example = $this->sitemap->items()[0]['loc'] ?? null;
        if ($example === null) {
            return null;
        }
        $prefix = DetailPrefix::detect($example, home_url('/'))['prefix'];
        if ($prefix !== null && Settings::fromWordPress()->detectedPrefix() !== $prefix) {
            update_option(Settings::OPTIONS['detected_prefix'], $prefix, true);
        }

        return $prefix;
    }

    public static function deactivate(): void
    {
        wp_clear_scheduled_hook(self::CRON);
    }
}
