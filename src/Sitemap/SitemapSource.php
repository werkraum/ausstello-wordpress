<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Sitemap;

use Werkraum\Ausstello\Client\EnvelopeClient;

/**
 * Die Termine aus /einbettung/v2/sitemap, einmal je Anfrage geholt (Index und
 * Teil-Sitemap fragen beide). Gecacht wie /optionen: hoechstens die eingestellte
 * Cache-Lebensdauer, bei Ausfall 30 s nichts (keine Reservekopie, wie TYPO3).
 */
final class SitemapSource
{
    /** @var list<array{loc: string, lastMod: int}>|null */
    private ?array $items = null;

    public function __construct(private readonly EnvelopeClient $client)
    {
    }

    /**
     * @return list<array{loc: string, lastMod: int}>
     */
    public function items(): array
    {
        return $this->items ??= SitemapItems::fromResponse($this->client->json('sitemap'));
    }

    /**
     * Neuestes lastmod (fuer die Eintraege im Sitemap-Index).
     */
    public function lastModified(): ?int
    {
        $items = $this->items();

        return $items === [] ? null : max(array_column($items, 'lastMod'));
    }
}
