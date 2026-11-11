<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Sitemap;

/**
 * Teilt die Termine auf mehrere Sitemaps auf (Kern 2000, Yoast 1000, Rank Math
 * nach Einstellung je Datei) und benennt die Dateien fuer Yoast und Rank Math:
 * ausstello-sitemap.xml, ausstello-sitemap2.xml, ... (Yoast leitet sitemap1 auf
 * die Adresse ohne Zahl um).
 */
final class SitemapPages
{
    public const TYPE = 'ausstello';

    public static function count(int $total, int $perPage): int
    {
        return $total > 0 ? (int) ceil($total / max(1, $perPage)) : 0;
    }

    /**
     * @template T
     * @param list<T> $items
     * @return list<T> leer fuer Seiten ausserhalb des Bereichs
     */
    public static function slice(array $items, int $page, int $perPage): array
    {
        if ($page < 1) {
            return [];
        }
        $perPage = max(1, $perPage);

        return array_slice($items, ($page - 1) * $perPage, $perPage);
    }

    public static function fileName(int $page): string
    {
        return self::TYPE . '-sitemap' . ($page > 1 ? (string) $page : '') . '.xml';
    }

    public static function w3c(int $timestamp): string
    {
        return gmdate(DATE_W3C, $timestamp);
    }
}
