<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Request;

/**
 * Uebersetzt die Einstellungen eines Elements und die Besucheranfrage in die
 * Parameter der Liste (Port von TYPO3 ListQueryBuilder). Vom Besucher kommen nur
 * filter (bekannte Schluessel) und page - Werte unveraendert, das Backend
 * bereinigt. Feste Reihenfolge, damit gleiche Anfragen denselben Cache-Schluessel
 * ergeben.
 */
final class ListQueryBuilder
{
    /** Filterschluessel, die das Backend kennt; andere wuerden nur neue Cache-Eintraege erzeugen. */
    public const FILTER_KEYS = ['query', 'startDate', 'locations', 'tags', 'primary_category', 'secondary_category'];

    /**
     * @param array<string, mixed> $get rohe Query-Parameter der Anfrage ($_GET)
     * @param string $currentPath Pfad der aktuellen Seite, URL-kodiert wie in der Adresse
     * @return array<string, mixed>
     */
    public function build(ElementSettings $settings, array $get, string $currentPath): array
    {
        if ($settings->type === 'detail') {
            throw new \InvalidArgumentException('Detail-Elemente haben keine Listenparameter.');
        }
        $isList = $settings->type === 'list';
        $query = [];

        // Teaser: nur Vorauswahl, immer Seite 1 - Besucherparameter zaehlen nicht.
        if ($isList) {
            if ($settings->filterbar && array_key_exists('filter', $get)) {
                $filter = $get['filter'];
                // Werte bleiben unveraendert (das Backend bereinigt), nur unbekannte Schluessel fallen weg
                $query['filter'] = is_array($filter) ? array_intersect_key($filter, array_flip(self::FILTER_KEYS)) : $filter;
            }
            if (array_key_exists('page', $get)) {
                $query['page'] = $get['page'];
            }
        }

        $preset = [];
        foreach ($settings->preset as $key => $values) {
            if ($values['ids'] !== []) {
                $preset[$key] = $values['ids'];
                if ($values['conjunctionAnd']) {
                    $preset[$key . '_conjunction'] = 'and';
                }
            }
            if ($values['exclude'] !== []) {
                $preset['exclude_' . $key] = $values['exclude'];
            }
        }
        if ($preset !== []) {
            $query['preset'] = $preset;
        }

        if (!$isList) {
            $query['view'] = 'teaser';
        }
        $query['perPage'] = $settings->perPage;
        if ($isList && !$settings->filterbar) {
            $query['filterbar'] = '0';
        }
        // base nur fuer die Liste: Das Backend braucht ihn fuer Filterformular und
        // Blaetterlinks, die der Teaser nicht hat. Ohne base teilen sich gleiche
        // Teaser auf verschiedenen Seiten einen Cache-Eintrag.
        if ($isList) {
            $query['base'] = self::withoutTrailingSlash($currentPath);
        }

        return $query;
    }

    public static function withoutTrailingSlash(string $path): string
    {
        return '/' . trim($path, '/');
    }
}
