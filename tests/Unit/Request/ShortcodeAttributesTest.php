<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Request;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Request\ElementSettings;
use Werkraum\Ausstello\Request\ShortcodeAttributes;

final class ShortcodeAttributesTest extends TestCase
{
    public function test_specExampleList(): void
    {
        $settings = ShortcodeAttributes::toSettings('list', [
            'per_page' => '10', 'filterbar' => '0', 'tags' => '3,7', 'tags_conjunction' => 'and', 'exclude_primary_category' => '1',
        ]);

        self::assertSame(10, $settings->perPage);
        self::assertFalse($settings->filterbar);
        self::assertSame([
            'tags' => ['ids' => [3, 7], 'conjunctionAnd' => true, 'exclude' => []],
            'primary_category' => ['ids' => [], 'conjunctionAnd' => false, 'exclude' => [1]],
        ], $settings->preset);
    }

    public function test_sameSettingsAsTheEquivalentBlock(): void
    {
        $fromShortcode = ShortcodeAttributes::toSettings('teaser', ['per_page' => '5', 'locations' => '2', 'exclude_tags' => '4,5']);
        $fromBlock = ElementSettings::fromBlockAttributes('teaser', ['perPage' => 5, 'presetLocations' => [2], 'excludeTags' => [4, 5]]);

        self::assertEquals($fromBlock, $fromShortcode);
    }

    public function test_emptyAttributesGiveDefaults(): void
    {
        self::assertEquals(ElementSettings::fromBlockAttributes('list', []), ShortcodeAttributes::toSettings('list', []));
        self::assertEquals(ElementSettings::fromBlockAttributes('list', []), ShortcodeAttributes::toSettings('list', ''));
    }

    public function test_unknownAttributesAndGarbageAreDropped(): void
    {
        $settings = ShortcodeAttributes::toSettings('list', [
            'per_page' => 'viele', 'tags' => 'abc', 'locations' => ' 3 , ,x, 3, -2, 0, 7 ', 'foo' => 'bar', 0 => 'positional',
            'tags_conjunction' => 'or', 'filterbar' => 'vielleicht',
        ]);

        self::assertSame(10, $settings->perPage);
        self::assertTrue($settings->filterbar);
        self::assertSame(['locations' => ['ids' => [3, 7], 'conjunctionAnd' => false, 'exclude' => []]], $settings->preset);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function filterbarValues(): iterable
    {
        yield '0' => ['0', false];
        yield 'false' => ['false', false];
        yield '1' => ['1', true];
        yield 'leer' => ['', true];
    }

    #[DataProvider('filterbarValues')]
    public function test_filterbar(string $value, bool $expected): void
    {
        self::assertSame($expected, ShortcodeAttributes::toSettings('list', ['filterbar' => $value])->filterbar);
    }

    public function test_filterbarOnlyCountsForTheList(): void
    {
        self::assertTrue(ShortcodeAttributes::toSettings('teaser', ['filterbar' => '0'])->filterbar);
        self::assertSame('[ausstello_teaser]', ShortcodeAttributes::fromSettings(ShortcodeAttributes::toSettings('teaser', ['filterbar' => '0'])));
    }

    public function test_detailIgnoresEverything(): void
    {
        $settings = ShortcodeAttributes::toSettings('detail', ['per_page' => '20', 'tags' => '1']);

        self::assertEquals(ElementSettings::detail(), $settings);
        self::assertSame('[ausstello_detail]', ShortcodeAttributes::fromSettings($settings));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function canonicalShortcodes(): iterable
    {
        yield 'Liste schlicht' => ['[ausstello_liste]'];
        yield 'Teaser schlicht' => ['[ausstello_teaser]'];
        yield 'Detail' => ['[ausstello_detail]'];
        yield 'Spec-Beispiel Liste' => ['[ausstello_liste per_page="20" filterbar="0" tags="3,7" tags_conjunction="and" exclude_primary_category="1"]'];
        yield 'Spec-Beispiel Teaser' => ['[ausstello_teaser per_page="5" locations="2"]'];
        yield 'alle Arten' => ['[ausstello_liste locations="1" exclude_locations="2" tags="3" exclude_tags="4" primary_category="5" primary_category_conjunction="and" secondary_category="6" exclude_secondary_category="7,8"]'];
    }

    #[DataProvider('canonicalShortcodes')]
    public function test_roundTripGivesTheSameShortcode(string $shortcode): void
    {
        self::assertSame($shortcode, ShortcodeAttributes::fromSettings(ShortcodeAttributes::toSettings(...self::parse($shortcode))));
    }

    public function test_defaultsAreLeftOut(): void
    {
        self::assertSame('[ausstello_liste]', ShortcodeAttributes::fromSettings(ShortcodeAttributes::toSettings('list', ['per_page' => '10', 'filterbar' => '1'])));
        self::assertSame('[ausstello_teaser]', ShortcodeAttributes::fromSettings(ShortcodeAttributes::toSettings('teaser', ['per_page' => '3'])));
    }

    public function test_messyInputGivesACleanShortcode(): void
    {
        $settings = ShortcodeAttributes::toSettings('list', ['tags' => ' 7, 3,7 ,0', 'foo' => 'bar', 'tags_conjunction' => 'and']);

        self::assertSame('[ausstello_liste tags="7,3" tags_conjunction="and"]', ShortcodeAttributes::fromSettings($settings));
    }

    public function test_conjunctionWithoutIdsIsLeftOut(): void
    {
        self::assertSame('[ausstello_liste]', ShortcodeAttributes::fromSettings(ShortcodeAttributes::toSettings('list', ['tags_conjunction' => 'and'])));
    }

    public function test_tagNames(): void
    {
        self::assertSame(['list' => 'ausstello_liste', 'teaser' => 'ausstello_teaser', 'detail' => 'ausstello_detail'], ShortcodeAttributes::TAGS);
    }

    /**
     * Einfacher Parser fuer die Testfaelle (in WordPress uebernimmt das shortcode_parse_atts).
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private static function parse(string $shortcode): array
    {
        preg_match('/^\[(\w+)(.*)\]$/', $shortcode, $m);
        preg_match_all('/(\w+)="([^"]*)"/', $m[2], $pairs, PREG_SET_ORDER);
        $atts = [];
        foreach ($pairs as $pair) {
            $atts[$pair[1]] = $pair[2];
        }

        return [(string) array_search($m[1], ShortcodeAttributes::TAGS, true), $atts];
    }
}
