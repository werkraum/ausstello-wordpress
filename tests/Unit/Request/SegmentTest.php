<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Request;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Request\Segment;

/**
 * Port von TYPO3 Tests/Unit/Routing/PassthroughSegmentMapperTest.php (Stand e287f48).
 */
final class SegmentTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function valid(): iterable
    {
        yield 'slug' => ['rosenschnitt-im-auenpark-2026-05-12'];
        yield 'Ziffern' => ['12345'];
        yield 'Grossbuchstaben' => ['Konzert-ABC'];
        yield 'genau 200 Zeichen' => [str_repeat('a', 200)];
    }

    #[DataProvider('valid')]
    public function test_acceptsASlug(string $value): void
    {
        self::assertTrue(Segment::isValid($value));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function hostile(): iterable
    {
        yield 'traversal' => ['../x'];
        yield 'markup' => ['<script>'];
        yield 'slash' => ['a/b'];
        yield 'query' => ['a?b=c'];
        yield 'empty' => [''];
        yield 'too long' => [str_repeat('a', 201)];
        yield 'umlaut' => ['Rosengärten'];
        yield 'underscore' => ['a_b'];
        yield 'trailing newline' => ["abc\n"];
        yield 'leading newline' => ["\nabc"];
        yield 'space' => ['a b'];
        yield 'percent' => ['a%20b'];
        yield 'null byte' => ["abc\0"];
    }

    #[DataProvider('hostile')]
    public function test_rejectsEverythingElse(string $value): void
    {
        self::assertFalse(Segment::isValid($value));
    }
}
