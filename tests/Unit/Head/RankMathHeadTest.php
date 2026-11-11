<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Head;

use Brain\Monkey\Functions;
use Werkraum\Ausstello\Head\RankMathHead;
use Werkraum\Ausstello\Request\PageState;
use Werkraum\Ausstello\Tests\Unit\Support\HeadFixture;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class RankMathHeadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\stubEscapeFunctions();
    }

    private static function head(PageState $state): RankMathHead
    {
        return new RankMathHead($state, static fn (): bool => true);
    }

    private static function printed(RankMathHead $head): string
    {
        ob_start();
        $head->printHead();

        return (string) ob_get_clean();
    }

    public function test_detail_titleDescriptionCanonical(): void
    {
        $head = self::head(HeadFixture::state(HeadFixture::detailHead()));

        self::assertSame('Rosenfuehrung - Gartenschau', $head->title('Termin - Gartenschau'));
        self::assertSame('Fuehrung durch den Rosengarten', $head->description(''));
        self::assertSame(HeadFixture::CANONICAL, $head->canonical('https://site.example/veranstaltungen/detail'));
        self::assertSame(['index' => 'index', 'follow' => 'follow'], $head->robots(['index' => 'index', 'follow' => 'follow']));
    }

    public function test_filteredList_noindex_canonicalOfUnfilteredList(): void
    {
        $head = self::head(HeadFixture::state(HeadFixture::filteredListHead(), 'Veranstaltungen', ['filter' => ['query' => 'a']]));

        self::assertSame(['index' => 'noindex', 'follow' => 'follow', 'max-snippet' => '-1'], $head->robots(['index' => 'index', 'follow' => 'follow', 'max-snippet' => '-1']));
        self::assertSame('https://site.example/veranstaltungen', $head->canonical('https://site.example/veranstaltungen'));
        self::assertSame('Veranstaltungen - Gartenschau', $head->title('Veranstaltungen - Gartenschau'));
    }

    public function test_robots_neverWeakened(): void
    {
        $head = self::head(HeadFixture::state(HeadFixture::detailHead()));

        self::assertSame(['index' => 'noindex', 'follow' => 'nofollow'], $head->robots(['index' => 'noindex', 'follow' => 'nofollow']));
    }

    public function test_listPage2_canonicalWithPage(): void
    {
        $state = HeadFixture::state([
            'title' => null, 'titleSuffix' => 'Seite 2', 'description' => null, 'canonical' => null,
            'robots' => 'index,follow', 'meta' => [], 'links' => [], 'jsonLd' => [],
        ], 'Veranstaltungen', ['page' => '2']);

        self::assertSame('https://site.example/veranstaltungen?page=2', self::head($state)->canonical('https://site.example/veranstaltungen'));
    }

    public function test_social_replacesWhatRankMathPrints_andOnlyThat(): void
    {
        $head = self::head(HeadFixture::state(HeadFixture::detailHead()));

        self::assertSame('Rosenfuehrung', $head->social('og:title', 'Termin - Gartenschau'));
        self::assertSame('website', $head->social('og:type', 'article'));
        self::assertSame('summary_large_image', $head->social('twitter:card', 'summary'));
        // Schluessel ohne Wert aus dem Backend bleiben, wie Rank Math sie ausgibt
        self::assertSame('Termin - Gartenschau', $head->social('twitter:title', 'Termin - Gartenschau'));

        $html = self::printed($head);
        foreach (['og:title', 'og:type', 'twitter:card'] as $printedByRankMath) {
            self::assertStringNotContainsString('"' . $printedByRankMath . '"', $html);
        }
        // Rank Math hat og:description und og:url (noch) nicht ausgegeben: wir schon
        self::assertStringContainsString('<meta property="og:description" content="Fuehrung durch den Rosengarten">', $html);
        self::assertStringContainsString('<meta property="og:url" content="' . HeadFixture::CANONICAL . '">', $html);
    }

    public function test_images_ownImagesInsteadOfPageImages(): void
    {
        $head = self::head(HeadFixture::state(HeadFixture::detailHead()));
        $image = new class () {
            /** @var list<array<string, mixed>> */
            public array $added = [];

            /** @param array<string, mixed> $attachment */
            public function add_image(array $attachment): void
            {
                $this->added[] = $attachment;
            }
        };
        $head->addImages($image);

        self::assertSame([
            ['url' => HeadFixture::IMAGE, 'width' => 1200, 'height' => 630, 'alt' => 'Rosen im Juni'],
            ['url' => HeadFixture::IMAGE_2],
        ], $image->added);
        self::assertTrue($head->skipPageImages(false));
    }

    public function test_images_printedByRankMath_notAgain(): void
    {
        $head = self::head(HeadFixture::state(HeadFixture::detailHead()));
        foreach (['og:image' => HeadFixture::IMAGE, 'og:image:width' => '1200', 'og:image:height' => '630', 'og:image:alt' => 'Rosen im Juni'] as $key => $content) {
            self::assertSame($content, $head->social($key, $content), 'Bildwerte setzt Rank Math aus addImages');
        }

        self::assertStringNotContainsString('og:image', self::printed($head));
    }

    public function test_images_withoutBackendImage_pageImagesStay(): void
    {
        $head = self::head(HeadFixture::state(HeadFixture::filteredListHead()));
        $image = new class () {
            public int $calls = 0;

            /** @param array<string, mixed> $attachment */
            public function add_image(array $attachment): void
            {
                $this->calls++;
            }
        };
        $head->addImages($image);

        self::assertSame(0, $image->calls);
        self::assertFalse($head->skipPageImages(false));
    }

    public function test_printHead_jsonLd(): void
    {
        $html = self::printed(self::head(HeadFixture::state(HeadFixture::detailHead())));

        self::assertStringContainsString('<script type="application/ld+json">{"@context":"https:\\/\\/schema.org","@type":"Event"', $html);
    }

    public function test_notResponsibleOrNoAusstello_everythingUnchanged(): void
    {
        foreach ([
            new RankMathHead(HeadFixture::state(HeadFixture::detailHead()), static fn (): bool => false),
            self::head(HeadFixture::emptyState()),
        ] as $head) {
            self::assertSame('Termin - Gartenschau', $head->title('Termin - Gartenschau'));
            self::assertSame('Seite', $head->description('Seite'));
            self::assertSame(['index' => 'index'], $head->robots(['index' => 'index']));
            self::assertSame('https://site.example/x', $head->canonical('https://site.example/x'));
            self::assertSame('article', $head->social('og:type', 'article'));
            self::assertFalse($head->skipPageImages(false));
            self::assertSame('', self::printed($head));
        }
    }
}
