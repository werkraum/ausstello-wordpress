<?php

/**
 * Plugin Name: ausstello Testinstanz - Seitenbaukasten-Simulation
 * Description: Rendert ausstello-Shortcodes ausserhalb von post_content, wie es ein Seitenbaukasten tut (Spec Abschnitt 5, Plan Task 16). Nur fuer die Testinstanz.
 *
 * Seiten mit Meta _ausstello_baukasten = liste|detail bekommen ihren Inhalt aus
 * do_shortcode('[ausstello_liste]') bzw. '[ausstello_detail]'. Der Shortcode steht
 * nie im gespeicherten Inhalt, also sieht der PageScanner ihn nicht - die Seiten
 * muessen unter "Weitere ausstello-Seiten" stehen (macht ddev seed). So laeuft
 * jeder Baukasten: eigene Daten, Ausgabe ueber die Shortcode-Funktion des Plugins.
 */

declare(strict_types=1);

add_filter('the_content', static function (string $content): string {
    $post = get_post();
    if (!$post instanceof WP_Post || $post->post_type !== 'page') {
        return $content;
    }
    $shortcode = match (get_post_meta($post->ID, '_ausstello_baukasten', true)) {
        'liste' => '[ausstello_liste]',
        'detail' => '[ausstello_detail]',
        default => null,
    };

    // Nach wpautop und do_shortcode des Kerns: das HTML des Backends bleibt unberuehrt
    return $shortcode !== null ? '<div class="baukasten-sektion">' . do_shortcode($shortcode) . '</div>' : $content;
}, 999);
