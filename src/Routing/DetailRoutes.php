<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Routing;

/**
 * Rewrite-Regeln fuer Detailadressen: je Detailseite ^<pfad>/(<segment>)$, dazu
 * die Praefix-Zuordnung (Spec Abschnitt 4). Rein, ohne WordPress.
 *
 * WordPress prueft jede Regel mit "#" als Begrenzer und auch gegen den
 * dekodierten Pfad (WP::parse_request); die Regeln entstehen deshalb aus dem
 * dekodierten Seitenpfad.
 */
final class DetailRoutes
{
    public const SEGMENT = '([A-Za-z0-9-]{1,200})';
    public const QUERY_VAR = 'ausstello_termin';

    /**
     * @param array<int, string> $detailPages Seiten-Id => Pfad
     * @param array{prefix: string, pageId: int}|null $prefixMapping
     * @return array<string, string> Regex => Ziel
     */
    public static function rules(array $detailPages, ?array $prefixMapping): array
    {
        $rules = [];
        foreach ($detailPages as $pageId => $path) {
            self::add($rules, $path, $pageId);
        }
        if ($prefixMapping !== null) {
            self::add($rules, $prefixMapping['prefix'], $prefixMapping['pageId']);
        }

        return $rules;
    }

    /**
     * @param array<string, string> $rules
     */
    public static function signature(array $rules): string
    {
        return sha1((string) json_encode($rules));
    }

    /**
     * @param array<string, string> $rules
     */
    private static function add(array &$rules, string $path, int $pageId): void
    {
        $trimmed = trim(rawurldecode($path), '/');
        // Startseite als Detailseite: keine Regel fuer ^/... (wuerde jede Adresse treffen)
        if ($trimmed === '') {
            return;
        }
        // preg_quote escapt auch "-", ausserhalb von Zeichenklassen unnoetig
        $regex = '^' . str_replace('\-', '-', preg_quote($trimmed, '#')) . '/' . self::SEGMENT . '$';
        $rules[$regex] ??= 'index.php?page_id=' . $pageId . '&' . self::QUERY_VAR . '=$matches[1]';
    }
}
