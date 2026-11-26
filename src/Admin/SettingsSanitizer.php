<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

/**
 * Pruefung der Einstellungen beim Speichern (Settings API, sanitize_callback).
 * Rein, ohne WordPress; Grenzen wie Config\Settings beim Lesen.
 */
final class SettingsSanitizer
{
    private const DEFAULT_TIMEOUT = '3';
    private const MAX_TIMEOUT = 60.0;
    private const DEFAULT_CACHE = 300;
    private const PAGE_TYPES = ['list', 'detail'];
    /** Pfadsegment eines Praefixes (unreservierte Zeichen, keine . oder ..) */
    private const SEGMENT = '/^(?!\.{1,2}$)[A-Za-z0-9._~-]+$/';

    /**
     * Praefix '' = automatisch aus ausstello, Seite 0 = automatisch (die einzige Detailseite).
     *
     * @return array{prefix: string, pageId: int}|null null = Praefix mit ungueltigen Zeichen
     */
    public static function prefixMapping(mixed $input): ?array
    {
        $input = is_array($input) ? $input : [];
        $pageId = self::pageId($input['pageId'] ?? null);
        $prefix = is_string($input['prefix'] ?? null) ? trim(trim($input['prefix']), '/') : '';
        $segments = array_values(array_filter(explode('/', $prefix), static fn (string $s): bool => $s !== ''));
        foreach ($segments as $segment) {
            if (preg_match(self::SEGMENT, $segment) !== 1) {
                return null;
            }
        }

        return ['prefix' => $segments === [] ? '' : '/' . implode('/', $segments) . '/', 'pageId' => $pageId];
    }

    /**
     * @return list<array{pageId: int, type: 'list'|'detail'}>
     */
    public static function extraPages(mixed $rows): array
    {
        $pages = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $pageId = self::pageId($row['pageId'] ?? null);
            $type = $row['type'] ?? null;
            if ($pageId === 0 || !in_array($type, self::PAGE_TYPES, true) || isset($pages[$pageId])) {
                continue;
            }
            $pages[$pageId] = ['pageId' => $pageId, 'type' => $type];
        }

        return array_values($pages);
    }

    public static function timeout(mixed $value): string
    {
        $value = is_scalar($value) ? str_replace(',', '.', trim((string) $value)) : '';
        if (!is_numeric($value) || (float) $value <= 0) {
            return self::DEFAULT_TIMEOUT;
        }

        return (string) min((float) $value, self::MAX_TIMEOUT);
    }

    public static function cacheLifetime(mixed $value): int
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return ctype_digit($value) ? (int) $value : self::DEFAULT_CACHE;
    }

    public static function pageId(mixed $value): int
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return ctype_digit($value) && (int) $value > 0 ? (int) $value : 0;
    }

    public static function flag(mixed $value): string
    {
        return in_array($value, [true, 1, '1', 'on', 'yes'], true) ? '1' : '0';
    }
}
