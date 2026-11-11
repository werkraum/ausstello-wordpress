<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Sitemap;

/**
 * Termine als eigener Sitemap-Provider in Rank Math (Filter rank_math/sitemap/providers,
 * Spike Abschnitt 5). Rank Math prueft nur, dass es ein Objekt ist, und ruft die
 * Methoden des Interfaces RankMath\Sitemap\Providers\Provider auf - die Namen
 * stehen deshalb so, wie Rank Math sie erwartet.
 *
 * Rank Math cacht Sitemaps und leert den Cache nur, wenn sich in WordPress etwas
 * aendert. Die Termine aendern sich im Backend: fuer die eigene Sitemap und den
 * Index ist der Cache deshalb aus (der eigene Cache haelt hoechstens die
 * eingestellte Lebensdauer).
 */
final readonly class RankMathSitemap
{
    private \Closure $baseUrl;

    /**
     * @param (\Closure(string): string)|null $baseUrl Adresse einer Sitemap-Datei
     */
    public function __construct(private SitemapSource $source, ?\Closure $baseUrl = null)
    {
        $this->baseUrl = $baseUrl ?? static function (string $file): string {
            $router = ['RankMath\\Sitemap\\Router', 'get_base_url'];

            return is_callable($router) ? (string) call_user_func($router, $file) : home_url('/' . $file);
        };
    }

    /**
     * @return list<mixed>
     */
    public function providers(mixed $providers): array
    {
        return [...(is_array($providers) ? array_values($providers) : []), $this];
    }

    public function caching(mixed $enabled): mixed
    {
        $sitemap = get_query_var('sitemap');

        return is_scalar($sitemap) && in_array((string) $sitemap, [SitemapPages::TYPE, '1'], true) ? false : $enabled;
    }

    // phpcs:disable PSR1.Methods.CamelCapsMethodName -- Namen aus Rank Maths Provider-Interface

    public function handles_type(mixed $type): bool
    {
        return $type === SitemapPages::TYPE;
    }

    /**
     * @return list<array{loc: string, lastmod: string}>
     */
    public function get_index_links(mixed $max_entries): array
    {
        $pages = SitemapPages::count(count($this->source->items()), self::perPage($max_entries));
        $lastModified = SitemapPages::w3c($this->source->lastModified() ?? time());
        $links = [];
        for ($page = 1; $page <= $pages; $page++) {
            $links[] = ['loc' => ($this->baseUrl)(SitemapPages::fileName($page)), 'lastmod' => $lastModified];
        }

        return $links;
    }

    /**
     * @return list<array{loc: string, mod: string}>
     */
    public function get_sitemap_links(mixed $type, mixed $max_entries, mixed $current_page): array
    {
        $page = is_numeric($current_page) && (int) $current_page > 0 ? (int) $current_page : 1;
        $links = [];
        foreach (SitemapPages::slice($this->source->items(), $page, self::perPage($max_entries)) as $item) {
            $links[] = ['loc' => $item['loc'], 'mod' => SitemapPages::w3c($item['lastMod'])];
        }

        return $links;
    }

    // phpcs:enable

    private static function perPage(mixed $maxEntries): int
    {
        return is_numeric($maxEntries) && (int) $maxEntries > 0 ? (int) $maxEntries : 1000;
    }
}
