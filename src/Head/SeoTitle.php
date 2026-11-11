<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

/**
 * Titel mit SEO-Plugin: Yoast und Rank Math bauen den ganzen Titel aus ihrer
 * Vorlage (z. B. "%title% %sep% %sitename%"). Statt die Vorlage nachzubauen,
 * ersetzt das Plugin darin den Seitennamen durch den Titel aus dem Envelope -
 * Trennzeichen und Seitenname der Website bleiben, wie die Redaktion sie
 * eingestellt hat. Hat die Seite einen eigenen SEO-Titel ohne ihren Namen,
 * gilt der Titel aus dem Envelope allein (ein Termin braucht seinen Titel).
 */
final class SeoTitle
{
    public static function merge(string $seoTitle, string $pageTitle, string $title): string
    {
        $pageTitle = trim($pageTitle);
        if ($pageTitle === '' || $seoTitle === '') {
            return $title;
        }
        // Nur als ganzes Wort: "Termin" steckt nicht in "Alle Termine"
        $pattern = '/(?<![\\p{L}\\p{N}])' . preg_quote($pageTitle, '/') . '(?![\\p{L}\\p{N}])/u';
        $merged = preg_replace_callback($pattern, static fn (): string => $title, $seoTitle, 1, $count);

        return is_string($merged) && $count === 1 ? $merged : $title;
    }
}
