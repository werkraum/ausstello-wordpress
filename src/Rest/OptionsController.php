<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Rest;

use Werkraum\Ausstello\Client\EnvelopeClient;

/**
 * GET ausstello/v1/optionen fuer die Vorauswahl im Editor und im
 * Shortcode-Generator: die Werte aus /einbettung/v2/optionen (gecacht), nach
 * Vorauswahl-Art, Orte unter ihrem Bereich eingerueckt (depth). Nur fuer Nutzer
 * mit edit_posts. Backend weg: leere Listen und available=false.
 */
final readonly class OptionsController
{
    /** Vorauswahl-Art => Schluessel in /optionen */
    private const SOURCES = [
        'locations' => 'locations',
        'tags' => 'tags',
        'primary_category' => 'primary_categories',
        'secondary_category' => 'secondary_categories',
    ];

    public function __construct(private EnvelopeClient $client)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        register_rest_route('ausstello/v1', '/optionen', [
            'methods' => 'GET',
            'callback' => [$this, 'options'],
            'permission_callback' => static fn (): bool => current_user_can('edit_posts'),
        ]);
    }

    /**
     * @return array{available: bool, locations: list<array{id: int, name: string, depth: int}>, tags: list<array{id: int, name: string, depth: int}>, primary_category: list<array{id: int, name: string, depth: int}>, secondary_category: list<array{id: int, name: string, depth: int}>}
     */
    public function options(): array
    {
        $data = $this->client->json('optionen');
        $result = ['available' => $data !== null];
        foreach (self::SOURCES as $key => $source) {
            $entries = self::entries($data[$source] ?? null);
            $result[$key] = $key === 'locations' ? self::tree($entries) : array_map(
                static fn (array $e): array => ['id' => $e['id'], 'name' => $e['name'], 'depth' => 0],
                $entries,
            );
        }

        return $result;
    }

    /**
     * @return list<array{id: int, name: string, areaOf: int|null}>
     */
    private static function entries(mixed $raw): array
    {
        $entries = [];
        foreach (is_array($raw) ? $raw : [] as $entry) {
            if (is_array($entry) && is_int($entry['id'] ?? null) && is_string($entry['name'] ?? null)) {
                $entries[] = ['id' => $entry['id'], 'name' => $entry['name'], 'areaOf' => is_int($entry['areaOf'] ?? null) ? $entry['areaOf'] : null];
            }
        }

        return $entries;
    }

    /**
     * Bereiche in Backend-Reihenfolge, je gefolgt von ihren Orten (rekursiv).
     * Orte mit unbekanntem Bereich oder in einem Zyklus stehen oben.
     *
     * @param list<array{id: int, name: string, areaOf: int|null}> $entries
     * @return list<array{id: int, name: string, depth: int}>
     */
    private static function tree(array $entries): array
    {
        $ids = array_column($entries, 'id');
        $children = [];
        $roots = [];
        foreach ($entries as $entry) {
            if ($entry['areaOf'] !== null && in_array($entry['areaOf'], $ids, true) && $entry['areaOf'] !== $entry['id']) {
                $children[$entry['areaOf']][] = $entry;
            } else {
                $roots[] = $entry;
            }
        }

        $result = [];
        $seen = [];
        $walk = static function (array $entry, int $depth) use (&$walk, &$result, &$seen, $children): void {
            if (isset($seen[$entry['id']])) {
                return;
            }
            $seen[$entry['id']] = true;
            $result[] = ['id' => $entry['id'], 'name' => $entry['name'], 'depth' => $depth];
            foreach ($children[$entry['id']] ?? [] as $child) {
                $walk($child, $depth + 1);
            }
        };
        foreach ($roots as $root) {
            $walk($root, 0);
        }
        // Zyklen (A in B, B in A) haben keine Wurzel: flach anhaengen
        foreach ($entries as $entry) {
            $walk($entry, 0);
        }

        return $result;
    }
}
