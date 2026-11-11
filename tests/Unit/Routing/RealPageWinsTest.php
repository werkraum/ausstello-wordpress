<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Routing;

use Brain\Monkey\Functions;
use Werkraum\Ausstello\Routing\RealPageWins;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class RealPageWinsTest extends TestCase
{
    /** @var array<string, \WP_Post> */
    private array $pages = [];

    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('get_page_by_path')->alias(fn (string $path): ?\WP_Post => $this->pages[$path] ?? null);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['wp']);
        parent::tearDown();
    }

    private function request(string $path): void
    {
        $wp = new \WP();
        $wp->request = $path;
        $GLOBALS['wp'] = $wp;
    }

    private function page(string $path, int $id, string $status = 'publish'): void
    {
        $this->pages[$path] = new \WP_Post((object) ['ID' => $id, 'post_type' => 'page', 'post_status' => $status]);
    }

    public function test_realSubpageWinsAgainstThePrefixRule(): void
    {
        $this->page('veranstaltungen/anfahrt', 22);
        $this->request('veranstaltungen/anfahrt');

        $vars = (new RealPageWins())->filter(['page_id' => '21', 'ausstello_termin' => 'anfahrt', 'page' => '2']);

        self::assertSame(['pagename' => 'veranstaltungen/anfahrt', 'page' => '2'], $vars);
    }

    public function test_detailPageItselfUnderThePrefixIsAPageCallWithoutTermin(): void
    {
        $this->page('veranstaltungen/detail', 21);
        $this->request('veranstaltungen/detail');

        self::assertSame(['pagename' => 'veranstaltungen/detail'], (new RealPageWins())->filter(['page_id' => '21', 'ausstello_termin' => 'detail']));
    }

    public function test_terminWithoutRealPageStays(): void
    {
        $this->request('veranstaltungen/detail/rosen');
        $vars = ['page_id' => '21', 'ausstello_termin' => 'rosen'];

        self::assertSame($vars, (new RealPageWins())->filter($vars));
    }

    public function test_unpublishedPageDoesNotWin(): void
    {
        $this->page('veranstaltungen/entwurf', 30, 'draft');
        $this->request('veranstaltungen/entwurf');
        $vars = ['page_id' => '21', 'ausstello_termin' => 'entwurf'];

        self::assertSame($vars, (new RealPageWins())->filter($vars));
    }

    public function test_requestsWithoutTerminAreUntouched(): void
    {
        Functions\expect('get_page_by_path')->never();
        $this->request('impressum');

        self::assertSame(['pagename' => 'impressum'], (new RealPageWins())->filter(['pagename' => 'impressum']));
    }
}
