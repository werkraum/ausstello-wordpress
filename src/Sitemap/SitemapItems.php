<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Sitemap;

/**
 * Port von TYPO3 Classes/Seo/SitemapItems.php (e287f48): bildet die Antwort von
 * /einbettung/v2/sitemap auf Eintraege ab. Eintraege ohne http(s)-Adresse werden
 * verworfen. Ohne lesbares lastmod gilt der Zeitpunkt des Abrufs (0 waere 1970).
 */
final class SitemapItems
{
    /**
     * @param array<string, mixed>|null $data
     *
     * @return list<array{loc: string, lastMod: int}>
     */
    public static function fromResponse(?array $data, ?int $now = null): array
    {
        $now ??= time();
        $rawItems = $data['items'] ?? [];
        if (!is_array($rawItems)) {
            return [];
        }

        $items = [];
        foreach ($rawItems as $item) {
            if (!is_array($item)) {
                continue;
            }
            $loc = $item['loc'] ?? null;
            if (!is_string($loc) || preg_match('#^https?://#', $loc) !== 1) {
                continue;
            }
            $lastMod = $now;
            if (is_string($item['lastmod'] ?? null)) {
                $date = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $item['lastmod']);
                $lastMod = $date !== false ? $date->getTimestamp() : $now;
            }
            $items[] = ['loc' => $loc, 'lastMod' => $lastMod];
        }

        return $items;
    }
}
