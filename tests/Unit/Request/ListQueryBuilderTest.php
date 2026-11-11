<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Request;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Request\ElementSettings;
use Werkraum\Ausstello\Request\ListQueryBuilder;

/**
 * Port von TYPO3 Tests/Unit/Plugin/ListQueryBuilderTest.php (Stand e287f48),
 * dazu exclude_*, base ohne Schraegstrich und Teaser ohne Besucherparameter.
 */
final class ListQueryBuilderTest extends TestCase
{
    /**
     * @param array<string, mixed> $get
     * @return array<string, mixed>
     */
    private function build(ElementSettings $settings, array $get = [], string $path = '/veranstaltungen'): array
    {
        return (new ListQueryBuilder())->build($settings, $get, $path);
    }

    private static function list(?int $perPage = null, bool $filterbar = true): ElementSettings
    {
        return ElementSettings::fromBlockAttributes('list', ['perPage' => $perPage, 'hideFilterbar' => !$filterbar]);
    }

    // --- portiert aus TYPO3 ---

    public function test_plainList(): void
    {
        self::assertSame(['perPage' => 10, 'base' => '/veranstaltungen'], $this->build(self::list()));
    }

    public function test_passesVisitorFilterAndPageThrough(): void
    {
        $query = $this->build(self::list(), ['filter' => ['tags' => ['1', '2'], 'query' => 'Rose'], 'page' => '3', 'utm_source' => 'x', 'tx_other' => ['a' => 1]]);

        self::assertSame(['filter' => ['tags' => ['1', '2'], 'query' => 'Rose'], 'page' => '3', 'perPage' => 10, 'base' => '/veranstaltungen'], $query);
    }

    public function test_passesGarbageUnchanged_theBackendSanitizes(): void
    {
        $query = $this->build(self::list(), ['filter' => 'x', 'page' => 'abc']);

        self::assertSame('x', $query['filter']);
        self::assertSame('abc', $query['page']);
    }

    public function test_presets(): void
    {
        $settings = ElementSettings::fromBlockAttributes('list', [
            'presetTags' => [4, 5], 'presetTagsAnd' => true,
            'presetLocations' => [7], 'presetLocationsAnd' => false,
            'presetSecondaryCategory' => [9],
        ]);

        self::assertSame(['locations' => [7], 'tags' => [4, 5], 'tags_conjunction' => 'and', 'secondary_category' => [9]], $this->build($settings)['preset']);
    }

    public function test_teaserAndPageSize(): void
    {
        $query = $this->build(ElementSettings::fromBlockAttributes('teaser', ['perPage' => 3]));

        self::assertSame('teaser', $query['view']);
        self::assertSame(3, $query['perPage']);
    }

    public function test_hiddenFilterbar_dropsTheVisitorFilterAndTheBar(): void
    {
        $query = $this->build(self::list(filterbar: false), ['filter' => ['query' => 'x'], 'page' => '2']);

        self::assertSame('0', $query['filterbar']);
        self::assertArrayNotHasKey('filter', $query);
        self::assertSame('2', $query['page']);
    }

    public function test_basePathIsTheCurrentPath(): void
    {
        self::assertSame('/themen/kinder', $this->build(self::list(), [], '/themen/kinder')['base']);
    }

    public function test_unknownFilterKeysAreDropped_valuesStayUnchanged(): void
    {
        $query = $this->build(self::list(), ['filter' => [
            'query' => 'Rose', 'startDate' => '2026-10-01', 'locations' => ['4'], 'tags' => 'x',
            'primary_category' => ['1'], 'secondary_category' => ['2'], 'utm' => 'a', 'foo' => ['b' => 'c'],
        ]]);

        self::assertSame([
            'query' => 'Rose', 'startDate' => '2026-10-01', 'locations' => ['4'], 'tags' => 'x',
            'primary_category' => ['1'], 'secondary_category' => ['2'],
        ], $query['filter']);
    }

    // --- neu fuer WordPress ---

    public function test_excludePresets(): void
    {
        $settings = ElementSettings::fromBlockAttributes('list', ['presetTags' => [1], 'excludeTags' => [3, 4], 'excludePrimaryCategory' => [2]]);

        self::assertSame(['tags' => [1], 'exclude_tags' => [3, 4], 'exclude_primary_category' => [2]], $this->build($settings)['preset']);
    }

    public function test_excludeEndsUpAsPresetArrayInTheUrl(): void
    {
        $query = $this->build(ElementSettings::fromBlockAttributes('list', ['excludeTags' => [3]]));

        self::assertSame('preset%5Bexclude_tags%5D%5B0%5D=3&perPage=10&base=%2Fveranstaltungen', http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function paths(): iterable
    {
        yield 'ohne Schraegstrich' => ['/veranstaltungen', '/veranstaltungen'];
        yield 'mit Schraegstrich' => ['/veranstaltungen/', '/veranstaltungen'];
        yield 'mehrere' => ['/themen/kinder//', '/themen/kinder'];
        yield 'Startseite' => ['/', '/'];
        yield 'leer' => ['', '/'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('paths')]
    public function test_baseHasNoTrailingSlash(string $path, string $expected): void
    {
        self::assertSame($expected, $this->build(self::list(), [], $path)['base']);
    }

    public function test_teaserIgnoresAllVisitorParametersAndHasNoBase(): void
    {
        $settings = ElementSettings::fromBlockAttributes('teaser', ['presetTags' => [2]]);

        $query = $this->build($settings, ['filter' => ['query' => 'x'], 'page' => '4', 'view' => 'list', 'perPage' => '50']);

        self::assertSame(['preset' => ['tags' => [2]], 'view' => 'teaser', 'perPage' => 3], $query);
    }

    public function test_teaserIgnoresHiddenFilterbar(): void
    {
        $settings = ElementSettings::fromBlockAttributes('teaser', ['hideFilterbar' => true]);

        self::assertArrayNotHasKey('filterbar', $this->build($settings));
    }

    public function test_multipleValuesStayAList(): void
    {
        $query = $this->build(self::list(), ['filter' => ['tags' => ['1', '2', '3']]]);

        self::assertSame(['1', '2', '3'], $query['filter']['tags']);
    }

    public function test_detailIsNotAList(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->build(ElementSettings::detail());
    }
}
