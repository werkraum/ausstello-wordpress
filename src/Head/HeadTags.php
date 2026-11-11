<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

/**
 * Links und JSON-LD als HTML (Port von TYPO3 HeadTags). Alles escaped: die Werte
 * stammen aus Redakteurseingaben im Backend. JSON-LD kann den Script-Block nicht
 * schliessen (JSON_HEX_TAG).
 */
final class HeadTags
{
    /**
     * @param array<mixed> $head Kopf eines Envelopes oder HeadState-Werte unter links/jsonLd
     */
    public function linkHtml(array $head): string
    {
        $links = [];
        foreach (is_array($head['links'] ?? null) ? $head['links'] : [] as $link) {
            if (!is_array($link) || !is_string($link['rel'] ?? null) || !is_string($link['href'] ?? null)) {
                continue;
            }
            $links[] = '<link rel="' . self::e($link['rel']) . '" href="' . self::e($link['href']) . '">';
        }

        return implode("\n", $links);
    }

    /**
     * @param array<mixed> $head
     */
    public function jsonLdHtml(array $head): string
    {
        $blocks = [];
        foreach (is_array($head['jsonLd'] ?? null) ? $head['jsonLd'] : [] as $data) {
            $blocks[] = '<script type="application/ld+json">' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . '</script>';
        }

        return implode("\n", $blocks);
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
