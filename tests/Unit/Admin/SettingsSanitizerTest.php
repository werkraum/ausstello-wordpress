<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Admin\SettingsSanitizer;

final class SettingsSanitizerTest extends TestCase
{
    public function test_detailPage_keepsOnlyThePage(): void
    {
        self::assertSame(['pageId' => 7], SettingsSanitizer::detailPage(['pageId' => '7']));
        // Ein frueher von Hand eingetragenes Praefix faellt beim Speichern weg
        self::assertSame(['pageId' => 7], SettingsSanitizer::detailPage(['prefix' => '/termine/', 'pageId' => 7]));
        self::assertSame(['pageId' => 0], SettingsSanitizer::detailPage(['pageId' => 'x']));
        self::assertSame(['pageId' => 0], SettingsSanitizer::detailPage('kaputt'));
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
