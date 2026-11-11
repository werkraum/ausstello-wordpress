<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

/**
 * Was die Envelopes einer Seite fuer den Kopf ergeben - ohne Ausgabe. Die Adapter
 * (Kern, Yoast, Rank Math) setzen es um.
 */
final readonly class HeadState
{
    /**
     * @param array<string, list<string>> $meta Schluessel (description, og:image, ...) => Werte; der erste ersetzt den der Seite, weitere ergaenzen
     * @param string|null $robots nur gesetzt, wenn er verschaerft (noindex/nofollow)
     * @param string|null $canonical Canonical aus dem Backend (oder aus der Adresse, UrlHeadRules)
     * @param list<array{rel: string, href: string}> $links
     * @param list<mixed> $jsonLd
     * @param array<string, string> $css Kennung => Adresse
     * @param array<string, string> $js Kennung => Adresse (immer type="module")
     * @param bool $rendered mindestens ein Envelope wurde angewendet
     */
    public function __construct(
        public ?string $title = null,
        public array $meta = [],
        public ?string $robots = null,
        public ?string $canonical = null,
        public array $links = [],
        public array $jsonLd = [],
        public array $css = [],
        public array $js = [],
        public ?string $inlineCss = null,
        public bool $rendered = false,
    ) {
    }

    /**
     * Erster Wert eines Meta-Schluessels (der, der den Wert der Seite ersetzt).
     */
    public function first(string $key): ?string
    {
        return $this->meta[$key][0] ?? null;
    }

    public function noindex(): bool
    {
        return in_array('noindex', $this->robotsTokens(), true);
    }

    public function nofollow(): bool
    {
        return in_array('nofollow', $this->robotsTokens(), true);
    }

    /**
     * Endgueltiger Canonical (Port von TYPO3 ApplyCanonical): der des Backends gewinnt;
     * sonst der der Seite, bei Seite 2 ff. mit page=N; gefilterte Seiten verweisen auf
     * die ungefilterte Basis ohne page.
     *
     * @param string|null $pageCanonical Canonical der Seite (Kern/SEO-Plugin); null = abgeschaltet
     * @param array<string, mixed> $get rohe Query-Parameter
     */
    public function canonicalFor(?string $pageCanonical, array $get): ?string
    {
        if ($pageCanonical === null) {
            return null;
        }
        if ($this->canonical !== null && $this->canonical !== '') {
            return $this->canonical;
        }
        if ($pageCanonical === '' || !empty($get['filter'])) {
            return $pageCanonical;
        }

        return CanonicalPage::withPage($pageCanonical, $get['page'] ?? null);
    }

    /**
     * @return list<string>
     */
    private function robotsTokens(): array
    {
        return $this->robots === null ? [] : array_map('trim', explode(',', strtolower($this->robots)));
    }
}
