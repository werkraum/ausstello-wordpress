<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

/**
 * Gibt aus, was vom Kopf noch fehlt: Meta-Tags (ohne die, die das SEO-Plugin schon
 * mit unseren Werten ausgegeben hat), Links und JSON-LD. Alles escaped.
 */
final readonly class HeadPrinter
{
    /** Praefixe, die als property statt name ausgegeben werden (Open Graph und Verwandte) */
    private const PROPERTY_PREFIXES = ['og:', 'article:', 'fb:', 'profile:', 'book:', 'music:', 'video:', 'product:', 'event:'];

    public function __construct(private HeadTags $tags = new HeadTags())
    {
    }

    /**
     * @param list<string> $skip Meta-Schluessel, die schon im Kopf stehen
     */
    public function html(HeadState $state, array $skip = []): string
    {
        $lines = [];
        foreach ($state->meta as $key => $values) {
            if (in_array($key, $skip, true)) {
                continue;
            }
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

        return $lines === [] ? '' : implode("\n", $lines) . "\n";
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
