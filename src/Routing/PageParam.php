<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Routing;

use Werkraum\Ausstello\Pages\PageRegistry;

/**
 * Auf ausstello-Seiten und Detailadressen sieht WordPress die Query-Var page
 * nicht - sonst leitet es ?page=2 weiter oder antwortet 404, weil die Seite keine
 * <!--nextpage--> hat (Spike Abschnitt 3). Die Liste liest page roh aus $_GET.
 */
final class PageParam
{
    public function register(): void
    {
        // nach RealPageWins (Prioritaet 5)
        add_filter('request', [$this, 'filter'], 20);
    }

    /**
     * @param array<string, mixed> $vars
     * @return array<string, mixed>
     */
    public function filter(array $vars): array
    {
        $frontPage = get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;

        return self::strip($vars, PageRegistry::fromOption(), $frontPage);
    }

    /**
     * @param array<string, mixed> $vars
     * @param int $frontPageId statische Startseite, 0 ohne
     * @return array<string, mixed>
     */
    public static function strip(array $vars, PageRegistry $registry, int $frontPageId): array
    {
        if (!array_key_exists('page', $vars)) {
            return $vars;
        }
        $isAusstello = match (true) {
            (string) ($vars[DetailRoutes::QUERY_VAR] ?? '') !== '' => true,
            is_string($vars['pagename'] ?? null) => $registry->isAusstelloPath($vars['pagename']),
            is_numeric($vars['page_id'] ?? null) => $registry->page((int) $vars['page_id']) !== null,
            // Nur page, sonst nichts: Aufruf der Startseite
            count($vars) === 1 => $frontPageId > 0 && $registry->page($frontPageId) !== null,
            default => false,
        };
        if ($isAusstello) {
            unset($vars['page']);
        }

        return $vars;
    }
}
