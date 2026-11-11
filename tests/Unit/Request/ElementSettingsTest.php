<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Request;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Request\ElementSettings;

final class ElementSettingsTest extends TestCase
{
    public function test_listDefaults(): void
    {
        $settings = ElementSettings::fromBlockAttributes('list', []);

        self::assertSame('list', $settings->type);
        self::assertSame(10, $settings->perPage);
        self::assertTrue($settings->filterbar);
        self::assertSame([], $settings->preset);
    }

    public function test_teaserDefaults(): void
    {
        $settings = ElementSettings::fromBlockAttributes('teaser', []);

        self::assertSame(3, $settings->perPage);
    }

    public function test_detailHasNoSettings(): void
    {
        $settings = ElementSettings::fromBlockAttributes('detail', ['perPage' => 20, 'presetTags' => [1], 'hideFilterbar' => true]);

        self::assertEquals(ElementSettings::detail(), $settings);
        self::assertNull($settings->perPage);
        self::assertSame([], $settings->preset);
    }

    /**
     * @return iterable<string, array{string, mixed, int}>
     */
    public static function perPage(): iterable
    {
        yield 'Liste unten' => ['list', 5, 10];
        yield 'Liste oben' => ['list', 99, 50];
        yield 'Liste Text' => ['list', '20', 20];
        yield 'Liste Unsinn' => ['list', 'abc', 10];
        yield 'Teaser unten' => ['teaser', 0, 1];
        yield 'Teaser oben' => ['teaser', 30, 24];
        yield 'Teaser leer' => ['teaser', '', 3];
    }

    #[DataProvider('perPage')]
    public function test_perPageIsClampedLikeTheBackend(string $type, mixed $value, int $expected): void
    {
        self::assertSame($expected, ElementSettings::fromBlockAttributes($type, ['perPage' => $value])->perPage);
    }

    public function test_presetIdsAreCleaned(): void
    {
        $settings = ElementSettings::fromBlockAttributes('list', [
            'presetTags' => [3, '7', 3, 0, -1, 'x', 2.5, null],
            'excludeLocations' => ['4'],
            'presetPrimaryCategoryAnd' => true,
        ]);

        // Feste Reihenfolge der Arten; "alle muessen zutreffen" ohne Ids faellt weg.
        self::assertSame([
            'locations' => ['ids' => [], 'conjunctionAnd' => false, 'exclude' => [4]],
            'tags' => ['ids' => [3, 7], 'conjunctionAnd' => false, 'exclude' => []],
        ], $settings->preset);
    }

    public function test_unknownTypeIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ElementSettings::fromBlockAttributes('alles', []);
    }

    public function test_nonArrayPresetIsIgnored(): void
    {
        self::assertSame([], ElementSettings::fromBlockAttributes('list', ['presetTags' => '3,7'])->preset);
    }
}
