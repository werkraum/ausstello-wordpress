<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Pages;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Pages\FoundElement;
use Werkraum\Ausstello\Pages\PageScanner;
use Werkraum\Ausstello\Request\ElementSettings;
use Werkraum\Ausstello\Request\ShortcodeAttributes;
use Werkraum\Ausstello\Tests\Unit\Support\WpShortcodes;

/**
 * Mit dem echten Block-Parser von WordPress (tests/stubs/wordpress).
 */
final class PageScannerTest extends TestCase
{
    /** @var array<int, string> wiederverwendbare Bloecke (wp_block) nach Id */
    private array $patterns = [];
    /** @var list<int> */
    private array $loaded = [];

    private function scanner(): PageScanner
    {
        return new PageScanner(
            static fn (string $content): array => (new \WP_Block_Parser())->parse($content),
            function (int $id): ?string {
                $this->loaded[] = $id;

                return $this->patterns[$id] ?? null;
            },
            static fn (string $text): array => WpShortcodes::parseAtts($text),
        );
    }

    /**
     * @return list<string>
     */
    private function types(string $content): array
    {
        return array_map(static fn (FoundElement $e): string => $e->type, $this->scanner()->scan($content));
    }

    public function test_simpleBlockWithAttributes(): void
    {
        $found = $this->scanner()->scan('<!-- wp:ausstello/liste {"perPage":20,"hideFilterbar":true,"presetTags":[3,7],"presetTagsAnd":true,"excludeLocations":[2]} /-->');

        self::assertCount(1, $found);
        self::assertSame('list', $found[0]->type);
        self::assertEquals(ElementSettings::fromBlockAttributes('list', [
            'perPage' => 20, 'hideFilterbar' => true, 'presetTags' => [3, 7], 'presetTagsAnd' => true, 'excludeLocations' => [2],
        ]), $found[0]->settings);
    }

    public function test_allThreeBlocks(): void
    {
        self::assertSame(['list', 'teaser', 'detail'], $this->types(
            '<!-- wp:ausstello/liste /--><!-- wp:ausstello/teaser {"perPage":3} /--><!-- wp:ausstello/detail /-->'
        ));
    }

    public function test_nestedInGroupAndColumns(): void
    {
        $content = <<<'HTML'
            <!-- wp:group --><div class="wp-block-group">
            <!-- wp:columns --><div class="wp-block-columns">
            <!-- wp:column --><div class="wp-block-column"><!-- wp:ausstello/teaser /--></div><!-- /wp:column -->
            <!-- wp:column --><div class="wp-block-column"><!-- wp:group --><div><!-- wp:ausstello/liste {"perPage":15} /--></div><!-- /wp:group --></div><!-- /wp:column -->
            </div><!-- /wp:columns -->
            </div><!-- /wp:group -->
            HTML;

        $found = $this->scanner()->scan($content);

        self::assertSame(['teaser', 'list'], array_map(static fn (FoundElement $e): string => $e->type, $found));
        self::assertSame(15, $found[1]->settings->perPage);
    }

    public function test_reusableBlockIsLoadedAndScanned(): void
    {
        $this->patterns[12] = '<!-- wp:paragraph --><p>Termine</p><!-- /wp:paragraph --><!-- wp:ausstello/teaser {"presetLocations":[4]} /-->';

        $found = $this->scanner()->scan('<!-- wp:block {"ref":12} /-->');

        self::assertSame(['teaser'], array_map(static fn (FoundElement $e): string => $e->type, $found));
        self::assertSame([4], $found[0]->settings->preset['locations']['ids']);
        self::assertSame([12], $this->loaded);
    }

    public function test_shortcodeInsideAReusableBlock(): void
    {
        $this->patterns[12] = '<!-- wp:shortcode -->[ausstello_liste per_page="20"]<!-- /wp:shortcode -->';

        self::assertSame(['list'], $this->types('<!-- wp:block {"ref":12} /-->'));
    }

    public function test_reusableBlockReferencingItselfEnds(): void
    {
        $this->patterns[12] = '<!-- wp:ausstello/teaser /--><!-- wp:block {"ref":12} /-->';

        $found = $this->scanner()->scan('<!-- wp:block {"ref":12} /-->');

        self::assertCount(PageScanner::MAX_DEPTH, $found);
        self::assertCount(PageScanner::MAX_DEPTH, $this->loaded);
    }

    public function test_missingOrBrokenReusableBlockIsIgnored(): void
    {
        self::assertSame([], $this->types('<!-- wp:block {"ref":99} /--><!-- wp:block {"ref":"x"} /--><!-- wp:block /-->'));
        self::assertSame([99], $this->loaded);
    }

    public function test_shortcodesWithAttributes(): void
    {
        $found = $this->scanner()->scan('[ausstello_liste per_page="20" filterbar="0" tags="3,7" tags_conjunction="and" exclude_primary_category="1"]');

        self::assertCount(1, $found);
        self::assertEquals(ShortcodeAttributes::toSettings('list', [
            'per_page' => '20', 'filterbar' => '0', 'tags' => '3,7', 'tags_conjunction' => 'and', 'exclude_primary_category' => '1',
        ]), $found[0]->settings);
    }

    public function test_shortcodesInClassicHtml(): void
    {
        $content = "<h2>Termine</h2>\n<p>[ausstello_teaser per_page='5' locations=2]</p>\n<p>Alle:</p>\n[ausstello_liste]\n[ausstello_detail /]";

        $found = $this->scanner()->scan($content);

        self::assertSame(['teaser', 'list', 'detail'], array_map(static fn (FoundElement $e): string => $e->type, $found));
        self::assertSame(5, $found[0]->settings->perPage);
        self::assertSame([2], $found[0]->settings->preset['locations']['ids']);
    }

    public function test_shortcodesInsideBlocks(): void
    {
        self::assertSame(['list', 'detail'], $this->types(
            '<!-- wp:shortcode -->[ausstello_liste]<!-- /wp:shortcode --><!-- wp:paragraph --><p>[ausstello_detail]</p><!-- /wp:paragraph -->'
        ));
    }

    public function test_escapedAndSimilarShortcodesAreNotElements(): void
    {
        self::assertSame([], $this->types('[[ausstello_liste]] [ausstello_listen] [ausstello_liste-x] [ausstello] ausstello_liste'));
    }

    public function test_twoDetailElements(): void
    {
        self::assertSame(['detail', 'detail'], $this->types('<!-- wp:ausstello/detail /--><!-- wp:ausstello/detail /-->'));
    }

    public function test_noElements(): void
    {
        self::assertSame([], $this->types(''));
        self::assertSame([], $this->types('<!-- wp:paragraph --><p>Impressum</p><!-- /wp:paragraph -->'));
    }

    public function test_otherPluginsBlocksAreIgnored(): void
    {
        self::assertSame([], $this->types('<!-- wp:ausstellung/liste /--><!-- wp:core/ausstello /-->'));
    }

    public function test_contentWithoutAusstelloSkipsParsing(): void
    {
        $parsed = 0;
        $scanner = new PageScanner(
            static function (string $content) use (&$parsed): array {
                ++$parsed;

                return [];
            },
            static fn (int $id): ?string => null,
            static fn (string $text): array => [],
        );

        self::assertSame([], $scanner->scan('<!-- wp:paragraph --><p>Impressum</p><!-- /wp:paragraph -->'));
        self::assertSame(0, $parsed);
    }
}
