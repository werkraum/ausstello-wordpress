<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

use Werkraum\Ausstello\Pages\PageRegistry;

/**
 * Abgleich (Spec Abschnitt 4): Passen die Detail-Links, die das Backend erzeugt
 * (Beispiel aus /sitemap), zu dieser Website - Host, und Pfad unter dem Praefix
 * oder einer Detailseite? Sonst fuehren Canonical, Listenlinks und Sitemap ins Leere.
 */
final class BackendCheck
{
    /**
     * @param string|null $exampleDetailUrl erster Eintrag der Backend-Sitemap (null: keine Daten)
     * @param list<string> $detailPaths Pfade der Detailseiten (/veranstaltungen/detail)
     * @return string|null Hinweis fuer die Redaktion, null wenn alles passt
     */
    public static function problem(?string $exampleDetailUrl, string $homeUrl, ?string $prefix, array $detailPaths): ?string
    {
        if ($exampleDetailUrl === null) {
            return null;
        }
        $example = parse_url($exampleDetailUrl);
        $home = parse_url($homeUrl);
        $exampleHost = strtolower((string) ($example['host'] ?? ''));
        $homeHost = strtolower((string) ($home['host'] ?? ''));
        if ($exampleHost !== $homeHost) {
            return sprintf(
                'Das Backend erzeugt Termin-Adressen auf %s (z. B. %s), diese Website ist %s. Bitte in ausstello unter „Veröffentlichung → Integration“ die Adresse dieser Website eintragen.',
                $exampleHost,
                $exampleDetailUrl,
                $homeHost,
            );
        }

        $path = PageRegistry::normalize((string) ($example['path'] ?? '/'));
        $homePath = PageRegistry::normalize((string) ($home['path'] ?? '/'));
        if ($homePath !== '/' && str_starts_with($path, $homePath . '/')) {
            $path = substr($path, strlen($homePath));
        }
        $parent = PageRegistry::normalize(substr($path, 0, (int) strrpos($path, '/')));
        $candidates = array_map([PageRegistry::class, 'normalize'], $detailPaths);
        if ($prefix !== null) {
            $candidates[] = PageRegistry::normalize($prefix);
        }
        if (in_array($parent, $candidates, true)) {
            return null;
        }

        return sprintf(
            'Das Backend erzeugt Termin-Adressen unter %s/ (z. B. %s). Dafür gibt es hier weder eine Detailseite noch ein passendes Detail-Präfix. Bitte das Präfix hier oder in ausstello unter „Veröffentlichung → Integration“ anpassen.',
            $parent === '/' ? '' : $parent,
            $exampleDetailUrl,
        );
    }
}
