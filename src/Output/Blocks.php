<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Output;

use Werkraum\Ausstello\Request\ElementSettings;

/**
 * Die drei Bloecke (blocks/<name>/block.json), serverseitig gerendert ueber den
 * gemeinsamen Renderer. Das Editor-JS (build/index.js, @wordpress/scripts) wird
 * in der Testinstanz und im Release-Workflow gebaut; fehlt es, rendern die
 * Bloecke im Frontend trotzdem.
 */
final readonly class Blocks
{
    /** Verzeichnis unter blocks/ => Element-Art */
    public const DIRECTORIES = ['liste' => 'list', 'teaser' => 'teaser', 'detail' => 'detail'];
    public const EDITOR_SCRIPT = 'ausstello-editor';

    public function __construct(private Renderer $renderer)
    {
    }

    public function register(): void
    {
        add_action('init', [$this, 'registerBlocks']);
        add_filter('block_categories_all', [$this, 'category']);
    }

    public function registerBlocks(): void
    {
        $asset = AUSSTELLO_DIR . 'build/index.asset.php';
        if (is_readable($asset)) {
            $meta = require $asset;
            wp_register_script(
                self::EDITOR_SCRIPT,
                plugins_url('build/index.js', AUSSTELLO_FILE),
                is_array($meta['dependencies'] ?? null) ? $meta['dependencies'] : [],
                is_string($meta['version'] ?? null) ? $meta['version'] : AUSSTELLO_VERSION,
                true,
            );
        }
        foreach (self::DIRECTORIES as $dir => $type) {
            register_block_type(AUSSTELLO_DIR . 'blocks/' . $dir, [
                'render_callback' => fn (array $attributes): string => $this->renderer->render(ElementSettings::fromBlockAttributes($type, $attributes)),
            ]);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $categories
     * @return array<int, array<string, mixed>>
     */
    public function category(array $categories): array
    {
        $categories[] = ['slug' => 'ausstello', 'title' => 'ausstello', 'icon' => null];

        return $categories;
    }
}
