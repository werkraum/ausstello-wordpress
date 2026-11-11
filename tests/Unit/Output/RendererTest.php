<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Output;

use Brain\Monkey\Functions;
use Werkraum\Ausstello\Client\Envelope;
use Werkraum\Ausstello\Client\FetchFailed;
use Werkraum\Ausstello\Client\FetchResult;
use Werkraum\Ausstello\Head\HeadState;
use Werkraum\Ausstello\Output\Renderer;
use Werkraum\Ausstello\Request\ElementSettings;
use Werkraum\Ausstello\Request\ListQueryBuilder;
use Werkraum\Ausstello\Request\PageState;
use Werkraum\Ausstello\Request\RequestContext;
use Werkraum\Ausstello\Tests\Unit\Support\Fixture;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class RendererTest extends TestCase
{
    private Fixture $fixture;
    private PageState $state;
    /** @var list<HeadState> */
    private array $late = [];
    private bool $editor = false;

    protected function setUp(): void
    {
        parent::setUp();
        Functions\stubTranslationFunctions();
        Functions\stubEscapeFunctions();
        $this->state = new PageState();
    }

    /**
     * @param list<FetchResult|FetchFailed> $answers
     */
    private function renderer(array $answers = []): Renderer
    {
        $this->fixture = new Fixture($answers);

        return new Renderer(
            $this->fixture->client(),
            new ListQueryBuilder(),
            $this->state,
            $this->fixture->log->log(),
            static fn (): RequestContext => new RequestContext('/baukasten', ['page' => '2']),
            function (HeadState $s): void {
                $this->late[] = $s;
            },
            fn (): bool => $this->editor,
        );
    }

    public function test_detailOutputsTheEnvelopeHtmlOnce(): void
    {
        $this->state->detail = new Envelope(true, 200, '<h1>Rosen</h1>', [], [], 60);
        $renderer = $this->renderer();

        self::assertSame('<h1>Rosen</h1>', $renderer->render(ElementSettings::detail()));
        self::assertSame('', $renderer->render(ElementSettings::detail()), 'zweites Detail-Element: nur ein h1');
    }

    public function test_detailWithBackendDownShowsAHintOnce(): void
    {
        $this->state->detail = Envelope::unavailable();
        $renderer = $this->renderer();

        self::assertStringContainsString('ausstello-unavailable', $renderer->render(ElementSettings::detail()));
        self::assertSame('', $renderer->render(ElementSettings::detail()));
    }

    public function test_detailWithoutEnvelopeIsEmptyOnTheSiteAndAPlaceholderInTheEditor(): void
    {
        $renderer = $this->renderer();
        self::assertSame('', $renderer->render(ElementSettings::detail()));

        $this->editor = true;
        self::assertStringContainsString('Hier erscheint der Termin', $renderer->render(ElementSettings::detail()));
    }

    public function test_listFromPageStateIsNotFetchedAgain(): void
    {
        $this->state->context = new RequestContext('/veranstaltungen');
        $settings = ElementSettings::fromBlockAttributes('list', []);
        $query = (new ListQueryBuilder())->build($settings, [], '/veranstaltungen');
        $this->state->remember(PageState::key('list', $query), new Envelope(true, 200, '<div>Liste</div>', [], [], 60));

        self::assertSame('<div>Liste</div>', $this->renderer([])->render($settings));
        self::assertSame([], $this->fixture->fetcher->requested);
        self::assertSame([], $this->late);
    }

    public function test_listUnavailableShowsTheMessage(): void
    {
        $html = $this->renderer([new FetchFailed('down')])->render(ElementSettings::fromBlockAttributes('list', []));

        self::assertSame('<div class="ausstello"><p class="ausstello-unavailable">Termine derzeit nicht verfügbar.</p></div>', $html);
        self::assertSame([], $this->late);
    }

    public function test_fallbackFetchesWithTheRequestAndEnqueuesAssetsLate(): void
    {
        $answer = Fixture::ok(['html' => '<div>Baukasten</div>', 'assets' => ['css' => ['https://b.example/a.css'], 'js' => [['src' => 'https://b.example/a.js', 'type' => 'module']], 'inlineCss' => '.a{}']]);

        $html = $this->renderer([$answer])->render(ElementSettings::fromBlockAttributes('list', []));

        self::assertSame('<div>Baukasten</div>', $html);
        self::assertSame(['liste?page=2&perPage=10&base=/baukasten'], $this->fixture->requestedPaths());
        self::assertCount(1, $this->late);
        self::assertSame(['ausstello-css-' . md5('https://b.example/a.css') => 'https://b.example/a.css'], $this->late[0]->css);
        self::assertSame('.a{}', $this->late[0]->inlineCss);
    }

    public function test_fallbackTwiceFetchesOnce(): void
    {
        $renderer = $this->renderer([Fixture::ok()]);
        $renderer->render(ElementSettings::fromBlockAttributes('teaser', []));
        $renderer->render(ElementSettings::fromBlockAttributes('teaser', []));

        self::assertCount(1, $this->fixture->fetcher->requested);
    }

    public function test_listNotFoundStillOutputsTheHtmlAndLogs(): void
    {
        $html = $this->renderer([Fixture::ok(['status' => 404, 'html' => '<div>leer</div>'])])->render(ElementSettings::fromBlockAttributes('list', []));

        self::assertSame('<div>leer</div>', $html);
        self::assertCount(1, $this->fixture->log->withLevel('warning'));
    }
}
