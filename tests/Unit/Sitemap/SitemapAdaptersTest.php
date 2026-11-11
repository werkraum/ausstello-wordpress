<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Sitemap;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Werkraum\Ausstello\Client\FetchResult;
use Werkraum\Ausstello\Sitemap\ExcludeDetailPages;
use Werkraum\Ausstello\Sitemap\RankMathSitemap;
use Werkraum\Ausstello\Sitemap\SitemapSource;
use Werkraum\Ausstello\Sitemap\YoastSitemap;
use Werkraum\Ausstello\Tests\Unit\Support\Fixture;
use Werkraum\Ausstello\Tests\Unit\TestCase;

/**
 * Anbindung an die Sitemaps von Yoast und Rank Math sowie der Ausschluss der
 * Detailseiten (Kern-Provider: E2E, er braucht WP_Sitemaps_Provider).
 */
final class SitemapAdaptersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('home_url')->alias(static fn (string $path = ''): string => 'https://site.example' . $path);
        Functions\when('get_transient')->justReturn(false);
        Functions\when('set_transient')->justReturn(true);
    }

    /**
     * @param int $count Termine im Backend
     */
    private static function source(int $count): SitemapSource
    {
        $items = [];
        for ($i = 1; $i <= $count; $i++) {
            $items[] = ['loc' => 'https://site.example/veranstaltungen/t-' . $i, 'lastmod' => '2026-09-01T10:00:00+02:00'];
        }
        $fixture = new Fixture([new FetchResult(200, (string) json_encode(['items' => $items]))]);

        return new SitemapSource($fixture->client());
    }

    // --- Ausschluss ---

    public function test_exclude_core_onlyForPages(): void
    {
        $exclude = new ExcludeDetailPages(static fn (): array => [4, 9]);

        self::assertSame(['post__not_in' => [1, 4, 9]], $exclude->core(['post__not_in' => [1]], 'page'));
        self::assertSame(['orderby' => 'date'], $exclude->core(['orderby' => 'date'], 'post'));
    }

    public function test_exclude_yoast(): void
    {
        $exclude = new ExcludeDetailPages(static fn (): array => [4, 9]);

        self::assertSame([7, 4, 9], $exclude->yoast([7]));
        self::assertSame([4, 9], $exclude->yoast('kaputt'));
    }

    public function test_exclude_rankMath(): void
    {
        $exclude = new ExcludeDetailPages(static fn (): array => [4]);
        $url = ['loc' => 'https://site.example/veranstaltungen/detail'];

        self::assertFalse($exclude->rankMath($url, 'post', (object) ['ID' => 4]));
        self::assertSame($url, $exclude->rankMath($url, 'post', (object) ['ID' => 5]));
        self::assertSame($url, $exclude->rankMath($url, 'term', (object) ['term_id' => 4]));
    }

    // --- Kern ---

    public function test_core_ownSitemapPages_skipWordPress404Check(): void
    {
        $sitemaps = new \Werkraum\Ausstello\Sitemap\Sitemaps(self::source(1));
        foreach (['ausstello' => true, 'page' => false, '' => false] as $sitemap => $expected) {
            Functions\when('get_query_var')->justReturn($sitemap);
            self::assertSame($expected, $sitemaps->skip404(false), (string) $sitemap);
        }
        self::assertTrue($sitemaps->skip404(true), 'Entscheidung eines anderen Plugins bleibt');
    }

    // --- Yoast ---

    public function test_yoast_index_onePerPage(): void
    {
        Filters\expectApplied('wpseo_sitemap_entries_per_page')->andReturn(2);
        $yoast = new YoastSitemap(self::source(5), static fn (): ?object => null);

        $xml = $yoast->index('<sitemap><loc>https://site.example/page-sitemap.xml</loc></sitemap>');

        self::assertStringStartsWith('<sitemap><loc>https://site.example/page-sitemap.xml</loc></sitemap>', $xml);
        self::assertSame(3, substr_count($xml, '<sitemap>') - 1);
        self::assertStringContainsString('<loc>https://site.example/ausstello-sitemap.xml</loc><lastmod>2026-09-01T08:00:00+00:00</lastmod>', $xml);
        self::assertStringContainsString('<loc>https://site.example/ausstello-sitemap3.xml</loc>', $xml);
    }

    public function test_yoast_index_withoutTermine_unchanged(): void
    {
        $yoast = new YoastSitemap(self::source(0), static fn (): ?object => null);

        self::assertSame('<sitemap/>', $yoast->index('<sitemap/>'));
    }

    public function test_yoast_build_pageFromQueryVar(): void
    {
        Filters\expectApplied('wpseo_sitemap_entries_per_page')->andReturn(2);
        Functions\when('get_query_var')->justReturn('3');
        $sitemaps = self::yoastSitemaps();
        $yoast = new YoastSitemap(self::source(5), static fn (): object => $sitemaps);

        $yoast->build();

        self::assertSame([[['loc' => 'https://site.example/veranstaltungen/t-5', 'mod' => '2026-09-01T08:00:00+00:00']], 'ausstello', 3], $sitemaps->renderer->calls);
        self::assertSame('<urlset/>', $sitemaps->sitemap);
        self::assertFalse($sitemaps->bad);
    }

    public function test_yoast_build_outOfRange_isBadSitemap(): void
    {
        Filters\expectApplied('wpseo_sitemap_entries_per_page')->andReturn(2);
        Functions\when('get_query_var')->justReturn('4');
        $sitemaps = self::yoastSitemaps();

        (new YoastSitemap(self::source(5), static fn (): object => $sitemaps))->build();

        self::assertTrue($sitemaps->bad);
        self::assertNull($sitemaps->sitemap);
    }

    // --- Rank Math ---

    public function test_rankMath_provider(): void
    {
        $rankMath = new RankMathSitemap(self::source(5));

        self::assertTrue($rankMath->handles_type('ausstello'));
        self::assertFalse($rankMath->handles_type('page'));
        self::assertSame([
            ['loc' => 'https://site.example/ausstello-sitemap.xml', 'lastmod' => '2026-09-01T08:00:00+00:00'],
            ['loc' => 'https://site.example/ausstello-sitemap2.xml', 'lastmod' => '2026-09-01T08:00:00+00:00'],
            ['loc' => 'https://site.example/ausstello-sitemap3.xml', 'lastmod' => '2026-09-01T08:00:00+00:00'],
        ], $rankMath->get_index_links(2));
        self::assertSame([
            ['loc' => 'https://site.example/veranstaltungen/t-3', 'mod' => '2026-09-01T08:00:00+00:00'],
            ['loc' => 'https://site.example/veranstaltungen/t-4', 'mod' => '2026-09-01T08:00:00+00:00'],
        ], $rankMath->get_sitemap_links('ausstello', 2, 2));
        self::assertSame([], $rankMath->get_sitemap_links('ausstello', 2, 4));
    }

    public function test_rankMath_noCacheForOwnSitemapAndIndex(): void
    {
        $rankMath = new RankMathSitemap(self::source(1));
        foreach (['ausstello' => false, '1' => false, 'page' => true] as $sitemap => $expected) {
            Functions\when('get_query_var')->justReturn($sitemap);
            self::assertSame($expected, $rankMath->caching(true), (string) $sitemap);
        }
    }

    /**
     * Wie WPSEO_Sitemaps: renderer->get_sitemap(), set_sitemap(), set_bad_sitemap().
     */
    private static function yoastSitemaps(): object
    {
        return new class () {
            public object $renderer;
            public ?string $sitemap = null;
            public bool $bad = false;

            public function __construct()
            {
                $this->renderer = new class () {
                    /** @var list<mixed> */
                    public array $calls = [];

                    /** @param list<array<string, string>> $links */
                    public function get_sitemap(array $links, string $type, int $page): string
                    {
                        $this->calls = [$links, $type, $page];

                        return '<urlset/>';
                    }
                };
            }

            public function set_sitemap(string $sitemap): void
            {
                $this->sitemap = $sitemap;
            }

            public function set_bad_sitemap(bool $bad): void
            {
                $this->bad = $bad;
            }
        };
    }
}
