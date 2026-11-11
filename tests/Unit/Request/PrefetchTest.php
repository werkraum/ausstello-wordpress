<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Request;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Client\FetchFailed;
use Werkraum\Ausstello\Client\FetchResult;
use Werkraum\Ausstello\Request\ListQueryBuilder;
use Werkraum\Ausstello\Request\PageInfo;
use Werkraum\Ausstello\Request\PageState;
use Werkraum\Ausstello\Request\Prefetch;
use Werkraum\Ausstello\Request\RequestContext;
use Werkraum\Ausstello\Tests\Unit\Client\EnvelopeTest;
use Werkraum\Ausstello\Tests\Unit\Support\Fixture;

final class PrefetchTest extends TestCase
{
    private Fixture $fixture;
    private PageState $state;

    /**
     * @param list<FetchResult|FetchFailed> $answers
     * @param array<string, mixed> $settings
     */
    private function prefetch(array $answers, array $settings = []): Prefetch
    {
        $this->fixture = new Fixture($answers, $settings);
        $this->state = new PageState();

        return new Prefetch($this->fixture->client(), Fixture::scanner(), new ListQueryBuilder(), $this->fixture->settings, $this->state, $this->fixture->log->log());
    }

    /**
     * @param array{path: string, list: bool, teaser: bool, detail: bool}|null $entry
     */
    private static function page(string $content, ?array $entry = null): PageInfo
    {
        return new PageInfo(4, 'Termin', $content, 'https://k.example/veranstaltungen/detail', $entry);
    }

    private const DETAIL_PAGE = '<!-- wp:ausstello/detail /-->';

    // --- Detail: Statusentscheidung wie EventController::detailAction ---

    public function test_detailIsFetchedFromTheAddressWithListPageAsBase(): void
    {
        $status = $this->prefetch([Fixture::ok(['head' => ['title' => 'Rosen', 'canonical' => 'https://k.example/veranstaltungen/detail/rosen']])], ['list_page_path' => '/veranstaltungen'])
            ->run(new RequestContext('/veranstaltungen/detail/rosen', [], 'rosen'), self::page(self::DETAIL_PAGE));

        self::assertSame(200, $status);
        self::assertSame(['termin/rosen?base=/veranstaltungen'], $this->fixture->requestedPaths());
        self::assertSame('Rosen', $this->state->headState()->title);
        self::assertNotNull($this->state->detail);
    }

    public function test_detailWithoutListPageHasNoBase(): void
    {
        $this->prefetch([Fixture::ok()])->run(new RequestContext('/d/rosen', [], 'rosen'), self::page(self::DETAIL_PAGE));

        self::assertSame(['termin/rosen'], $this->fixture->requestedPaths());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidSegments(): iterable
    {
        yield 'Zeilenumbruch im Pfad' => ['/veranstaltungen/detail/abc%0A', 'abc'];
        yield 'Unterstrich' => ['/veranstaltungen/detail/a_b', 'a_b'];
        yield '201 Zeichen' => ['/veranstaltungen/detail/' . str_repeat('a', 201), str_repeat('a', 201)];
        yield 'Markup' => ['/veranstaltungen/detail/%3Cscript%3E', '<script>'];
        yield 'Pfad passt nicht zur Query-Var' => ['/veranstaltungen/detail/abc', 'xyz'];
    }

    #[DataProvider('invalidSegments')]
    public function test_invalidSegmentIs404WithoutBackendCall(string $path, string $termin): void
    {
        $status = $this->prefetch([])->run(new RequestContext($path, [], $termin), self::page(self::DETAIL_PAGE));

        self::assertSame(404, $status);
        self::assertSame([], $this->fixture->fetcher->requested);
    }

    public function test_trailingSlashIsNotPartOfTheSegment(): void
    {
        $status = $this->prefetch([Fixture::ok()])->run(new RequestContext('/veranstaltungen/detail/abc/', [], 'abc'), self::page(self::DETAIL_PAGE));

        self::assertSame(200, $status);
    }

    public function test_detailPageWithoutSegmentIs404WithoutBackendCall(): void
    {
        $status = $this->prefetch([])->run(new RequestContext('/veranstaltungen/detail'), self::page(self::DETAIL_PAGE));

        self::assertSame(404, $status);
        self::assertSame([], $this->fixture->fetcher->requested);
    }

    public function test_extraDetailPageWithoutSegmentIs404(): void
    {
        $entry = ['path' => '/baukasten-termin', 'list' => false, 'teaser' => false, 'detail' => true];

        self::assertSame(404, $this->prefetch([])->run(new RequestContext('/baukasten-termin'), self::page('', $entry)));
    }

    public function test_backendDownIs503(): void
    {
        $status = $this->prefetch([new FetchFailed('down')])->run(new RequestContext('/d/rosen', [], 'rosen'), self::page(self::DETAIL_PAGE));

        self::assertSame(503, $status);
        self::assertSame(503, $this->state->status);
        self::assertFalse($this->state->headState()->rendered);
    }

    public function test_unknownTerminIs404(): void
    {
        $status = $this->prefetch([new FetchResult(404, (string) json_encode(EnvelopeTest::valid(['status' => 404])))])
            ->run(new RequestContext('/d/gibt-es-nicht', [], 'gibt-es-nicht'), self::page(self::DETAIL_PAGE));

        self::assertSame(404, $status);
    }

    public function test_detailFromTheAddressAlsoWithoutDetailElementInTheContent(): void
    {
        // Seitenbaukasten: Inhalt leer, Detail kommt allein aus der Adresse
        $status = $this->prefetch([Fixture::ok(['head' => ['title' => 'Rosen']])])->run(new RequestContext('/baukasten-termin/rosen', [], 'rosen'), self::page(''));

        self::assertSame(200, $status);
        self::assertSame('Rosen', $this->state->headState()->title);
    }

    // --- Liste und Teaser ---

    public function test_listAndTeaserFromTheContent(): void
    {
        $content = '<!-- wp:ausstello/teaser {"presetTags":[2]} /--><!-- wp:ausstello/liste /-->';
        $get = ['filter' => ['query' => 'Rose'], 'page' => '2'];

        $status = $this->prefetch([Fixture::ok(), Fixture::ok()])->run(new RequestContext('/themen/kinder/', $get), new PageInfo(5, 'Kinder', $content, 'https://k.example/themen/kinder'));

        self::assertSame(200, $status);
        self::assertSame([
            'liste?preset[tags][0]=2&view=teaser&perPage=3',
            'liste?filter[query]=Rose&page=2&perPage=10&base=/themen/kinder',
        ], $this->fixture->requestedPaths());
    }

    public function test_twoElementsWithTheSameQueryFetchOnce(): void
    {
        $content = '<!-- wp:ausstello/teaser /-->[ausstello_teaser]';

        $this->prefetch([Fixture::ok()])->run(new RequestContext('/'), new PageInfo(2, 'Start', $content, 'https://k.example/'));

        self::assertCount(1, $this->fixture->fetcher->requested);
    }

    public function test_unavailableListDoesNotChangeTheStatusOrHead(): void
    {
        $status = $this->prefetch([new FetchFailed('down')])->run(new RequestContext('/v'), new PageInfo(3, 'V', '<!-- wp:ausstello/liste /-->', 'https://k.example/v'));

        self::assertSame(200, $status);
        self::assertFalse($this->state->headState()->rendered);
    }

    public function test_listWithNotFoundStatusIsLogged(): void
    {
        $this->prefetch([new FetchResult(200, (string) json_encode(EnvelopeTest::valid(['status' => 404])))])
            ->run(new RequestContext('/v'), new PageInfo(3, 'V', '<!-- wp:ausstello/liste /-->', 'https://k.example/v'));

        self::assertCount(1, $this->fixture->log->withLevel('warning'));
    }

    public function test_detailAndTeaserOnOnePage_detailHeadWins(): void
    {
        $content = self::DETAIL_PAGE . '<!-- wp:ausstello/teaser /-->';

        $this->prefetch([
            Fixture::ok(['head' => ['title' => 'Rosen', 'canonical' => 'https://k.example/d/rosen']]),
            Fixture::ok(['head' => []]),
        ])->run(new RequestContext('/d/rosen', [], 'rosen'), self::page($content));

        self::assertSame('Rosen', $this->state->headState()->title);
        self::assertSame('https://k.example/d/rosen', $this->state->headState()->canonical);
    }

    public function test_detailPageWithListShowsTheListWithoutSegment(): void
    {
        $content = self::DETAIL_PAGE . '<!-- wp:ausstello/liste /-->';

        self::assertSame(200, $this->prefetch([Fixture::ok()])->run(new RequestContext('/veranstaltungen'), self::page($content)));
    }

    // --- Seitenbaukasten: Liste ausserhalb von post_content ---

    public function test_extraListPageWithoutScannedListGetsUrlRules(): void
    {
        $entry = ['path' => '/baukasten', 'list' => true, 'teaser' => false, 'detail' => false];

        $this->prefetch([])->run(new RequestContext('/baukasten', ['filter' => ['query' => 'a']]), new PageInfo(8, 'Baukasten', '', 'https://k.example/baukasten', $entry));

        $head = $this->state->headState();
        self::assertSame('noindex,follow', $head->robots);
        self::assertSame('https://k.example/baukasten', $head->canonical);
        self::assertSame([], $this->fixture->fetcher->requested);
    }

    public function test_extraListPageOnPageTwo(): void
    {
        $entry = ['path' => '/baukasten', 'list' => true, 'teaser' => false, 'detail' => false];

        $this->prefetch([])->run(new RequestContext('/baukasten', ['page' => '2']), new PageInfo(8, 'Baukasten', '', 'https://k.example/baukasten', $entry));

        self::assertSame('https://k.example/baukasten?page=2', $this->state->headState()->canonical);
        self::assertSame('Baukasten – Seite 2', $this->state->headState()->title);
    }

    public function test_pageWithoutElementsFetchesNothing(): void
    {
        $status = $this->prefetch([])->run(new RequestContext('/impressum'), new PageInfo(9, 'Impressum', '<p>Impressum</p>', 'https://k.example/impressum'));

        self::assertSame(200, $status);
        self::assertSame([], $this->fixture->fetcher->requested);
        self::assertFalse($this->state->headState()->rendered);
    }
}
