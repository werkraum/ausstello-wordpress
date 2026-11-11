<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Admin\BackendCheck;

final class BackendCheckTest extends TestCase
{
    private const HOME = 'https://site.example';

    public function test_matchesPrefix(): void
    {
        self::assertNull(BackendCheck::problem('https://site.example/veranstaltungen/rosen-1', self::HOME, '/veranstaltungen/', ['/veranstaltungen/detail']));
    }

    public function test_matchesDetailPage(): void
    {
        self::assertNull(BackendCheck::problem('https://site.example/veranstaltungen/detail/rosen-1', self::HOME, null, ['/veranstaltungen/detail']));
    }

    public function test_noDataNoProblem(): void
    {
        self::assertNull(BackendCheck::problem(null, self::HOME, null, []));
    }

    public function test_otherHost(): void
    {
        $problem = BackendCheck::problem('https://andere.example/veranstaltungen/rosen-1', self::HOME, '/veranstaltungen/', []);

        self::assertNotNull($problem);
        self::assertStringContainsString('andere.example', $problem);
        self::assertStringContainsString('site.example', $problem);
    }

    public function test_pathWithoutDetailPage(): void
    {
        $problem = BackendCheck::problem('https://site.example/termine/rosen-1', self::HOME, '/veranstaltungen/', ['/veranstaltungen/detail']);

        self::assertNotNull($problem);
        self::assertStringContainsString('/termine/', $problem);
    }

    public function test_homeInSubdirectory(): void
    {
        self::assertNull(BackendCheck::problem('https://site.example/wp/veranstaltungen/rosen-1', 'https://site.example/wp', '/veranstaltungen/', []));
    }

    public function test_detailPagePathCaseAndEncoding(): void
    {
        self::assertNull(BackendCheck::problem('https://site.example/Veranstaltungen/Detail/rosen-1', self::HOME, null, ['/veranstaltungen/detail']));
    }
}
