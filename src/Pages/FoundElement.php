<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Pages;

use Werkraum\Ausstello\Request\ElementSettings;

/**
 * Ein ausstello-Element im Inhalt einer Seite (Block oder Shortcode).
 */
final readonly class FoundElement
{
    /**
     * @param 'list'|'teaser'|'detail' $type
     */
    public function __construct(
        public string $type,
        public ElementSettings $settings,
    ) {
    }
}
