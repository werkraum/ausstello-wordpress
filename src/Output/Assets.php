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

    public function enqueue(HeadState $state): void
    {
        $this->enqueueStyles($state);
        foreach ($state->js as $handle => $src) {
            wp_enqueue_script_module($handle, $src, [], null);
        }
    }

    /**
     * Nur CSS und Inline-Variablen - fuer den Editor, der keine Ausgabe-Skripte braucht.
     *
     * @return string|null Handle, an dem die Inline-Styles haengen (null ohne Styles)
     */
    public function enqueueStyles(HeadState $state): ?string
    {
        foreach ($state->css as $handle => $href) {
            wp_enqueue_style($handle, $href, [], null);
        }
        $handle = array_key_first($state->css);
        if ($state->inlineCss !== null) {
            if ($handle === null) {
                // Ohne Stylesheet (Backend ohne Build) die Variablen an einen leeren Handle haengen
                $handle = self::INLINE_HANDLE;
                wp_register_style($handle, false, [], null);
                wp_enqueue_style($handle);
            }
            self::addInlineOnce($handle, $state->inlineCss);
        }

        return $handle;
    }

    /**
     * Je Stil-Registry nur einmal: WordPress sammelt die Editor-Assets mit einer
     * frischen Registry (_wp_get_iframed_editor_assets), ein Merker im Objekt
     * wuerde die Styles dort verschlucken.
     */
    public static function addInlineOnce(string $handle, string $css): void
    {
        $after = wp_styles()->get_data($handle, 'after');
        if (!is_array($after) || !in_array($css, $after, true)) {
            wp_add_inline_style($handle, $css);
        }
    }
}
