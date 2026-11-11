<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Head;

use Werkraum\Ausstello\Request\PageState;

/**
 * Waehlt, wer den Kopf ausgibt: Yoast SEO, Rank Math oder ohne SEO-Plugin der
 * Kern-Adapter. Entschieden erst beim Ausgeben - Rank Math laedt sein Frontend
 * spaet und gibt ohne Einrichtung nichts aus (Spike Abschnitt 5); dann gilt der
 * Kern-Adapter, sonst bekaeme die Seite gar keinen Termin-Kopf.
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

    /**
     * Kopfdaten fuer einen Adapter: nur wenn er zustaendig ist, die Seite normal
     * ausgeliefert wird und mindestens ein Envelope angewendet wurde.
     */
    public static function active(PageState $state, bool $responsible): ?HeadState
    {
        if (!$responsible || $state->status !== 200) {
            return null;
        }
        $head = $state->headState();

        return $head->rendered ? $head : null;
    }
}
