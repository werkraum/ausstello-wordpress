<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Head;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Head\CanonicalPage;

final class CanonicalPageTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_withPage_appendsOnlyPagesAboveOne(string $url, mixed $page, string $expected): void
    {
        self::assertSame($expected, CanonicalPage::withPage($url, $page));
    }

    /**
     * @return iterable<string, array{string, mixed, string}>
     */
    public static function cases(): iterable
    {
        $base = 'https://example.org/veranstaltungen';
        yield 'page 2' => [$base, '2', $base . '?page=2'];
        yield 'existing query' => [$base . '?L=1', '3', $base . '?L=1&page=3'];
        yield 'fragment kept last' => [$base . '#x', '2', $base . '?page=2#x'];
        yield 'leading zero normalised' => [$base, '02', $base . '?page=2'];
        yield 'page 1' => [$base, '1', $base];
        yield 'page 0' => [$base, '0', $base];
        yield 'missing' => [$base, null, $base];
        yield 'not a number' => [$base, 'abc', $base];
        yield 'negative' => [$base, '-2', $base];
        yield 'array' => [$base, ['2'], $base];
        yield 'too long' => [$base, '1234567890', $base];
        yield 'max page' => [$base, '10000', $base . '?page=10000'];
        yield 'above max page' => [$base, '10001', $base];
        yield 'empty url' => ['', '2', ''];
    }
}
