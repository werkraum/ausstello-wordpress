<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Admin\BackendCheck;

final class BackendCheckTest extends TestCase
{
    private const HOME = 'https://site.example';
    private const AUTO = ['prefix' => '', 'pageId' => 0];
    private const DETAIL = [4 => '/veranstaltungen/detail'];

    public function test_automaticPrefixWithTheOnlyDetailPage_isFine(): void
    {
        self::assertSame([], BackendCheck::problems('https://site.example/veranstaltungen/rosen-1', self::HOME, self::AUTO, '/veranstaltungen/', self::DETAIL));
    }

    public function test_backendLinksToTheDetailPageItself_isFine(): void
    {
        self::assertSame([], BackendCheck::problems('https://site.example/Veranstaltungen/Detail/rosen-1', self::HOME, self::AUTO, '/Veranstaltungen/Detail/', self::DETAIL));
    }

    public function test_matchingManualPrefix_isFine(): void
    {
        self::assertSame([], BackendCheck::problems('https://site.example/veranstaltungen/rosen-1', self::HOME, ['prefix' => '/veranstaltungen/', 'pageId' => 4], '/veranstaltungen/', self::DETAIL));
        self::assertSame([], BackendCheck::problems('https://site.example/wp/veranstaltungen/rosen-1', 'https://site.example/wp', ['prefix' => '/veranstaltungen/', 'pageId' => 4], null, self::DETAIL));
    }

    public function test_otherDomain(): void
    {
        $problems = BackendCheck::problems('https://andere.example/veranstaltungen/rosen-1', self::HOME, self::AUTO, null, self::DETAIL);

        self::assertCount(1, $problems);
        self::assertFalse($problems[0]['field']);
        self::assertStringContainsString('andere.example', $problems[0]['message']);
        self::assertStringContainsString('site.example', $problems[0]['message']);
    }

    public function test_nothingDetectedAndNoManualPrefix_asksForManualEntry(): void
    {
        $problems = BackendCheck::problems(null, self::HOME, self::AUTO, null, self::DETAIL);

        self::assertCount(1, $problems);
        self::assertTrue($problems[0]['field']);
        self::assertStringContainsString('von Hand eintragen', $problems[0]['message']);
        self::assertStringContainsString('1:1', $problems[0]['message']);
    }

    public function test_manualPrefixDiffersFromBackend(): void
    {
        $problems = BackendCheck::problems('https://site.example/termine/rosen-1', self::HOME, ['prefix' => '/veranstaltungen/', 'pageId' => 4], '/termine/', self::DETAIL);

        self::assertCount(1, $problems);
        self::assertTrue($problems[0]['field']);
        self::assertStringContainsString('/termine/', $problems[0]['message']);
        self::assertStringContainsString('1:1', $problems[0]['message']);
    }

    public function test_manualPrefixDiffersFromLastDetected_withoutCurrentEvents(): void
    {
        $problems = BackendCheck::problems(null, self::HOME, ['prefix' => '/veranstaltungen/', 'pageId' => 4], '/termine/', self::DETAIL);

        self::assertCount(1, $problems);
        self::assertStringContainsString('/termine/', $problems[0]['message']);
    }

    public function test_noDetailPage(): void
    {
        $problems = BackendCheck::problems('https://site.example/veranstaltungen/rosen-1', self::HOME, self::AUTO, '/veranstaltungen/', []);

        self::assertCount(1, $problems);
        self::assertStringContainsString('ausstello Detail-Seite', $problems[0]['message']);
    }

    public function test_severalDetailPages_needAChoice(): void
    {
        $pages = [...self::DETAIL, 9 => '/baukasten-termin'];
        $problems = BackendCheck::problems('https://site.example/veranstaltungen/rosen-1', self::HOME, self::AUTO, '/veranstaltungen/', $pages);

        self::assertCount(1, $problems);
        self::assertStringContainsString('Bitte die Detail-Seite wählen', $problems[0]['message']);
        self::assertSame([], BackendCheck::problems('https://site.example/veranstaltungen/rosen-1', self::HOME, ['prefix' => '', 'pageId' => 4], '/veranstaltungen/', $pages));
    }

    public function test_rootPrefix_isNotSupported(): void
    {
        $problems = BackendCheck::problems('https://site.example/rosen-1', self::HOME, self::AUTO, '/', self::DETAIL);

        self::assertCount(1, $problems);
        self::assertStringContainsString('direkt unter der Domain', $problems[0]['message']);
    }

    public function test_backLinkToAListPage_isFine(): void
    {
        $lists = [3 => '/veranstaltungen'];

        self::assertSame([], BackendCheck::listProblems('https://site.example/veranstaltungen', self::HOME, $lists));
        self::assertSame([], BackendCheck::listProblems('https://site.example/Veranstaltungen/', self::HOME, $lists));
        self::assertSame([], BackendCheck::listProblems('https://site.example/wp/veranstaltungen', 'https://site.example/wp/', $lists));
        self::assertSame([], BackendCheck::listProblems('https://site.example/', self::HOME, [2 => '/']));
    }

    public function test_backLinkMissing(): void
    {
        $problems = BackendCheck::listProblems(null, self::HOME, [3 => '/veranstaltungen']);

        self::assertCount(1, $problems);
        self::assertFalse($problems[0]['field']);
        self::assertStringContainsString('keine Listen-URL', $problems[0]['message']);
    }

    public function test_backLinkToAPageWithoutList(): void
    {
        $problems = BackendCheck::listProblems('https://site.example/termine', self::HOME, [3 => '/veranstaltungen']);

        self::assertCount(1, $problems);
        self::assertStringContainsString('https://site.example/termine', $problems[0]['message']);
    }

    public function test_backLinkOnAnotherDomain_isLeftToTheDomainCheck(): void
    {
        self::assertSame([], BackendCheck::listProblems('https://andere.example/termine', self::HOME, [3 => '/veranstaltungen']));
    }
}
