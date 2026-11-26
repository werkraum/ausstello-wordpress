<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Routing;

use Werkraum\Ausstello\Pages\PageRegistry;

/**
 * Detail-Praefix (Spec Abschnitt 4): Das Backend baut alle Termin-Adressen aus
 * Domain und Detail-Pfad unter „Veröffentlichung → Integration“. Das Plugin liest
 * den Pfad aus einer dieser Adressen (Sitemap) ab; von Hand eingetragen geht vor.
 * Rein, ohne WordPress.
 */
final class DetailPrefix
{
    /**
     * Praefix aus einer Termin-Adresse des Backends: alles vor dem letzten Segment,
     * relativ zur Adresse dieser Website (Unterordner-Installation).
     *
     * @return array{prefix: string|null, host: string} prefix null: andere Domain als diese Website
     */
    public static function detect(string $detailUrl, string $homeUrl): array
    {
        $example = parse_url($detailUrl);
        $home = parse_url($homeUrl);
        $host = strtolower((string) ($example['host'] ?? ''));
        if ($host === '' || $host !== strtolower((string) ($home['host'] ?? ''))) {
            return ['prefix' => null, 'host' => $host];
        }

        $path = '/' . ltrim(rawurldecode((string) ($example['path'] ?? '/')), '/');
        $homePath = PageRegistry::normalize((string) ($home['path'] ?? '/'));
        if ($homePath !== '/' && str_starts_with(strtolower($path), $homePath . '/')) {
            $path = substr($path, strlen($homePath));
        }
        $parent = trim(substr($path, 0, (int) strrpos(rtrim($path, '/'), '/')), '/');

        return ['prefix' => $parent === '' ? '/' : '/' . $parent . '/', 'host' => $host];
    }

    /**
     * Welches Praefix gilt und welche Seite die Termine darunter zeigt.
     *
     * - Praefix: von Hand eingetragen, sonst das aus ausstello ermittelte.
     * - Ist das Praefix der Pfad einer Detailseite, braucht es keine eigene Regel.
     * - Seite: die gewaehlte, sonst die einzige Detailseite.
     *
     * @param string $manual von Hand eingetragen ('' = automatisch)
     * @param string|null $detected zuletzt aus ausstello ermittelt
     * @param array<int, string> $detailPages Seiten-Id => Pfad
     * @return array{prefix: string|null, source: 'manual'|'detected'|null, pageId: int|null, mapping: array{prefix: string, pageId: int}|null}
     */
    public static function resolve(string $manual, int $pageId, ?string $detected, array $detailPages): array
    {
        $source = $manual !== '' ? 'manual' : ($detected !== null && $detected !== '' ? 'detected' : null);
        $prefix = match ($source) {
            'manual' => $manual,
            'detected' => $detected,
            null => null,
        };
        if ($prefix === null) {
            return ['prefix' => null, 'source' => null, 'pageId' => null, 'mapping' => null];
        }

        foreach ($detailPages as $id => $path) {
            if (PageRegistry::normalize($path) === PageRegistry::normalize($prefix)) {
                return ['prefix' => $prefix, 'source' => $source, 'pageId' => $id, 'mapping' => null];
            }
        }

        if ($pageId <= 0) {
            $pageId = count($detailPages) === 1 ? (int) array_key_first($detailPages) : 0;
        }
        // Startseite als Praefix (/<termin>) bekommt keine Regel, siehe DetailRoutes
        $mapping = $pageId > 0 && $prefix !== '/' ? ['prefix' => $prefix, 'pageId' => $pageId] : null;

        return ['prefix' => $prefix, 'source' => $source, 'pageId' => $pageId > 0 ? $pageId : null, 'mapping' => $mapping];
    }
}
