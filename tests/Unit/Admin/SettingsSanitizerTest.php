<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Admin\SettingsSanitizer;

final class SettingsSanitizerTest extends TestCase
{
    public function test_prefix_isNormalized(): void
    {
        foreach (['veranstaltungen', '/veranstaltungen', 'veranstaltungen/', ' /veranstaltungen/ ', '//veranstaltungen//'] as $input) {
            self::assertSame(['prefix' => '/veranstaltungen/', 'pageId' => 7], SettingsSanitizer::prefixMapping(['prefix' => $input, 'pageId' => '7']), $input);
        }
        self::assertSame(['prefix' => '/programm/termine/', 'pageId' => 7], SettingsSanitizer::prefixMapping(['prefix' => 'programm/termine', 'pageId' => 7]));
    }

    public function test_prefix_emptyOrWithoutPage_isAutomatic(): void
    {
        self::assertSame(['prefix' => '', 'pageId' => 7], SettingsSanitizer::prefixMapping(['prefix' => '', 'pageId' => 7]));
        self::assertSame(['prefix' => '', 'pageId' => 7], SettingsSanitizer::prefixMapping(['prefix' => ' / ', 'pageId' => 7]));
        self::assertSame(['prefix' => '/veranstaltungen/', 'pageId' => 0], SettingsSanitizer::prefixMapping(['prefix' => 'veranstaltungen', 'pageId' => 0]));
        self::assertSame(['prefix' => '/veranstaltungen/', 'pageId' => 0], SettingsSanitizer::prefixMapping(['prefix' => 'veranstaltungen', 'pageId' => 'x']));
        self::assertSame(['prefix' => '', 'pageId' => 0], SettingsSanitizer::prefixMapping('kaputt'));
    }

    public function test_prefix_invalidCharacters_isNull(): void
    {
        foreach ([
            ['prefix' => 'ver anstaltungen', 'pageId' => 7],
            ['prefix' => 'a/../b', 'pageId' => 7],
            ['prefix' => '<script>', 'pageId' => 7],
            ['prefix' => 'https://evil.example/x', 'pageId' => 7],
        ] as $input) {
            self::assertNull(SettingsSanitizer::prefixMapping($input), (string) json_encode($input));
        }
    }

    public function test_extraPages(): void
    {
        self::assertSame([
            ['pageId' => 8, 'type' => 'list'],
            ['pageId' => 9, 'type' => 'detail'],
        ], SettingsSanitizer::extraPages([
            ['pageId' => '8', 'type' => 'list'],
            ['pageId' => '', 'type' => 'list'],
            ['pageId' => '9', 'type' => 'detail'],
            ['pageId' => '8', 'type' => 'detail'],
            ['pageId' => '10', 'type' => 'teaser'],
            'x',
        ]));
        self::assertSame([], SettingsSanitizer::extraPages(null));
    }

    public function test_numbers(): void
    {
        self::assertSame('2.5', SettingsSanitizer::timeout('2,5'));
        self::assertSame('3', SettingsSanitizer::timeout('0'));
        self::assertSame('3', SettingsSanitizer::timeout('abc'));
        self::assertSame('60', SettingsSanitizer::timeout('500'), 'hoechstens 60 s');
        self::assertSame(0, SettingsSanitizer::cacheLifetime('0'));
        self::assertSame(600, SettingsSanitizer::cacheLifetime(' 600 '));
        self::assertSame(300, SettingsSanitizer::cacheLifetime('-5'));
        self::assertSame(300, SettingsSanitizer::cacheLifetime(''));
        self::assertSame(12, SettingsSanitizer::pageId('12'));
        self::assertSame(0, SettingsSanitizer::pageId('-1'));
        self::assertSame('1', SettingsSanitizer::flag('1'));
        self::assertSame('0', SettingsSanitizer::flag(null));
    }
}
