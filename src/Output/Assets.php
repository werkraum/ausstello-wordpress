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

    /** Inline-Style mit CSP-Nonce schon ausgegeben/eingeplant (einmal je Anfrage) */
    private bool $nonceStyleScheduled = false;

    public function enqueue(HeadState $state): void
    {
        $this->enqueueFrontendStyles($state);
        foreach ($state->js as $handle => $src) {
            wp_enqueue_script_module($handle, $src, [], null);
        }
    }

    /**
     * Stylesheet und Farbvariablen auf der Seite. Mit CSP-Nonce (Filter
     * ausstello_csp_nonce) gibt das Plugin den Inline-Style selbst aus: WordPress
     * druckt ihn sonst ohne Moeglichkeit, ein nonce-Attribut anzuhaengen. Vor wp_head
     * eingereiht im Kopf, spaeter (Rueckfall beim Rendern) im Footer.
     */
    public function enqueueFrontendStyles(HeadState $state): void
    {
        $nonce = CspNonce::value();
        if ($nonce === '' || $state->inlineCss === null) {
            $this->enqueueStyles($state);

            return;
        }
        foreach ($state->css as $handle => $href) {
            wp_enqueue_style($handle, $href, [], null);
        }
        if ($this->nonceStyleScheduled) {
            return;
        }
        $this->nonceStyleScheduled = true;
        $css = $state->inlineCss;
        add_action(did_action('wp_head') > 0 ? 'wp_footer' : 'wp_head', static function () use ($css, $nonce): void {
            // </style> im CSS darf den Block nicht schliessen; \/ ist in CSS ein /
            printf("<style id=\"ausstello-inline-css\" nonce=\"%s\">%s</style>\n", esc_attr($nonce), str_replace('</', '<\\/', $css)); // phpcs:ignore WordPress.Security.EscapeOutput -- CSS des Backends, Tag-Ende entschaerft
        }, 9);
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
