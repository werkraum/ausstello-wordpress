<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

use Werkraum\Ausstello\Client\Envelope;

/**
 * Fuehrt die Envelopes einer Seite zu einem Kopf zusammen (Regeln wie TYPO3
 * EnvelopeApplier, Spec Abschnitt 6). Mehrere Elemente auf einer Seite sind
 * unproblematisch: Assets tragen feste Kennungen und kommen nur einmal; Links und
 * JSON-LD nur vom ersten Envelope, der welche hat; ein Envelope ohne Canonical
 * (Teaser) loescht keinen.
 */
final class HeadRules
{
    private ?string $title = null;
    /** @var array<string, list<string>> */
    private array $meta = [];
    private ?string $robots = null;
    private ?string $canonical = null;
    /** @var list<array{rel: string, href: string}> */
    private array $links = [];
    /** @var list<mixed> */
    private array $jsonLd = [];
    private bool $headApplied = false;
    /** @var array<string, string> */
    private array $css = [];
    /** @var array<string, string> */
    private array $js = [];
    private ?string $inlineCss = null;
    private bool $rendered = false;

    public function apply(Envelope $envelope, string $pageTitle): void
    {
        $this->applyAssets($envelope->assets);
        $head = $envelope->head;

        $title = self::nonEmptyString($head['title'] ?? null);
        $suffix = self::nonEmptyString($head['titleSuffix'] ?? null);
        $base = $title ?? $pageTitle;
        if ($base !== '' && ($title !== null || $suffix !== null)) {
            $this->title = $suffix !== null ? $base . ' – ' . $suffix : $base;
        }

        $canonical = self::nonEmptyString($head['canonical'] ?? null);
        if ($canonical !== null) {
            $this->canonical = $canonical;
        }
        $this->rendered = true;

        $this->applyMeta($head);

        if (!$this->headApplied) {
            $links = [];
            foreach (is_array($head['links'] ?? null) ? $head['links'] : [] as $link) {
                if (is_array($link) && is_string($link['rel'] ?? null) && is_string($link['href'] ?? null)) {
                    $links[] = ['rel' => $link['rel'], 'href' => $link['href']];
                }
            }
            $jsonLd = is_array($head['jsonLd'] ?? null) ? array_values($head['jsonLd']) : [];
            if ($links !== [] || $jsonLd !== []) {
                $this->links = $links;
                $this->jsonLd = $jsonLd;
                $this->headApplied = true;
            }
        }
    }

    public function state(): HeadState
    {
        return new HeadState(
            $this->title,
            $this->meta,
            $this->robots,
            $this->canonical,
            $this->links,
            $this->jsonLd,
            $this->css,
            $this->js,
            $this->inlineCss,
            $this->rendered,
        );
    }

    /**
     * Robots verschaerfen nur: ohne noindex/nofollow bleibt der Wert der Seite.
     */
    public static function tightensRobots(string $robots): bool
    {
        return preg_match('/\b(noindex|nofollow)\b/i', $robots) === 1;
    }

    /**
     * @param array<mixed> $head
     */
    private function applyMeta(array $head): void
    {
        $robots = self::nonEmptyString($head['robots'] ?? null);
        if ($robots !== null && self::tightensRobots($robots)) {
            $this->robots = $robots;
        }

        $pairs = [];
        $description = self::nonEmptyString($head['description'] ?? null);
        if ($description !== null) {
            $pairs[] = ['description', $description];
        }
        foreach (is_array($head['meta'] ?? null) ? $head['meta'] : [] as $tag) {
            if (!is_array($tag)) {
                continue;
            }
            $key = $tag['property'] ?? $tag['name'] ?? '';
            if (is_string($key) && $key !== '' && is_scalar($tag['content'] ?? '')) {
                $pairs[] = [$key, (string) ($tag['content'] ?? '')];
            }
        }
        // Erste Angabe je Schluessel ersetzt (auch die eines frueheren Envelopes), weitere kommen dazu.
        $seen = [];
        foreach ($pairs as [$key, $content]) {
            if (!isset($seen[$key])) {
                $this->meta[$key] = [];
                $seen[$key] = true;
            }
            $this->meta[$key][] = $content;
        }
    }

    /**
     * @param array<mixed> $assets
     */
    private function applyAssets(array $assets): void
    {
        foreach (is_array($assets['css'] ?? null) ? $assets['css'] : [] as $href) {
            if (is_string($href) && $href !== '') {
                $this->css['ausstello-css-' . md5($href)] = $href;
            }
        }
        foreach (is_array($assets['js'] ?? null) ? $assets['js'] : [] as $script) {
            // Vertrag: {src, type}; type ist immer module, fehlt er, gilt module (Spec Abschnitt 5)
            $src = is_array($script) ? ($script['src'] ?? null) : $script;
            if (is_string($src) && $src !== '') {
                $this->js['ausstello-js-' . md5($src)] = $src;
            }
        }
        $inline = self::nonEmptyString($assets['inlineCss'] ?? null);
        if ($this->inlineCss === null && $inline !== null) {
            $this->inlineCss = $inline;
        }
    }

    private static function nonEmptyString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
