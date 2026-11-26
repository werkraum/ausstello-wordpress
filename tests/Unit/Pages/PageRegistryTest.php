<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Pages;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Pages\PageRegistry;
use Werkraum\Ausstello\Pages\PageScanner;
use Werkraum\Ausstello\Pages\PageSource;
use Werkraum\Ausstello\Tests\Unit\Support\WpShortcodes;

final class PageRegistryTest extends TestCase
{
    /** @var array<int, array{content: string, path: string, published: bool}> */
    private array $pages = [];

    private function source(): PageSource
    {
        $pages = $this->pages;

        return new class ($pages) implements PageSource {
            /**
             * @param array<int, array{content: string, path: string, published: bool}> $pages
             */
            public function __construct(private array $pages)
            {
            }

            public function candidatePages(): array
            {
                $candidates = [];
                foreach ($this->pages as $id => $page) {
                    if ($page['published'] && (str_contains($page['content'], 'ausstello') || str_contains($page['content'], 'wp:block'))) {
                        $candidates[] = ['id' => $id, 'content' => $page['content']];
                    }
                }

                return $candidates;
            }

            public function publishedPage(int $id): ?array
            {
                $page = $this->pages[$id] ?? null;

                return $page !== null && $page['published'] ? ['id' => $id, 'content' => $page['content']] : null;
            }

            public function path(int $id): string
            {
                return $this->pages[$id]['path'] ?? '';
            }
        };
    }

    private function page(int $id, string $path, string $content, bool $published = true): void
    {
        $this->pages[$id] = ['content' => $content, 'path' => $path, 'published' => $published];
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function build(array $settings = []): PageRegistry
    {
        $source = $this->source();
        $scanner = new PageScanner(
            static fn (string $c): array => (new \WP_Block_Parser())->parse($c),
            static fn (int $id): ?string => null,
            static fn (string $t): array => WpShortcodes::parseAtts($t),
        );

        return PageRegistry::build($source, $scanner, new Settings($settings));
    }

    private function seed(): void
    {
        $this->page(2, '/', '<!-- wp:ausstello/teaser /-->');
        $this->page(3, '/veranstaltungen', '<!-- wp:ausstello/liste /-->');
        $this->page(4, '/veranstaltungen/detail', '<!-- wp:ausstello/detail /--><!-- wp:ausstello/detail /-->');
        $this->page(5, '/veranstaltungen/anfahrt', '<p>Anfahrt mit dem Bus</p>');
        $this->page(6, '/klassisch', '[ausstello_liste] [ausstello_teaser]');
        $this->page(7, '/entwurf', '<!-- wp:ausstello/liste /-->', false);
        $this->page(8, '/baukasten', '');
        $this->page(9, '/baukasten-termin', '');
        $this->page(10, '/ueber-ausstello', '<p>Wir nutzen ausstello.</p>');
    }

    public function test_findsPublishedPagesWithElements(): void
    {
        $this->seed();

        $registry = $this->build();

        self::assertSame([
            2 => ['path' => '/', 'list' => false, 'teaser' => true, 'detail' => false],
            3 => ['path' => '/veranstaltungen', 'list' => true, 'teaser' => false, 'detail' => false],
            4 => ['path' => '/veranstaltungen/detail', 'list' => false, 'teaser' => false, 'detail' => true],
            6 => ['path' => '/klassisch', 'list' => true, 'teaser' => true, 'detail' => false],
        ], $registry->toArray());
    }

    public function test_extraPagesAddTheirType(): void
    {
        $this->seed();

        $registry = $this->build(['extra_pages' => [
            ['pageId' => 8, 'type' => 'list'],
            ['pageId' => 9, 'type' => 'detail'],
            ['pageId' => 3, 'type' => 'detail'],
            ['pageId' => 7, 'type' => 'list'],
            ['pageId' => 99, 'type' => 'list'],
        ]]);

        $pages = $registry->toArray();
        self::assertSame(['path' => '/baukasten', 'list' => true, 'teaser' => false, 'detail' => false], $pages[8]);
        self::assertSame(['path' => '/baukasten-termin', 'list' => false, 'teaser' => false, 'detail' => true], $pages[9]);
        self::assertSame(['path' => '/veranstaltungen', 'list' => true, 'teaser' => false, 'detail' => true], $pages[3]);
        self::assertArrayNotHasKey(7, $pages, 'Entwurf zaehlt nicht');
        self::assertArrayNotHasKey(99, $pages, 'geloeschte Seite zaehlt nicht');
    }

    public function test_detailOnlyPages_areNotFoundWithoutTermin(): void
    {
        $this->seed();

        // Seite 3 hat Liste und Detail: ohne Termin zeigt sie die Liste, bleibt also in der Sitemap
        $registry = $this->build(['extra_pages' => [['pageId' => 9, 'type' => 'detail'], ['pageId' => 3, 'type' => 'detail']]]);

        self::assertSame([4, 9], $registry->detailOnlyPages());
    }

    public function test_listPages_withoutTeaserOnlyPages(): void
    {
        $this->seed();

        self::assertSame([3 => '/veranstaltungen', 6 => '/klassisch', 8 => '/baukasten'], $this->build(['extra_pages' => [['pageId' => 8, 'type' => 'list']]])->listPages());
    }

    public function test_detailPages(): void
    {
        $this->seed();

        self::assertSame([4 => '/veranstaltungen/detail', 9 => '/baukasten-termin'], $this->build(['extra_pages' => [['pageId' => 9, 'type' => 'detail']]])->detailPages());
    }

    /**
     * @return iterable<string, array{string, int|null}>
     */
    public static function paths(): iterable
    {
        yield 'genau' => ['/veranstaltungen', 3];
        yield 'mit Schraegstrich' => ['/veranstaltungen/', 3];
        yield 'ohne fuehrenden Schraegstrich' => ['veranstaltungen', 3];
        yield 'Grossbuchstaben' => ['/Veranstaltungen', 3];
        yield 'Startseite' => ['/', 2];
        yield 'leer ist Startseite' => ['', 2];
        yield 'Unterseite ohne Element' => ['/veranstaltungen/anfahrt', null];
        yield 'Termin unter der Detailseite' => ['/veranstaltungen/detail/abc', null];
        yield 'unbekannt' => ['/foo', null];
    }

    #[DataProvider('paths')]
    public function test_pageByPath(string $path, ?int $expected): void
    {
        $this->seed();
        $registry = $this->build();

        self::assertSame($expected, $registry->pageByPath($path));
        self::assertSame($expected !== null, $registry->isAusstelloPath($path));
    }

    public function test_encodedPathsMatchRegardlessOfHexCase(): void
    {
        $this->page(11, '/m%c3%bcnchen', '<!-- wp:ausstello/liste /-->');
        $registry = $this->build();

        self::assertSame(11, $registry->pageByPath('/m%C3%BCnchen'));
        self::assertSame(11, $registry->pageByPath('/münchen'));
    }

    public function test_hashChangesOnlyWithDetailPagesOrTheirPaths(): void
    {
        $this->seed();
        $before = $this->build()->hash();

        $this->page(12, '/neue-liste', '<!-- wp:ausstello/liste /-->');
        self::assertSame($before, $this->build()->hash(), 'neue Liste braucht keine neuen Rewrite-Regeln');

        $this->page(4, '/termine/detail', '<!-- wp:ausstello/detail /-->');
        $moved = $this->build()->hash();
        self::assertNotSame($before, $moved, 'Detailseite verschoben');

        $this->page(13, '/zweites-detail', '[ausstello_detail]');
        self::assertNotSame($moved, $this->build()->hash(), 'neue Detailseite');
    }

    public function test_roundTripThroughTheOption(): void
    {
        $this->seed();
        $registry = $this->build();

        $restored = PageRegistry::fromArray($registry->toArray());

        self::assertSame($registry->toArray(), $restored->toArray());
        self::assertSame($registry->hash(), $restored->hash());
    }

    public function test_brokenOptionGivesAnEmptyRegistry(): void
    {
        self::assertSame([], PageRegistry::fromArray('kaputt')->toArray());
        self::assertSame([], PageRegistry::fromArray([3 => 'x', 'a' => ['path' => '/a'], 4 => ['path' => 5]])->toArray());
        self::assertFalse(PageRegistry::fromArray(null)->isAusstelloPath('/'));
    }
}
