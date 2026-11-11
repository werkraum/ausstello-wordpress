<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Output;

use Werkraum\Ausstello\Request\ShortcodeAttributes;

/**
 * [ausstello_liste], [ausstello_teaser], [ausstello_detail] - derselbe Renderer
 * wie die Bloecke.
 */
final readonly class Shortcodes
{
    public function __construct(private Renderer $renderer)
    {
    }

    public function register(): void
    {
        foreach (ShortcodeAttributes::TAGS as $type => $tag) {
            // WordPress uebergibt '' ohne Attribute; toSettings nimmt beides
            add_shortcode($tag, fn (array|string $atts): string => $this->renderer->render(ShortcodeAttributes::toSettings($type, $atts)));
        }
    }
}
