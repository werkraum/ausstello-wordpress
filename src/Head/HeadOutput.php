<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

/**
 * Waehlt, wer den Kopf ausgibt: Yoast SEO, Rank Math (Task 13) oder ohne
 * SEO-Plugin der Kern-Adapter. Entschieden erst beim Ausgeben - Rank Math laedt
 * sein Frontend spaet und gibt ohne Einrichtung nichts aus (Spike Abschnitt 5).
 */
final class HeadOutput
{
    public const CORE = 'core';
    public const YOAST = 'yoast';
    public const RANK_MATH = 'rankmath';

    public static function adapter(): string
    {
        if (defined('WPSEO_VERSION')) {
            return self::YOAST;
        }
        if (did_action('rank_math/frontend/loaded') > 0) {
            return self::RANK_MATH;
        }

        return self::CORE;
    }
}
