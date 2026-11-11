<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Output;

use Werkraum\Ausstello\Head\HeadState;

/**
 * Reiht CSS, Inline-CSS und JS der Envelopes ein - frueh in wp_enqueue_scripts
 * oder spaet beim Rendern (Rueckfall). Feste Kennungen (md5 der Adresse), jede
 * Datei nur einmal; Module ohne ?ver= (Spike Abschnitt 1).
 */
final class Assets
{
    private const INLINE_HANDLE = 'ausstello-style-variables';

    private bool $inlineAdded = false;

    public function enqueue(HeadState $state): void
    {
        foreach ($state->css as $handle => $href) {
            wp_enqueue_style($handle, $href, [], null);
        }
        if ($state->inlineCss !== null && !$this->inlineAdded) {
            $handle = array_key_first($state->css);
            if ($handle === null) {
                // Ohne Stylesheet (Backend ohne Build) die Variablen an einen leeren Handle haengen
                $handle = self::INLINE_HANDLE;
                wp_register_style($handle, false, [], null);
                wp_enqueue_style($handle);
            }
            wp_add_inline_style($handle, $state->inlineCss);
            $this->inlineAdded = true;
        }
        foreach ($state->js as $handle => $src) {
            wp_enqueue_script_module($handle, $src, [], null);
        }
    }
}
