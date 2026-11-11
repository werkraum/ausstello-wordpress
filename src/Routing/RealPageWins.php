<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Routing;

/**
 * Echte Seiten gewinnen gegen Detailadressen (Spec Abschnitt 4): Trifft eine
 * Rewrite-Regel /veranstaltungen/anfahrt, gibt es aber eine veroeffentlichte Seite
 * mit genau diesem Pfad, zeigt WordPress die Seite statt eines Termins "anfahrt"
 * (Spike Abschnitt 4: ohne diesen Filter gewinnt die Regel). Das gilt auch fuer
 * die Detailseite selbst unter einem Praefix (/veranstaltungen/detail): Sie ist
 * dann ein Aufruf ohne Termin, kein Termin "detail".
 */
final class RealPageWins
{
    public function register(): void
    {
        add_filter('request', [$this, 'filter'], 5);
    }

    /**
     * @param array<string, mixed> $vars
     * @return array<string, mixed>
     */
    public function filter(array $vars): array
    {
        global $wp;
        if ((string) ($vars[DetailRoutes::QUERY_VAR] ?? '') === '' || !$wp instanceof \WP) {
            return $vars;
        }
        $path = trim((string) $wp->request, '/');
        $page = $path !== '' ? get_page_by_path($path, 'OBJECT', 'page') : null;
        if (!$page instanceof \WP_Post || $page->post_status !== 'publish') {
            return $vars;
        }
        unset($vars['page_id'], $vars[DetailRoutes::QUERY_VAR]);

        return ['pagename' => $path] + $vars;
    }
}
