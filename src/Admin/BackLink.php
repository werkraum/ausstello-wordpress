<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

/**
 * Ziel des „zurück“-Links aus dem HTML eines Termins (Envelope v2). Das Backend
 * setzt es aus der Listen-URL unter „Veröffentlichung → Integration“; ohne sie
 * fehlt der Link. Rein, ohne WordPress.
 */
final class BackLink
{
    public static function fromHtml(string $html): ?string
    {
        if (preg_match_all('/<a\s[^>]*>/i', $html, $tags) === false) {
            return null;
        }
        foreach ($tags[0] as $tag) {
            if (preg_match('/\sclass\s*=\s*"([^"]*)"/i', $tag, $class) !== 1 || !in_array('ausstello-back', preg_split('/\s+/', $class[1]) ?: [], true)) {
                continue;
            }
            if (preg_match('/\shref\s*=\s*"([^"]*)"/i', $tag, $href) === 1 && trim($href[1]) !== '') {
                return html_entity_decode($href[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return null;
    }
}
