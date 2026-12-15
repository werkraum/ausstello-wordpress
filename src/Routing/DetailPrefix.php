<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Routing;

use Werkraum\Ausstello\Pages\PageRegistry;

/**
 * Detail-Praefix (Spec Abschnitt 4): Das Backend baut alle Termin-Adressen aus
 * Domain und Detail-Pfad unter „Veröffentlichung → Integration“. Das Plugin liest
 * den Pfad aus einer dieser Adressen (Sitemap) ab; eintragen laesst er sich hier
 * nicht, damit er nie von ausstello abweicht. Rein, ohne WordPress.
 */
final class DetailPrefix
{
    /**
     * Praefix aus einer Termin-Adresse des Backends: alles vor dem letzten Segment.
     * Bei gleicher Domain relativ zur Adresse dieser Website (Unterordner-Installation);
     * bei anderer Domain (Staging gegen das Live-Backend, www) der Pfad wie er ist -
     * die Domain meldet die Einstellungsseite, das Praefix gilt trotzdem.
     *
     * @return array{prefix: string|null, host: string, foreign: bool} prefix null: keine lesbare Adresse
     */
    public static function detect(string $detailUrl, string $homeUrl): array
    {
        $example = parse_url($detailUrl);
        $home = parse_url($homeUrl);
        $host = strtolower((string) (is_array($example) ? ($example['host'] ?? '') : ''));
        if ($host === '') {
            return ['prefix' => null, 'host' => '', 'foreign' => false];
        }
        $foreign = $host !== strtolower((string) (is_array($home) ? ($home['host'] ?? '') : ''));

        $path = '/' . ltrim(rawurldecode((string) ($example['path'] ?? '/')), '/');
        $homePath = PageRegistry::normalize((string) (is_array($home) ? ($home['path'] ?? '/') : '/'));
        if (!$foreign && $homePath !== '/' && str_starts_with(strtolower($path), $homePath . '/')) {
            $path = substr($path, strlen($homePath));
        }
        $parent = trim(substr($path, 0, (int) strrpos(rtrim($path, '/'), '/')), '/');

        return ['prefix' => $parent === '' ? '/' : '/' . $parent . '/', 'host' => $host, 'foreign' => $foreign];
    }

    /**
     * Welche Seite die Termine unter dem Praefix aus ausstello zeigt.
     *
     * - Ist das Praefix der Pfad einer Detailseite, braucht es keine eigene Regel.
     * - Seite: die gewaehlte, sonst die einzige Detailseite.
     *
     * @param string|null $detected zuletzt aus ausstello ermittelt
     * @param array<int, string> $detailPages Seiten-Id => Pfad
     * @return array{prefix: string|null, pageId: int|null, mapping: array{prefix: string, pageId: int}|null}
     */
    public static function resolve(int $pageId, ?string $detected, array $detailPages): array
    {
        if ($detected === null || $detected === '') {
            return ['prefix' => null, 'pageId' => null, 'mapping' => null];
        }

        foreach ($detailPages as $id => $path) {
            if (PageRegistry::normalize($path) === PageRegistry::normalize($detected)) {
                return ['prefix' => $detected, 'pageId' => $id, 'mapping' => null];
            }
        }

        if ($pageId <= 0 || !isset($detailPages[$pageId])) {
            $pageId = count($detailPages) === 1 ? (int) array_key_first($detailPages) : 0;
        }
        // Startseite als Praefix (/<termin>) bekommt keine Regel, siehe DetailRoutes
        $mapping = $pageId > 0 && $detected !== '/' ? ['prefix' => $detected, 'pageId' => $pageId] : null;

        return ['prefix' => $detected, 'pageId' => $pageId > 0 ? $pageId : null, 'mapping' => $mapping];
    }
}
