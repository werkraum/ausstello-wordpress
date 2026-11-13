<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Output;

use Brain\Monkey\Functions;
use Werkraum\Ausstello\Client\FetchFailed;
use Werkraum\Ausstello\Client\FetchResult;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Output\Assets;
use Werkraum\Ausstello\Output\Blocks;
use Werkraum\Ausstello\Output\EditorAssets;
use Werkraum\Ausstello\Tests\Unit\Support\Fixture;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class EditorAssetsTest extends TestCase
{
    /** @var list<string> */
    private array $styles = [];
    /** @var list<string> */
    private array $inline = [];
    /** @var list<string> Inline-Skripte vor dem Editor-JS */
    private array $scripts = [];

    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('wp_enqueue_style')->alias(function (string $handle, string $src = ''): void {
            $this->styles[] = $src;
        });
        Functions\when('wp_add_inline_style')->alias(function (string $handle, string $css): bool {
            $this->inline[] = $css;

            return true;
        });
        // Registry-Ersatz: kennt die bisher angehaengten Inline-Styles
        Functions\when('wp_styles')->alias(fn (): object => new class ($this) {
            public function __construct(private EditorAssetsTest $test)
            {
            }

            /** @return list<string> */
            public function get_data(string $handle, string $key): array
            {
                return $this->test->inline();
            }
        });
    }

    /**
     * @return list<string>
     */
    public function inline(): array
    {
        return $this->inline;
    }

    /**
     * @param list<FetchResult|FetchFailed> $answers
     */
    private function editorAssets(array $answers, bool $admin, bool $editorStyles = true): EditorAssets
    {
        Functions\when('is_admin')->justReturn($admin);

        return new EditorAssets((new Fixture($answers))->client(), new Assets(), new Settings(['editor_styles' => $editorStyles]));
    }

    public function test_editorGetsTheStylesheetAndVariablesWithoutEnqueuedModules(): void
    {
        // Das Skript laedt das Editor-JS in das Dokument der Vorschau, nicht WordPress
        Functions\expect('wp_enqueue_script_module')->never();
        $answer = Fixture::ok(['assets' => ['css' => ['https://b.example/a.css'], 'js' => [['src' => 'https://b.example/a.js', 'type' => 'module']], 'inlineCss' => '.ausstello{--x:1}']]);

        $this->editorAssets([$answer], true)->enqueue();

        self::assertSame(['https://b.example/a.css'], $this->styles);
        self::assertSame(['.ausstello{--x:1}', EditorAssets::EDITOR_CSS], $this->inline);
    }

    public function test_filterModalStaysHiddenInTheEditor(): void
    {
        // Aeltere Backends zeigen das Modal als Vollbild-Overlay; nur ihr JS versteckt es
        self::assertStringContainsString('.ausstello .ausstello-form-modal{display:none!important}', EditorAssets::EDITOR_CSS);
    }

    public function test_filterSelectsStayUsableInTheEditor(): void
    {
        // Ohne JS sind die Filterfelder native Listen (Backend: Progressive Enhancement);
        // ihre Eintraege auszublenden liesse leere Kaesten stehen
        self::assertStringNotContainsString('select', EditorAssets::EDITOR_CSS);
    }

    public function test_modalFixAlsoWithoutBackendStylesheet(): void
    {
        Functions\when('wp_register_style')->justReturn(true);
        $answer = Fixture::ok(['assets' => ['css' => [], 'js' => [], 'inlineCss' => '.ausstello{--x:1}']]);

        $this->editorAssets([$answer], true)->enqueue();

        self::assertSame(['.ausstello{--x:1}', EditorAssets::EDITOR_CSS], $this->inline);
    }

    public function test_variablesOnlyOncePerStyleRegistry(): void
    {
        $answer = Fixture::ok(['assets' => ['css' => ['https://b.example/a.css'], 'js' => [], 'inlineCss' => '.ausstello{--x:1}']]);
        $editorAssets = $this->editorAssets([$answer], true);

        $editorAssets->enqueue();
        $editorAssets->enqueue();
        self::assertSame(['.ausstello{--x:1}', EditorAssets::EDITOR_CSS], $this->inline, 'gleiche Registry: einmal');

        $this->inline = [];
        $editorAssets->enqueue();
        self::assertSame(['.ausstello{--x:1}', EditorAssets::EDITOR_CSS], $this->inline, 'frische Registry (Editor-iframe): wieder');
    }

    public function test_switchedOffGivesThePlainPreviewWithoutBackendCall(): void
    {
        $editorAssets = $this->editorAssets([], true, false);

        $editorAssets->enqueue();

        self::assertSame([], $this->styles);
        self::assertSame([], $this->inline);
    }

    public function test_frontendIsLeftToThePageEnvelope(): void
    {
        $this->editorAssets([], false)->enqueue();

        self::assertSame([], $this->styles);
    }

    /**
     * @return list<string> Inline-Skripte vor dem Editor-JS
     */
    private function scriptData(EditorAssets $editorAssets, bool $registered = true, int $calls = 1): array
    {
        $this->scripts = [];
        Functions\when('wp_script_is')->justReturn($registered);
        Functions\when('wp_json_encode')->alias(static fn (mixed $value): string => (string) json_encode($value, JSON_UNESCAPED_SLASHES));
        // Registry-Ersatz: kennt die bisher angehaengten Inline-Skripte
        Functions\when('wp_scripts')->alias(fn (): object => new class ($this) {
            public function __construct(private EditorAssetsTest $test)
            {
            }

            /** @return list<string> */
            public function get_data(string $handle, string $key): array
            {
                return $this->test->scripts();
            }
        });
        Functions\when('wp_add_inline_script')->alias(function (string $handle, string $data, string $position): bool {
            self::assertSame(Blocks::EDITOR_SCRIPT, $handle);
            self::assertSame('before', $position);
            $this->scripts[] = $data;

            return true;
        });
        for ($i = 0; $i < $calls; $i++) {
            $editorAssets->enqueueScripts();
        }

        return $this->scripts;
    }

    /**
     * @return list<string>
     */
    public function scripts(): array
    {
        return $this->scripts;
    }

    public function test_editorScriptGetsTheModuleAddressesOnce(): void
    {
        $answer = Fixture::ok(['assets' => ['css' => [], 'js' => [['src' => 'https://b.example/a.js', 'type' => 'module']], 'inlineCss' => null]]);

        $data = $this->scriptData($this->editorAssets([$answer], true), calls: 2);

        self::assertSame(['window.ausstelloEditor={"modules":["https://b.example/a.js"]};'], $data);
    }

    public function test_noModuleAddressesWithoutScriptInTheEnvelope(): void
    {
        $answer = Fixture::ok(['assets' => ['css' => ['https://b.example/a.css'], 'js' => [], 'inlineCss' => null]]);

        self::assertSame([], $this->scriptData($this->editorAssets([$answer], true)));
    }

    public function test_noModuleAddressesWithoutEditorBuild(): void
    {
        $answer = Fixture::ok(['assets' => ['css' => [], 'js' => [['src' => 'https://b.example/a.js', 'type' => 'module']], 'inlineCss' => null]]);

        self::assertSame([], $this->scriptData($this->editorAssets([$answer], true), registered: false));
    }

    public function test_switchedOffLoadsNoBackendScript(): void
    {
        self::assertSame([], $this->scriptData($this->editorAssets([], true, false)));
    }

    public function test_backendDownLoadsNoBackendScript(): void
    {
        self::assertSame([], $this->scriptData($this->editorAssets([new FetchFailed('down')], true)));
    }

    public function test_previewUsesTheListEnvelopeBecauseOnlyItNamesTheScript(): void
    {
        self::assertSame(['perPage' => 1], EditorAssets::QUERY);
    }

    public function test_backendDownLeavesTheEditorUnstyled(): void
    {
        $this->editorAssets([new FetchFailed('down')], true)->enqueue();

        self::assertSame([], $this->styles);
        self::assertSame([], $this->inline);
    }
}
