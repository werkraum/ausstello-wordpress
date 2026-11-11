<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Output;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Output\Blocks;
use Werkraum\Ausstello\Pages\PageScanner;
use Werkraum\Ausstello\Request\ElementSettings;

/**
 * block.json und ElementSettings::fromBlockAttributes muessen dieselben Namen und
 * Vorgaben kennen - sonst gehen Einstellungen aus dem Editor unbemerkt verloren.
 */
final class BlockMetadataTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function metadata(string $dir): array
    {
        $data = json_decode((string) file_get_contents(dirname(__DIR__, 3) . '/blocks/' . $dir . '/block.json'), true, 32, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function blocks(): iterable
    {
        foreach (Blocks::DIRECTORIES as $dir => $type) {
            yield $dir => [$dir, $type];
        }
    }

    #[DataProvider('blocks')]
    public function test_nameCategoryAndTypeMatch(string $dir, string $type): void
    {
        $meta = self::metadata($dir);

        self::assertSame('ausstello/' . $dir, $meta['name']);
        self::assertSame($type, PageScanner::BLOCKS[$meta['name']]);
        self::assertSame('ausstello', $meta['category']);
        self::assertSame('ausstello', $meta['textdomain']);
        self::assertSame(Blocks::EDITOR_SCRIPT, $meta['editorScript']);
        self::assertFalse($meta['supports']['html']);
    }

    public function test_titlesAsInTheSpec(): void
    {
        self::assertSame('ausstello Liste', self::metadata('liste')['title']);
        self::assertSame('ausstello Teaser Liste', self::metadata('teaser')['title']);
        self::assertSame('ausstello Detail-Seite', self::metadata('detail')['title']);
    }

    #[DataProvider('blocks')]
    public function test_defaultsGiveTheSameSettingsAsNoAttributes(string $dir, string $type): void
    {
        $defaults = [];
        foreach (self::metadata($dir)['attributes'] as $name => $attribute) {
            $defaults[$name] = $attribute['default'];
        }

        self::assertEquals(ElementSettings::fromBlockAttributes($type, []), ElementSettings::fromBlockAttributes($type, $defaults));
    }

    #[DataProvider('blocks')]
    public function test_everyAttributeIsReadBySettings(string $dir, string $type): void
    {
        if ($type === 'detail') {
            self::assertSame([], self::metadata($dir)['attributes']);

            return;
        }
        foreach (self::metadata($dir)['attributes'] as $name => $attribute) {
            $value = match ($attribute['type']) {
                'integer' => $type === 'list' ? 20 : 5,
                'boolean' => true,
                'array' => [7],
                default => self::fail('Unerwarteter Attributtyp bei ' . $name),
            };
            // "alle muessen zutreffen" wirkt nur mit ausgewaehlten Ids
            $base = str_ends_with($name, 'And') ? [substr($name, 0, -3) => [7]] : [];
            self::assertNotEquals(
                ElementSettings::fromBlockAttributes($type, $base),
                ElementSettings::fromBlockAttributes($type, [$name => $value] + $base),
                $name . ' wird nicht gelesen'
            );
        }
    }

    public function test_listHasPageSizeAndFilterbar_teaserOnlyPageSize(): void
    {
        $list = self::metadata('liste')['attributes'];
        $teaser = self::metadata('teaser')['attributes'];

        self::assertSame(10, $list['perPage']['default']);
        self::assertArrayHasKey('hideFilterbar', $list);
        self::assertSame(3, $teaser['perPage']['default']);
        self::assertArrayNotHasKey('hideFilterbar', $teaser);
    }
}
