<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Sitemap;

use Werkraum\Ausstello\Pages\PageRegistry;

/**
 * Termine in der Sitemap (Spec Abschnitt 8): Kern-Provider, Yoast- und
 * Rank-Math-Anbindung, dazu fehlen die Detailseiten ohne Termin in allen dreien.
 * Mit Yoast oder Rank Math leitet /wp-sitemap.xml auf deren Index um; der
 * Kern-Provider stoert dann nicht.
 */
final readonly class Sitemaps
{
    private ExcludeDetailPages $exclude;
    private YoastSitemap $yoast;
    private RankMathSitemap $rankMath;

    public function __construct(private SitemapSource $source)
    {
        $this->exclude = new ExcludeDetailPages(static fn (): array => PageRegistry::fromOption()->detailOnlyPages());
        $this->yoast = new YoastSitemap($source);
        $this->rankMath = new RankMathSitemap($source);
    }

    public function register(): void
    {
        add_action('init', [$this, 'registerCore']);
        add_filter('wp_sitemaps_posts_query_args', [$this->exclude, 'core'], 10, 2);

        // Yoast legt $wpseo_sitemaps auf init (Prioritaet 1) an
        add_action('init', [$this->yoast, 'register'], 20);
        add_filter('wpseo_sitemap_index', [$this->yoast, 'index']);
        add_filter('wpseo_exclude_from_sitemap_by_post_ids', [$this->exclude, 'yoast']);

        add_filter('rank_math/sitemap/providers', [$this->rankMath, 'providers']);
        add_filter('rank_math/sitemap/enable_caching', [$this->rankMath, 'caching']);
        add_filter('rank_math/sitemap/entry', [$this->exclude, 'rankMath'], 10, 3);
    }

    public function registerCore(): void
    {
        if (function_exists('wp_register_sitemap_provider')) {
            wp_register_sitemap_provider(SitemapPages::TYPE, new CoreProvider($this->source));
        }
    }
}
