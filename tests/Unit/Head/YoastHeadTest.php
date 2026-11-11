<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Head;

use Brain\Monkey\Functions;
use Werkraum\Ausstello\Head\YoastHead;
use Werkraum\Ausstello\Request\PageState;
use Werkraum\Ausstello\Tests\Unit\Support\HeadFixture;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class YoastHeadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\stubEscapeFunctions();
    }

    /**
     * Was Yoast fuer die Seite "Termin" erzeugt haette (Indexable_Presentation).
     */
    private static function presentation(): \stdClass
    {
        $p = new \stdClass();
        $p->title = 'Termin - Gartenschau';
        $p->meta_description = '';
        $p->canonical = 'https://site.example/veranstaltungen/detail';
        $p->permalink = 'https://site.example/veranstaltungen/detail';
        $p->robots = ['index' => 'index', 'follow' => 'follow', 'max-snippet' => 'max-snippet:-1'];
        $p->open_graph_type = 'article';
        $p->open_graph_title = 'Termin - Gartenschau';
        $p->open_graph_description = '';
        $p->open_graph_url = 'https://site.example/veranstaltungen/detail';
        $p->open_graph_images = [];
        $p->twitter_card = 'summary';

        return $p;
    }

    private static function head(PageState $state): YoastHead
    {
        return new YoastHead($state, static fn (): bool => true);
    }

    public function test_detail_replacesValuesInPresentation(): void
    {
        $p = self::presentation();
        self::head(HeadFixture::state(HeadFixture::detailHead()))->presentation($p);

        self::assertSame('Rosenfuehrung - Gartenschau', $p->title);
        self::assertSame('Fuehrung durch den Rosengarten', $p->meta_description);
        self::assertSame(HeadFixture::CANONICAL, $p->canonical);
        // Yoasts Schema-Graph (WebPage @id) haengt am Permalink
        self::assertSame(HeadFixture::CANONICAL, $p->permalink);
        self::assertSame('website', $p->open_graph_type);
        self::assertSame('Rosenfuehrung', $p->open_graph_title);
        self::assertSame('Fuehrung durch den Rosengarten', $p->open_graph_description);
        self::assertSame(HeadFixture::CANONICAL, $p->open_graph_url);
        self::assertSame('summary_large_image', $p->twitter_card);
        // index,follow des Backends verschaerft nichts
        self::assertSame(['index' => 'index', 'follow' => 'follow', 'max-snippet' => 'max-snippet:-1'], $p->robots);
    }

    public function test_detail_imagesReplacePagesImages_firstWithSize(): void
    {
        $p = self::presentation();
        $p->open_graph_images = ['https://site.example/seite.jpg' => ['url' => 'https://site.example/seite.jpg']];
        self::head(HeadFixture::state(HeadFixture::detailHead()))->presentation($p);

        self::assertSame([
            HeadFixture::IMAGE => ['url' => HeadFixture::IMAGE, 'width' => 1200, 'height' => 630],
            HeadFixture::IMAGE_2 => ['url' => HeadFixture::IMAGE_2],
        ], $p->open_graph_images);
    }

    public function test_titleTemplate_replacesTitleVariable(): void
    {
        $p = self::presentation();
        $p->title = '%%title%% %%page%% %%sep%% %%sitename%%';
        self::head(HeadFixture::state(HeadFixture::detailHead()))->presentation($p);

        self::assertSame('Rosenfuehrung %%page%% %%sep%% %%sitename%%', $p->title);
    }

    public function test_robotsArray_appliesBeforePresentationFilter(): void
    {
        // Yoasts wp_robots-Anbindung holt die Presentation ohne wpseo_frontend_presentation
        $p = self::presentation();
        $p->title = 'Veranstaltungen - Gartenschau';
        $p->canonical = 'https://site.example/veranstaltungen';
        $head = self::head(HeadFixture::state(HeadFixture::filteredListHead(), 'Veranstaltungen', ['filter' => ['query' => 'a']]));

        $robots = $head->robotsArray(['index' => 'index', 'follow' => 'follow'], $p);

        self::assertSame(['index' => 'noindex', 'follow' => 'follow'], $robots);
        self::assertSame('noindex', $p->robots['index']);
        // spaeter noch einmal ueber den Filter: nichts doppelt
        $head->presentation($p);
        self::assertSame('Veranstaltungen - Gartenschau', $p->title);
    }

    public function test_robotsArray_unchangedWithoutAusstello(): void
    {
        self::assertSame(['index' => 'index'], self::head(HeadFixture::emptyState())->robotsArray(['index' => 'index'], self::presentation()));
    }

    public function test_appliedOnlyOnce_perPresentation(): void
    {
        $p = self::presentation();
        $head = self::head(HeadFixture::state(HeadFixture::detailHead()));
        $head->presentation($p);
        $head->presentation($p);

        self::assertSame('Rosenfuehrung - Gartenschau', $p->title);
    }

    public function test_filteredList_noindexKeepsFollow_canonicalOfUnfilteredList(): void
    {
        $p = self::presentation();
        $p->title = 'Veranstaltungen - Gartenschau';
        $p->canonical = 'https://site.example/veranstaltungen';
        $state = HeadFixture::state(HeadFixture::filteredListHead(), 'Veranstaltungen', ['filter' => ['query' => 'a']]);
        self::head($state)->presentation($p);

        self::assertSame('noindex', $p->robots['index']);
        self::assertSame('follow', $p->robots['follow']);
        // Yoast laesst den Canonical auf noindex-Seiten selbst weg
        self::assertSame('https://site.example/veranstaltungen', $p->canonical);
        self::assertSame('Veranstaltungen - Gartenschau', $p->title);
    }

    public function test_robots_neverWeakened(): void
    {
        $p = self::presentation();
        $p->robots = ['index' => 'noindex', 'follow' => 'nofollow'];
        self::head(HeadFixture::state(HeadFixture::detailHead()))->presentation($p);

        self::assertSame(['index' => 'noindex', 'follow' => 'nofollow'], $p->robots);
    }

    public function test_listPage2_canonicalWithPage_titleWithSuffix(): void
    {
        $p = self::presentation();
        $p->title = 'Veranstaltungen - Gartenschau';
        $p->canonical = 'https://site.example/veranstaltungen';
        $state = HeadFixture::state([
            'title' => null, 'titleSuffix' => 'Seite 2', 'description' => null, 'canonical' => null,
            'robots' => 'index,follow', 'meta' => [], 'links' => [['rel' => 'prev', 'href' => 'https://site.example/veranstaltungen']], 'jsonLd' => [],
        ], 'Veranstaltungen', ['page' => '2']);
        self::head($state)->presentation($p);

        self::assertSame('https://site.example/veranstaltungen?page=2', $p->canonical);
        self::assertSame('Veranstaltungen – Seite 2 - Gartenschau', $p->title);
    }

    public function test_notResponsibleOrNoAusstello_presentationUnchanged(): void
    {
        foreach ([
            new YoastHead(HeadFixture::state(HeadFixture::detailHead()), static fn (): bool => false),
            self::head(HeadFixture::emptyState()),
        ] as $head) {
            $p = self::presentation();
            $head->presentation($p);
            self::assertEquals(self::presentation(), $p);
        }
    }

    public function test_status404_presentationUnchanged(): void
    {
        $state = HeadFixture::state(HeadFixture::detailHead());
        $state->status = 404;
        $p = self::presentation();
        self::head($state)->presentation($p);

        self::assertEquals(self::presentation(), $p);
    }

    public function test_printHead_onlyWhatYoastDoesNotPrint(): void
    {
        $head = self::head(HeadFixture::state(HeadFixture::detailHead()));
        $head->presentation(self::presentation());

        ob_start();
        $head->printHead();
        $html = (string) ob_get_clean();

        self::assertStringContainsString('<meta property="og:image:alt" content="Rosen im Juni">', $html);
        self::assertStringContainsString('<script type="application/ld+json">{"@context":"https:\\/\\/schema.org","@type":"Event"', $html);
        foreach (['og:title', 'og:description', 'og:url', 'og:type', '"og:image"', 'og:image:width', 'twitter:card', 'name="description"'] as $printedByYoast) {
            self::assertStringNotContainsString($printedByYoast, $html);
        }
    }

    public function test_printHead_withoutPresentation_printsEverything(): void
    {
        // Yoast hat den Filter nicht aufgerufen (Ausgabe abgeschaltet): nichts geht verloren
        $head = self::head(HeadFixture::state(HeadFixture::detailHead()));
        ob_start();
        $head->printHead();
        $html = (string) ob_get_clean();

        self::assertStringContainsString('<meta property="og:title" content="Rosenfuehrung">', $html);
        self::assertStringContainsString('<meta name="description" content="Fuehrung durch den Rosengarten">', $html);
    }

    public function test_printHead_nothingWithoutAusstello(): void
    {
        ob_start();
        self::head(HeadFixture::emptyState())->printHead();
        self::assertSame('', ob_get_clean());
    }
}
