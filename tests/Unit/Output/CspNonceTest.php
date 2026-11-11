<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Output;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Werkraum\Ausstello\Head\HeadState;
use Werkraum\Ausstello\Output\Assets;
use Werkraum\Ausstello\Output\CspNonce;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class CspNonceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\stubEscapeFunctions();
    }

    public function test_nonce_fromFilter_onlyValidCharacters(): void
    {
        Filters\expectApplied('ausstello_csp_nonce')->andReturn('abc+/=123');
        self::assertSame('abc+/=123', CspNonce::value());
    }

    public function test_nonce_invalidIsIgnored(): void
    {
        Filters\expectApplied('ausstello_csp_nonce')->andReturn('"><script>');
        self::assertSame('', CspNonce::value());
    }

    public function test_nonce_defaultEmpty(): void
    {
        self::assertSame('', CspNonce::value());
    }

    public function test_styleTag_onlyOwnHandles(): void
    {
        Filters\expectApplied('ausstello_csp_nonce')->andReturn('n0nce');
        $nonce = new CspNonce();
        $tag = "<link rel='stylesheet' id='ausstello-css-abc-css' href='https://b.example/output/a.css' media='all' />\n";

        self::assertSame("<link nonce=\"n0nce\" rel='stylesheet' id='ausstello-css-abc-css' href='https://b.example/output/a.css' media='all' />\n", $nonce->styleTag($tag, 'ausstello-css-abc'));
        self::assertSame('<link rel="stylesheet" id="theme-css">', $nonce->styleTag('<link rel="stylesheet" id="theme-css">', 'theme'));
    }

    public function test_scriptAttributes_onlyOwnModules(): void
    {
        Filters\expectApplied('ausstello_csp_nonce')->andReturn('n0nce');
        $nonce = new CspNonce();

        self::assertSame(['type' => 'module', 'src' => 'x', 'id' => 'ausstello-js-abc-js-module', 'nonce' => 'n0nce'], $nonce->scriptAttributes(['type' => 'module', 'src' => 'x', 'id' => 'ausstello-js-abc-js-module']));
        self::assertSame(['id' => 'theme-js'], $nonce->scriptAttributes(['id' => 'theme-js']));
    }

    public function test_withoutNonce_tagsUnchanged(): void
    {
        $nonce = new CspNonce();
        $tag = "<link rel='stylesheet' id='ausstello-css-abc-css' href='x' />";

        self::assertSame($tag, $nonce->styleTag($tag, 'ausstello-css-abc'));
        self::assertSame(['id' => 'ausstello-js-a-js-module'], $nonce->scriptAttributes(['id' => 'ausstello-js-a-js-module']));
    }

    public function test_assets_withNonce_printInlineStyleThemselves(): void
    {
        Filters\expectApplied('ausstello_csp_nonce')->andReturn('n0nce');
        Functions\expect('wp_enqueue_style')->once()->with('ausstello-css-a', 'https://b.example/a.css', [], null);
        Functions\expect('wp_add_inline_style')->never();
        Functions\when('did_action')->justReturn(0);
        $hooks = [];
        Functions\when('add_action')->alias(static function (string $hook, callable $callback, int $priority = 10) use (&$hooks): bool {
            $hooks[] = [$hook, $priority, $callback];

            return true;
        });

        $assets = new Assets();
        $assets->enqueueFrontendStyles(new HeadState(css: ['ausstello-css-a' => 'https://b.example/a.css'], inlineCss: ':root{--a:1}</style>'));

        self::assertSame('wp_head', $hooks[0][0]);
        ob_start();
        ($hooks[0][2])();
        self::assertSame("<style id=\"ausstello-inline-css\" nonce=\"n0nce\">:root{--a:1}<\\/style></style>\n", ob_get_clean());
    }

    public function test_assets_withNonce_lateRender_printsInFooter(): void
    {
        Filters\expectApplied('ausstello_csp_nonce')->andReturn('n0nce');
        Functions\when('wp_enqueue_style')->justReturn(null);
        Functions\when('did_action')->alias(static fn (string $hook): int => $hook === 'wp_head' ? 1 : 0);
        $hooks = [];
        Functions\when('add_action')->alias(static function (string $hook) use (&$hooks): bool {
            $hooks[] = $hook;

            return true;
        });

        (new Assets())->enqueueFrontendStyles(new HeadState(css: ['ausstello-css-a' => 'x'], inlineCss: ':root{}'));

        self::assertSame(['wp_footer'], $hooks);
    }

    public function test_assets_withoutNonce_inlineStyleAsBefore(): void
    {
        Functions\when('wp_enqueue_style')->justReturn(null);
        Functions\when('wp_styles')->justReturn(new class () {
            public function get_data(string $handle, string $key): mixed
            {
                return false;
            }
        });
        Functions\expect('wp_add_inline_style')->once()->with('ausstello-css-a', ':root{}');

        (new Assets())->enqueueFrontendStyles(new HeadState(css: ['ausstello-css-a' => 'x'], inlineCss: ':root{}'));
    }
}
