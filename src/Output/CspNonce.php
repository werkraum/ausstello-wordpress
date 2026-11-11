<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Output;

/**
 * Nonce fuer eine strenge Content-Security-Policy (Spec Abschnitt 9, wie `nonce` bei
 * Next.js). WordPress hat keine CSP; ein CSP-Plugin kann seinen Nonce ueber den
 * Filter `ausstello_csp_nonce` liefern:
 *
 *     add_filter('ausstello_csp_nonce', fn () => mein_csp_nonce());
 *
 * Dann tragen das Stylesheet, die Skript-Module und der Inline-Style mit den Farben
 * des Backends diesen Nonce. Ohne Filter bleibt alles wie ohne CSP.
 */
final class CspNonce
{
    public function register(): void
    {
        add_filter('style_loader_tag', [$this, 'styleTag'], 10, 2);
        add_filter('wp_script_attributes', [$this, 'scriptAttributes']);
    }

    /**
     * Nonce aus dem Filter; nur Base64-Zeichen, sonst keiner.
     */
    public static function value(): string
    {
        $nonce = apply_filters('ausstello_csp_nonce', '');

        return is_string($nonce) && preg_match('#^[A-Za-z0-9+/_=-]{1,200}$#', $nonce) === 1 ? $nonce : '';
    }

    public function styleTag(string $tag, string $handle): string
    {
        $nonce = self::value();
        if ($nonce === '' || !str_starts_with($handle, 'ausstello-')) {
            return $tag;
        }

        return (string) preg_replace('/^(\s*<link)\b/', '$1 nonce="' . esc_attr($nonce) . '"', $tag, 1);
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    public function scriptAttributes(array $attributes): array
    {
        $id = $attributes['id'] ?? null;
        $nonce = self::value();
        if ($nonce !== '' && is_string($id) && str_starts_with($id, 'ausstello-')) {
            $attributes['nonce'] = $nonce;
        }

        return $attributes;
    }
}
