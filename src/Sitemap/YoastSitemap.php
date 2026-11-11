<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Sitemap;

/**
 * Termine als eigene Sitemap in Yoast SEO (Spike Abschnitt 5): register_sitemap()
 * auf init, Eintraege im Index ueber wpseo_sitemap_index, je Datei so viele wie
 * Yoast einstellt (wpseo_sitemap_entries_per_page, Vorgabe 1000).
 * Adressen ausstello-sitemap.xml, ausstello-sitemap2.xml, ...
 */
final readonly class YoastSitemap
{
    private const DEFAULT_PER_PAGE = 1000;

    private \Closure $sitemaps;
    private \Closure $baseUrl;

    /**
     * @param (\Closure(): ?object)|null $sitemaps liefert Yoasts WPSEO_Sitemaps ($GLOBALS['wpseo_sitemaps'])
     * @param (\Closure(string): string)|null $baseUrl Adresse einer Sitemap-Datei
     */
    public function __construct(private SitemapSource $source, ?\Closure $sitemaps = null, ?\Closure $baseUrl = null)
    {
        $this->sitemaps = $sitemaps ?? static fn (): ?object => is_object($GLOBALS['wpseo_sitemaps'] ?? null) ? $GLOBALS['wpseo_sitemaps'] : null;
        $this->baseUrl = $baseUrl ?? static function (string $file): string {
            $router = ['WPSEO_Sitemaps_Router', 'get_base_url'];

            return is_callable($router) ? (string) call_user_func($router, $file) : home_url('/' . $file);
        };
    }

    public function register(): void
    {
        $sitemaps = ($this->sitemaps)();
        if ($sitemaps !== null && method_exists($sitemaps, 'register_sitemap')) {
            $sitemaps->register_sitemap(SitemapPages::TYPE, [$this, 'build']);
        }
    }

    /**
     * Haengt je Datei einen Eintrag an Yoasts Sitemap-Index.
     */
    public function index(mixed $xml): string
    {
        $xml = is_string($xml) ? $xml : '';
        $pages = SitemapPages::count(count($this->source->items()), $this->perPage());
        $lastModified = $this->source->lastModified();
        for ($page = 1; $page <= $pages; $page++) {
            $xml .= '<sitemap><loc>' . htmlspecialchars(($this->baseUrl)(SitemapPages::fileName($page)), ENT_XML1) . '</loc>'
                . ($lastModified !== null ? '<lastmod>' . SitemapPages::w3c($lastModified) . '</lastmod>' : '')
                . '</sitemap>';
        }

        return $xml;
    }

    /**
     * wpseo_do_sitemap_ausstello: eine Datei bauen; ausserhalb des Bereichs 404.
     */
    public function build(): void
    {
        $sitemaps = ($this->sitemaps)();
        if ($sitemaps === null) {
            return;
        }
        $n = get_query_var('sitemap_n');
        $page = is_numeric($n) && (int) $n > 0 ? (int) $n : 1;
        $links = [];
        foreach (SitemapPages::slice($this->source->items(), $page, $this->perPage()) as $item) {
            $links[] = ['loc' => $item['loc'], 'mod' => SitemapPages::w3c($item['lastMod'])];
        }
        if ($links === []) {
            $sitemaps->set_bad_sitemap(true);

            return;
        }
        $sitemaps->set_sitemap($sitemaps->renderer->get_sitemap($links, SitemapPages::TYPE, $page));
    }

    private function perPage(): int
    {
        $perPage = apply_filters('wpseo_sitemap_entries_per_page', self::DEFAULT_PER_PAGE);

        return is_numeric($perPage) && (int) $perPage > 0 ? (int) $perPage : self::DEFAULT_PER_PAGE;
    }
}
