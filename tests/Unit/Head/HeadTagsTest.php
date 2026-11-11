<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Head;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Head\HeadTags;

final class HeadTagsTest extends TestCase
{
    private const HEAD = [
        'title' => 'Rosen',
        'titleSuffix' => null,
        'description' => 'Ein "Rundgang" <b>',
        'canonical' => 'https://k.example/d/rosen',
        'robots' => 'noindex,follow',
        'meta' => [['property' => 'og:title', 'content' => 'Rosen & Tulpen'], ['name' => 'twitter:card', 'content' => 'summary_large_image']],
        'links' => [['rel' => 'next', 'href' => 'https://k.example/l?page=2']],
        'jsonLd' => [['@type' => 'Event', 'name' => '</script><script>alert(1)</script>']],
    ];

    public function test_linkHtml(): void
    {
        self::assertSame('<link rel="next" href="https://k.example/l?page=2">', (new HeadTags())->linkHtml(self::HEAD));
    }

    public function test_jsonLdCannotCloseTheScriptBlock(): void
    {
        $html = (new HeadTags())->jsonLdHtml(self::HEAD);

        self::assertSame(1, substr_count($html, '</script>'));
        self::assertStringContainsString('</script>', $html);
    }

    public function test_emptyHeadRendersNothing(): void
    {
        $tags = new HeadTags();
        $empty = ['meta' => [], 'links' => [], 'jsonLd' => []];

        self::assertSame('', $tags->linkHtml($empty) . $tags->jsonLdHtml($empty));
    }

    public function test_linkValuesAreEscaped(): void
    {
        $html = (new HeadTags())->linkHtml(['links' => [['rel' => 'next" onload="x', 'href' => 'https://k.example/l?a=1&b=<2>']]]);

        self::assertSame('<link rel="next&quot; onload=&quot;x" href="https://k.example/l?a=1&amp;b=&lt;2&gt;">', $html);
    }

    public function test_brokenLinkEntriesAreSkipped(): void
    {
        self::assertSame('', (new HeadTags())->linkHtml(['links' => ['kaputt', ['rel' => 'next'], ['href' => 'x']]]));
    }
}
