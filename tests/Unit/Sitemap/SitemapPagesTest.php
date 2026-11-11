<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Sitemap;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Sitemap\SitemapPages;

final class SitemapPagesTest extends TestCase
{
    public function test_count(): void
    {
        self::assertSame(0, SitemapPages::count(0, 1000));
        self::assertSame(1, SitemapPages::count(1, 1000));
        self::assertSame(1, SitemapPages::count(1000, 1000));
        self::assertSame(4, SitemapPages::count(3964, 1000));
        self::assertSame(2, SitemapPages::count(3964, 2000));
        self::assertSame(3, SitemapPages::count(3, 0), 'Unsinn als Seitengroesse: 1 je Datei');
    }

    public function test_slice(): void
    {
        $items = range(1, 25);
        self::assertSame(range(1, 10), SitemapPages::slice($items, 1, 10));
        self::assertSame(range(21, 25), SitemapPages::slice($items, 3, 10));
        self::assertSame([], SitemapPages::slice($items, 4, 10));
        self::assertSame([], SitemapPages::slice($items, 0, 10));
        self::assertSame([], SitemapPages::slice($items, -1, 10));
    }

    public function test_fileName_firstWithoutNumber(): void
    {
        self::assertSame('ausstello-sitemap.xml', SitemapPages::fileName(1));
        self::assertSame('ausstello-sitemap2.xml', SitemapPages::fileName(2));
    }

    public function test_w3c(): void
    {
        self::assertSame('2026-09-01T08:00:00+00:00', SitemapPages::w3c(1788249600));
    }
}
