<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Request;

/**
 * Shortcode-Attribute <-> Element-Einstellungen. Attributnamen nah am Vertrag:
 * per_page, filterbar, <art>, <art>_conjunction, exclude_<art>; Id-Listen als
 * "3,7". Unbekannte Attribute und Werte, die keine Ids sind, fallen weg.
 * fromSettings() erzeugt die kanonische Form (Vorgaben weggelassen, feste
 * Reihenfolge) - fuer Generator und Verlauf.
 */
final class ShortcodeAttributes
{
    public const TAGS = ['list' => 'ausstello_liste', 'teaser' => 'ausstello_teaser', 'detail' => 'ausstello_detail'];

    /**
     * @param array<int|string, mixed>|string $atts wie WordPress sie uebergibt ('' ohne Attribute)
     */
    public static function toSettings(string $type, array|string $atts): ElementSettings
    {
        $atts = is_array($atts) ? $atts : [];
        $preset = [];
        foreach (ElementSettings::PRESET_KEYS as $key) {
            $preset[$key] = [
                'ids' => self::idList($atts[$key] ?? ''),
                'conjunctionAnd' => self::string($atts[$key . '_conjunction'] ?? '') === 'and',
                'exclude' => self::idList($atts['exclude_' . $key] ?? ''),
            ];
        }
        $filterbar = !in_array(strtolower(self::string($atts['filterbar'] ?? '')), ['0', 'false'], true);
        $perPage = self::string($atts['per_page'] ?? '');

        return ElementSettings::create($type, $perPage, $filterbar, $preset);
    }

    public static function fromSettings(ElementSettings $settings): string
    {
        $atts = [];
        if (!$settings->isDefaultPerPage()) {
            $atts['per_page'] = (string) $settings->perPage;
        }
        if ($settings->type === 'list' && !$settings->filterbar) {
            $atts['filterbar'] = '0';
        }
        foreach ($settings->preset as $key => $values) {
            if ($values['ids'] !== []) {
                $atts[$key] = implode(',', $values['ids']);
                if ($values['conjunctionAnd']) {
                    $atts[$key . '_conjunction'] = 'and';
                }
            }
            if ($values['exclude'] !== []) {
                $atts['exclude_' . $key] = implode(',', $values['exclude']);
            }
        }

        $shortcode = '[' . self::TAGS[$settings->type];
        foreach ($atts as $name => $value) {
            $shortcode .= ' ' . $name . '="' . $value . '"';
        }

        return $shortcode . ']';
    }

    /**
     * @return list<int>
     */
    private static function idList(mixed $value): array
    {
        return ElementSettings::ids(explode(',', self::string($value)));
    }

    private static function string(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
