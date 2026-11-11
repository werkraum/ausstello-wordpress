<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Sitemap;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Sitemap\SitemapItems;

/**
 * Port von TYPO3 Tests/Unit/Seo/SitemapItemsTest.php (e287f48).
 */
final class SitemapItemsTest extends TestCase
{
    public function test_mapsLocAndLastmod(): void
    {
        $items = SitemapItems::fromResponse(['items' => [
            ['loc' => 'https://k.example/d/a', 'lastmod' => '2026-09-01T10:00:00+02:00'],
            ['loc' => 'https://k.example/d/b', 'lastmod' => null],
            ['loc' => 'javascript:alert(1)', 'lastmod' => null],
            ['lastmod' => '2026-09-01T10:00:00+02:00'],
            ['loc' => 'https://k.example/d/c', 'lastmod' => 'gestern'],
        ]], 1790000000);

        self::assertCount(3, $items);
        self::assertSame(['loc' => 'https://k.example/d/a', 'lastMod' => 1788249600], $items[0]);
        self::assertSame(1790000000, $items[1]['lastMod'], 'ohne lastmod: Zeitpunkt des Abrufs statt 1970');
        self::assertSame(1790000000, $items[2]['lastMod'], 'unlesbares lastmod: Zeitpunkt des Abrufs');
    }

    public function test_missingLastmod_defaultsToNow(): void
    {
        $before = time();
        $items = SitemapItems::fromResponse(['items' => [['loc' => 'https://k.example/d/a']]]);

        self::assertGreaterThanOrEqual($before, $items[0]['lastMod']);
    }

    public function test_noResponse_isEmpty(): void
    {
        self::assertSame([], SitemapItems::fromResponse(null));
    }

    public function test_itemsNotAList_isEmpty(): void
    {
        self::assertSame([], SitemapItems::fromResponse(['items' => 'kaputt']));
    }
}
