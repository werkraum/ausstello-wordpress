<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Pages;

use Werkraum\Ausstello\Request\ElementSettings;
use Werkraum\Ausstello\Request\ShortcodeAttributes;

/**
 * Findet ausstello-Elemente in einem Seiteninhalt: Bloecke (rekursiv in
 * innerBlocks, wiederverwendbare Bloecke ueber den Callback, Tiefe begrenzt gegen
 * Zyklen) und Shortcodes (wie get_shortcode_regex, nur unsere drei Namen).
 * Liest nur post_content - Inhalte von Seitenbaukaesten sieht er bewusst nicht
 * (Spec Abschnitt 5).
 */
final class PageScanner
{
    public const MAX_DEPTH = 10;

    /** Blockname => Element-Art */
    public const BLOCKS = ['ausstello/liste' => 'list', 'ausstello/teaser' => 'teaser', 'ausstello/detail' => 'detail'];

    private readonly string $shortcodeRegex;

    /**
     * @param \Closure(string): array<mixed> $parseBlocks wie parse_blocks()
     * @param \Closure(int): ?string $loadPattern Inhalt eines veroeffentlichten wiederverwendbaren Blocks
     * @param \Closure(string): array<int|string, string> $parseAtts wie shortcode_parse_atts()
     */
    public function __construct(
        private readonly \Closure $parseBlocks,
        private readonly \Closure $loadPattern,
        private readonly \Closure $parseAtts,
    ) {
        $tags = implode('|', array_map(static fn (string $t): string => preg_quote($t, '/'), ShortcodeAttributes::TAGS));
        // Wie get_shortcode_regex(): 1 [ zum Escapen, 2 Name, 3 Attribute, 4 /, 5 Inhalt, 6 ] zum Escapen
        $this->shortcodeRegex = '/\[(\[?)(' . $tags . ')(?![\w-])([^\]\/]*(?:\/(?!\])[^\]\/]*)*?)(?:(\/)\]|\](?:([^\[]*+(?:\[(?!\/\2\])[^\[]*+)*+)\[\/\2\])?)(\]?)/';
    }

    public static function forWordPress(): self
    {
        return new self(
            static fn (string $content): array => parse_blocks($content),
            static function (int $id): ?string {
                $post = get_post($id);

                return $post instanceof \WP_Post && $post->post_type === 'wp_block' && $post->post_status === 'publish' ? $post->post_content : null;
            },
            static fn (string $text): array => (array) shortcode_parse_atts($text),
        );
    }

    /**
     * @return list<FoundElement>
     */
    public function scan(string $content, int $depth = 0): array
    {
        // Ohne Erwaehnung kein Parsen - die meisten Seiten haben nichts.
        if (!str_contains($content, 'ausstello') && !str_contains($content, 'wp:block')) {
            return [];
        }

        return [...$this->scanBlocks(($this->parseBlocks)($content), $depth), ...$this->scanShortcodes($content)];
    }

    /**
     * @param array<mixed> $blocks
     * @return list<FoundElement>
     */
    private function scanBlocks(array $blocks, int $depth): array
    {
        $found = [];
        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $name = $block['blockName'] ?? null;
            $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];
            if (is_string($name) && isset(self::BLOCKS[$name])) {
                $type = self::BLOCKS[$name];
                $found[] = new FoundElement($type, ElementSettings::fromBlockAttributes($type, $attrs));
            } elseif ($name === 'core/block' && is_int($attrs['ref'] ?? null) && $depth < self::MAX_DEPTH) {
                $pattern = ($this->loadPattern)($attrs['ref']);
                if ($pattern !== null) {
                    array_push($found, ...$this->scan($pattern, $depth + 1));
                }
            }
            if (is_array($block['innerBlocks'] ?? null)) {
                array_push($found, ...$this->scanBlocks($block['innerBlocks'], $depth));
            }
        }

        return $found;
    }

    /**
     * @return list<FoundElement>
     */
    private function scanShortcodes(string $content): array
    {
        if (!str_contains($content, '[ausstello_') || preg_match_all($this->shortcodeRegex, $content, $matches, PREG_SET_ORDER) === false) {
            return [];
        }
        $types = array_flip(ShortcodeAttributes::TAGS);
        $found = [];
        foreach ($matches as $m) {
            // [[ausstello_liste]] ist ein escapter Shortcode, WordPress fuehrt ihn nicht aus
            if ($m[1] === '[' && ($m[6] ?? '') === ']') {
                continue;
            }
            $type = $types[$m[2]];
            $found[] = new FoundElement($type, ShortcodeAttributes::toSettings($type, ($this->parseAtts)($m[3])));
        }

        return $found;
    }
}
