<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

use Werkraum\Ausstello\Request\PageState;

/**
 * Kopf ohne SEO-Plugin (Spec Abschnitt 6, Namen laut Spike): Titel ueber
 * document_title_parts (Seitenname bleibt), Canonical ueber get_canonical_url,
 * Robots ueber wp_robots (nur verschaerfen), Description, Open Graph, Twitter,
 * Links und JSON-LD selbst in wp_head - jeder Tag genau einmal.
 */
final readonly class CoreHead
{
    /** Praefixe, die als property statt name ausgegeben werden (Open Graph und Verwandte) */
    private const PROPERTY_PREFIXES = ['og:', 'article:', 'fb:', 'profile:', 'book:', 'music:', 'video:', 'product:', 'event:'];

    public function __construct(private PageState $state, private HeadTags $tags = new HeadTags())
    {
    }

    public function register(): void
    {
        add_filter('document_title_parts', [$this, 'titleParts']);
        add_filter('get_canonical_url', [$this, 'canonical']);
        add_filter('wp_robots', [$this, 'robots']);
        add_action('wp_head', [$this, 'printHead'], 1);
    }

    /**
     * @param array<string, string> $parts
     * @return array<string, string>
     */
    public function titleParts(array $parts): array
    {
        $title = $this->active()?->title;
        if ($title !== null) {
            $parts['title'] = $title;
        }

        return $parts;
    }

    public function canonical(mixed $url): mixed
    {
        $state = $this->active();
        if ($state === null || !is_string($url)) {
            return $url;
        }

        return $state->canonicalFor($url, $this->state->context->get ?? []) ?? $url;
    }

    /**
     * @param array<string, bool|string> $robots
     * @return array<string, bool|string>
     */
    public function robots(array $robots): array
    {
        $value = $this->active()?->robots;
        if ($value === null) {
            return $robots;
        }
        $tokens = array_map('trim', explode(',', strtolower($value)));
        if (in_array('noindex', $tokens, true)) {
            $robots['noindex'] = true;
            unset($robots['index']);
        }
        if (in_array('nofollow', $tokens, true)) {
            $robots['nofollow'] = true;
            unset($robots['follow']);
        } elseif (in_array('follow', $tokens, true) && empty($robots['nofollow'])) {
            $robots['follow'] = true;
        }

        return $robots;
    }

    public function printHead(): void
    {
        $state = $this->active();
        if ($state === null) {
            return;
        }
        $lines = [];
        foreach ($state->meta as $key => $values) {
            $attribute = self::isProperty($key) ? 'property' : 'name';
            foreach ($values as $content) {
                $lines[] = '<meta ' . $attribute . '="' . esc_attr($key) . '" content="' . esc_attr($content) . '">';
            }
        }
        $links = $this->tags->linkHtml(['links' => $state->links]);
        $jsonLd = $this->tags->jsonLdHtml(['jsonLd' => $state->jsonLd]);
        foreach ([$links, $jsonLd] as $html) {
            if ($html !== '') {
                $lines[] = $html;
            }
        }
        if ($lines !== []) {
            echo implode("\n", $lines) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- oben escaped bzw. HeadTags
        }
    }

    /**
     * Kopfdaten nur, wenn kein SEO-Plugin zustaendig ist, die Seite normal
     * ausgeliefert wird und es etwas anzuwenden gibt.
     */
    private function active(): ?HeadState
    {
        if (HeadOutput::adapter() !== HeadOutput::CORE || $this->state->status !== 200) {
            return null;
        }
        $state = $this->state->headState();

        return $state->rendered ? $state : null;
    }

    private static function isProperty(string $key): bool
    {
        foreach (self::PROPERTY_PREFIXES as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
