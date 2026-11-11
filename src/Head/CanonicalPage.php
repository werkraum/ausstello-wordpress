<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

/**
 * Haengt die Seitennummer der Liste an die kanonische Adresse der Seite an
 * (Port von TYPO3 CanonicalPage). Seite 2 und folgende sind eigene Seiten;
 * Seite 1 und ungueltige Werte bleiben ohne page.
 */
final class CanonicalPage
{
    /** Wie MAX_PAGE im Backend. */
    public const MAX_PAGE = 10000;

    /**
     * Seitennummer von 2 bis MAX_PAGE, sonst null (fehlt, 1, kein Ziffernstring, zu gross).
     */
    public static function number(mixed $page): ?int
    {
        if (!is_string($page) || preg_match('/^[0-9]{1,9}\z/', $page) !== 1 || (int) $page < 2 || (int) $page > self::MAX_PAGE) {
            return null;
        }

        return (int) $page;
    }

    public static function withPage(string $url, mixed $page): string
    {
        $number = self::number($page);
        if ($url === '' || $number === null) {
            return $url;
        }
        $fragment = '';
        if (($hash = strpos($url, '#')) !== false) {
            $fragment = substr($url, $hash);
            $url = substr($url, 0, $hash);
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . 'page=' . $number . $fragment;
    }
}
