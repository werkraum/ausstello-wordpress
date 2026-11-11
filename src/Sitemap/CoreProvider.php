<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Sitemap;

/**
 * Termine in den Sitemaps von WordPress ohne SEO-Plugin: /wp-sitemap-ausstello-1.xml
 * usw. im Index /wp-sitemap.xml (Spike Abschnitt 5). Wird erst auf init geladen,
 * wenn WP_Sitemaps_Provider sicher existiert.
 */
final class CoreProvider extends \WP_Sitemaps_Provider
{
    public function __construct(private readonly SitemapSource $source)
    {
        $this->name = SitemapPages::TYPE;
        $this->object_type = SitemapPages::TYPE;
    }

    /**
     * @param int $page_num
     * @param string $object_subtype
     * @return list<array{loc: string, lastmod: string}>
     */
    public function get_url_list($page_num, $object_subtype = '')
    {
        $urls = [];
        foreach (SitemapPages::slice($this->source->items(), (int) $page_num, $this->perPage()) as $item) {
            $urls[] = ['loc' => $item['loc'], 'lastmod' => SitemapPages::w3c($item['lastMod'])];
        }

        return $urls;
    }

    /**
     * @param string $object_subtype
     */
    public function get_max_num_pages($object_subtype = '')
    {
        return SitemapPages::count(count($this->source->items()), $this->perPage());
    }

    private function perPage(): int
    {
        return wp_sitemaps_get_max_urls($this->object_type);
    }
}
