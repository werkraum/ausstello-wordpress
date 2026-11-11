<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Request;

/**
 * Die Einstellungen eines ausstello-Elements (Block oder Shortcode), bereinigt.
 * Bloecke und Shortcodes ergeben bei gleichen Einstellungen dasselbe Objekt und
 * damit dieselbe Anfrage ans Backend.
 */
final readonly class ElementSettings
{
    public const TYPES = ['list', 'teaser', 'detail'];

    /** Vorauswahl-Arten in fester Reihenfolge (Vertrag: preset[<art>]) */
    public const PRESET_KEYS = ['locations', 'tags', 'primary_category', 'secondary_category'];

    /** Termine pro Seite: [min, max, Vorgabe]; Liste 10 wie TYPO3, Grenzen wie das Backend */
    public const PER_PAGE = ['list' => [10, 50, 10], 'teaser' => [1, 24, 3]];

    /** Art => Namensteil der Blockattribute (presetTags, presetTagsAnd, excludeTags) */
    private const BLOCK_NAMES = [
        'locations' => 'Locations',
        'tags' => 'Tags',
        'primary_category' => 'PrimaryCategory',
        'secondary_category' => 'SecondaryCategory',
    ];

    /**
     * @param 'list'|'teaser'|'detail' $type
     * @param array<string, array{ids: list<int>, conjunctionAnd: bool, exclude: list<int>}> $preset nur Arten mit Werten, Reihenfolge wie PRESET_KEYS
     */
    private function __construct(
        public string $type,
        public ?int $perPage,
        public bool $filterbar,
        public array $preset,
    ) {
    }

    public static function detail(): self
    {
        return new self('detail', null, true, []);
    }

    /**
     * @param array<string, array{ids?: mixed, conjunctionAnd?: mixed, exclude?: mixed}> $preset roh, je Art
     */
    public static function create(string $type, mixed $perPage, bool $filterbar, array $preset): self
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('Unbekannte Element-Art: ' . $type);
        }
        if ($type === 'detail') {
            return self::detail();
        }

        [$min, $max, $default] = self::PER_PAGE[$type];
        $perPageInt = self::positiveInt($perPage);
        $clean = [];
        foreach (self::PRESET_KEYS as $key) {
            $ids = self::ids($preset[$key]['ids'] ?? []);
            $exclude = self::ids($preset[$key]['exclude'] ?? []);
            $and = $ids !== [] && ($preset[$key]['conjunctionAnd'] ?? false) === true;
            if ($ids !== [] || $exclude !== []) {
                $clean[$key] = ['ids' => $ids, 'conjunctionAnd' => $and, 'exclude' => $exclude];
            }
        }

        return new self(
            $type,
            $perPageInt === null && !is_int($perPage) ? $default : min($max, max($min, (int) $perPage)),
            $type === 'list' ? $filterbar : true,
            $clean,
        );
    }

    /**
     * Blockattribute in camelCase: perPage, hideFilterbar, preset<Art>, preset<Art>And, exclude<Art>.
     *
     * @param array<string, mixed> $attributes
     */
    public static function fromBlockAttributes(string $type, array $attributes): self
    {
        $preset = [];
        foreach (self::BLOCK_NAMES as $key => $name) {
            $preset[$key] = [
                'ids' => is_array($attributes['preset' . $name] ?? null) ? $attributes['preset' . $name] : [],
                'conjunctionAnd' => ($attributes['preset' . $name . 'And'] ?? false) === true,
                'exclude' => is_array($attributes['exclude' . $name] ?? null) ? $attributes['exclude' . $name] : [],
            ];
        }

        return self::create($type, $attributes['perPage'] ?? null, ($attributes['hideFilterbar'] ?? false) !== true, $preset);
    }

    public function isDefaultPerPage(): bool
    {
        return $this->type === 'detail' || $this->perPage === self::PER_PAGE[$this->type][2];
    }

    /**
     * Positive, eindeutige Ids in der gegebenen Reihenfolge; alles andere faellt weg.
     *
     * @param mixed $raw Liste von Ids
     * @return list<int>
     */
    public static function ids(mixed $raw): array
    {
        $ids = [];
        foreach (is_array($raw) ? $raw : [] as $value) {
            $id = self::positiveInt($value);
            if ($id !== null && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private static function positiveInt(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || !ctype_digit($value)) {
                return null;
            }
            $value = (int) $value;
        }

        return is_int($value) && $value > 0 ? $value : null;
    }
}
