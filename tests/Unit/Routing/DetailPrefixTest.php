<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Routing\DetailPrefix;

final class DetailPrefixTest extends TestCase
{
    private const HOME = 'https://site.example/';

    public function test_detect_takesEverythingBeforeTheLastSegment(): void
    {
        self::assertSame(['prefix' => '/veranstaltungen/', 'host' => 'site.example', 'foreign' => false], DetailPrefix::detect('https://site.example/veranstaltungen/rosen-1', self::HOME));
        self::assertSame('/programm/termine/', DetailPrefix::detect('https://Site.Example/programm/termine/rosen-1/', self::HOME)['prefix']);
        self::assertSame('/', DetailPrefix::detect('https://site.example/rosen-1', self::HOME)['prefix']);
    }

    public function test_detect_subdirectoryInstall_isRelativeToHome(): void
    {
        self::assertSame('/veranstaltungen/', DetailPrefix::detect('https://site.example/wp/veranstaltungen/rosen-1', 'https://site.example/wp')['prefix']);
    }

    public function test_detect_otherDomain_stillHasThePath(): void
    {
        // Staging gegen das Live-Backend: Pfad gilt, die Domain meldet BackendCheck
        self::assertSame(['prefix' => '/veranstaltungen/', 'host' => 'andere.example', 'foreign' => true], DetailPrefix::detect('https://andere.example/veranstaltungen/rosen-1', self::HOME));
        // Unterordner nur bei gleicher Domain abziehen
        self::assertSame('/wp/veranstaltungen/', DetailPrefix::detect('https://andere.example/wp/veranstaltungen/rosen-1', 'https://site.example/wp')['prefix']);
    }

    public function test_detect_unreadable(): void
    {
        self::assertNull(DetailPrefix::detect('kaputt', self::HOME)['prefix']);
    }

    public function test_resolve_withTheOnlyDetailPage(): void
    {
        $resolved = DetailPrefix::resolve(0, '/veranstaltungen/', [7 => '/veranstaltungen/detail']);

        self::assertSame(['prefix' => '/veranstaltungen/', 'pageId' => 7, 'mapping' => ['prefix' => '/veranstaltungen/', 'pageId' => 7]], $resolved);
    }

    public function test_resolve_severalDetailPages_needAChoice(): void
    {
        $pages = [7 => '/veranstaltungen/detail', 9 => '/baukasten-termin'];

        self::assertSame(['prefix' => '/veranstaltungen/', 'pageId' => null, 'mapping' => null], DetailPrefix::resolve(0, '/veranstaltungen/', $pages));
        self::assertSame(['prefix' => '/veranstaltungen/', 'pageId' => 9], DetailPrefix::resolve(9, '/veranstaltungen/', $pages)['mapping']);
    }

    public function test_resolve_chosenPageWithoutDetailBlock_fallsBack(): void
    {
        self::assertSame(['prefix' => '/veranstaltungen/', 'pageId' => 7], DetailPrefix::resolve(42, '/veranstaltungen/', [7 => '/veranstaltungen/detail'])['mapping']);
    }

    public function test_resolve_prefixIsADetailPagePath_needsNoExtraRule(): void
    {
        $resolved = DetailPrefix::resolve(9, '/Veranstaltungen/Detail/', [7 => '/veranstaltungen/detail', 9 => '/baukasten-termin']);

        self::assertSame(['prefix' => '/Veranstaltungen/Detail/', 'pageId' => 7, 'mapping' => null], $resolved);
    }

    public function test_resolve_nothingKnown(): void
    {
        self::assertSame(['prefix' => null, 'pageId' => null, 'mapping' => null], DetailPrefix::resolve(7, null, [7 => '/termin']));
    }

    public function test_resolve_rootPrefix_getsNoRule(): void
    {
        self::assertNull(DetailPrefix::resolve(0, '/', [7 => '/termin'])['mapping']);
    }
}
