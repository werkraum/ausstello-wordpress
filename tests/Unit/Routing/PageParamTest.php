<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Pages\PageRegistry;
use Werkraum\Ausstello\Routing\PageParam;

final class PageParamTest extends TestCase
{
    private function registry(): PageRegistry
    {
        return PageRegistry::fromArray([
            2 => ['path' => '/', 'list' => true, 'teaser' => false, 'detail' => false],
            3 => ['path' => '/veranstaltungen', 'list' => true, 'teaser' => false, 'detail' => false],
            4 => ['path' => '/veranstaltungen/detail', 'list' => false, 'teaser' => false, 'detail' => true],
        ]);
    }

    public function test_removesPageOnAusstelloPagesByName(): void
    {
        self::assertSame(['pagename' => 'veranstaltungen'], PageParam::strip(['pagename' => 'veranstaltungen', 'page' => '2'], $this->registry(), 0));
    }

    public function test_removesPageOnDetailAddresses(): void
    {
        $vars = ['page_id' => '4', 'ausstello_termin' => 'abc', 'page' => '2'];

        self::assertSame(['page_id' => '4', 'ausstello_termin' => 'abc'], PageParam::strip($vars, $this->registry(), 0));
    }

    public function test_removesPageOnTheStaticFrontPage(): void
    {
        self::assertSame([], PageParam::strip(['page' => '2'], $this->registry(), 2));
    }

    public function test_keepsPageEverywhereElse(): void
    {
        $registry = $this->registry();

        self::assertSame(['pagename' => 'impressum', 'page' => '2'], PageParam::strip(['pagename' => 'impressum', 'page' => '2'], $registry, 0));
        self::assertSame(['page' => '2'], PageParam::strip(['page' => '2'], $registry, 0), 'Startseite zeigt Beitraege');
        self::assertSame(['page' => '2'], PageParam::strip(['page' => '2'], $registry, 9), 'Startseite ist keine ausstello-Seite');
        self::assertSame(['name' => 'hallo-welt', 'page' => '2'], PageParam::strip(['name' => 'hallo-welt', 'page' => '2'], $registry, 2));
    }

    public function test_withoutPageNothingChanges(): void
    {
        self::assertSame(['pagename' => 'veranstaltungen'], PageParam::strip(['pagename' => 'veranstaltungen'], $this->registry(), 0));
    }
}
