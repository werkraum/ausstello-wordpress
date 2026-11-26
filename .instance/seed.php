<?php

/**
 * Testseiten der Instanz (Spec Abschnitt 11, nach TYPO3 SeedCommand). Laeuft per
 * `ddev seed` (wp eval-file) und ist wiederholbar: alle Seiten mit Meta
 * _ausstello_seed werden vorher endgueltig geloescht und neu angelegt.
 *
 * Hauptform der Detailadressen ist /veranstaltungen/<termin> ueber die
 * Praefix-Zuordnung; /veranstaltungen/detail/<termin> geht ebenso.
 */

// Kein declare(strict_types=1): wp eval-file wertet die Datei per eval() aus.

use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Client\Log;
use Werkraum\Ausstello\Client\TransientCache;
use Werkraum\Ausstello\Client\WpHttpFetcher;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Routing\PrefixSync;
use Werkraum\Ausstello\Routing\Rewrite;

const AUSSTELLO_SEED_META = '_ausstello_seed';

/** Nebenkategorie fuer /themen/kinder (die Entwicklungsdaten haben keine Tags) */
const AUSSTELLO_SEED_CATEGORY = 'Für Familien';

$seedRemove = static function (): int {
    $ids = get_posts([
        'post_type' => 'page',
        'post_status' => 'any',
        'numberposts' => -1,
        'fields' => 'ids',
        'meta_key' => AUSSTELLO_SEED_META,
    ]);
    foreach ($ids as $id) {
        wp_delete_post((int) $id, true);
    }

    return count($ids);
};

$seedPage = static function (string $title, string $slug, string $content, int $parent = 0, array $meta = []): int {
    $id = wp_insert_post(wp_slash([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_name' => $slug,
        'post_content' => $content,
        'post_parent' => $parent,
        'meta_input' => [AUSSTELLO_SEED_META => '1'] + $meta,
    ]), true);
    if ($id instanceof WP_Error) {
        WP_CLI::error(sprintf('Seite "%s": %s', $title, $id->get_error_message()));
    }
    $path = get_page_uri($id);
    if ($path !== ($parent > 0 ? get_page_uri($parent) . '/' : '') . $slug) {
        WP_CLI::error(sprintf('Seite "%s" hat den Pfad "%s" statt "%s" (Slug belegt?)', $title, $path, $slug));
    }
    WP_CLI::log(sprintf('  /%s (%d)', $path, $id));

    return $id;
};

$block = static function (string $name, array $attributes = []): string {
    return sprintf('<!-- wp:ausstello/%s %s/-->', $name, $attributes === [] ? '' : wp_json_encode($attributes) . ' ');
};

$paragraph = static fn (string $text): string => "<!-- wp:paragraph -->\n<p>" . esc_html($text) . "</p>\n<!-- /wp:paragraph -->";

// Nebenkategorie aus /optionen (wie TYPO3 den ersten Tag holt)
$client = new EnvelopeClient(new WpHttpFetcher(AUSSTELLO_VERSION), new TransientCache(), new Log(), Settings::fromWordPress());
$options = $client->json('optionen');
if ($options === null) {
    WP_CLI::error('Backend nicht erreichbar (/einbettung/v2/optionen) - laeuft das Backend-DDEV?');
}
$categories = is_array($options['secondary_categories'] ?? null) ? $options['secondary_categories'] : [];
$category = null;
foreach ($categories as $candidate) {
    if (($candidate['name'] ?? null) === AUSSTELLO_SEED_CATEGORY) {
        $category = (int) $candidate['id'];
    }
}
$category ??= isset($categories[0]['id']) ? (int) $categories[0]['id'] : null;
if ($category === null) {
    WP_CLI::error('Das Backend liefert keine Nebenkategorie fuer /themen/kinder.');
}

WP_CLI::log(sprintf('Alte Testseiten geloescht: %d', $seedRemove()));
WP_CLI::log('Seiten:');

$start = $seedPage('Start', 'start', $paragraph('Die nächsten Termine:') . "\n\n" . $block('teaser', ['perPage' => 3]));
$list = $seedPage('Veranstaltungen', 'veranstaltungen', $block('liste', ['perPage' => 10]));
// Zwei Detail-Bloecke: der Termin erscheint trotzdem nur einmal (ein h1)
$detail = $seedPage('Termin', 'detail', $block('detail') . "\n\n" . $block('detail'), $list);
$seedPage('Anfahrt', 'anfahrt', $paragraph('So kommen Sie zur Landesgartenschau.'), $list);
$topics = $seedPage('Themen', 'themen', $paragraph('Termine nach Themen.'));
$seedPage('Für Kinder', 'kinder', $block('liste', ['presetSecondaryCategory' => [$category]]) . "\n\n" . $block('teaser', ['perPage' => 3, 'presetSecondaryCategory' => [$category]]), $topics);
$seedPage('Ohne Kinder', 'ohne-kinder', $block('liste', ['excludeSecondaryCategory' => [$category]]), $topics);
// Klassischer Inhalt ohne Block-Markup, nur Shortcodes
$seedPage('Klassisch', 'klassisch', "<p>Termine im klassischen Inhalt.</p>\n\n[ausstello_liste]\n\n[ausstello_teaser per_page=\"3\"]");
$seedPage('Impressum', 'impressum', $paragraph('Musterfirma, Musterstraße 1, 12345 Musterstadt.'));
// Seitenbaukasten (Must-use-Plugin ausstello-baukasten.php): Inhalt kommt nicht aus post_content
$builderNote = $paragraph('Diesen Inhalt ersetzt der Seitenbaukasten.');
$builderList = $seedPage('Baukasten', 'baukasten', $builderNote, 0, ['_ausstello_baukasten' => 'liste']);
$builderDetail = $seedPage('Baukasten-Termin', 'baukasten-termin', $builderNote, 0, ['_ausstello_baukasten' => 'detail']);

update_option('show_on_front', 'page');
update_option('page_on_front', $start);
// Praefix automatisch aus ausstello (Sitemap), die Seite von Hand: es gibt zwei Detailseiten
update_option(Settings::OPTIONS['prefix_mapping'], ['prefix' => '', 'pageId' => $detail]);
update_option(Settings::OPTIONS['extra_pages'], [
    ['pageId' => $builderList, 'type' => 'list'],
    ['pageId' => $builderDetail, 'type' => 'detail'],
]);

// Registry neu; die Rewrite-Regeln erzeugt der naechste Aufruf (ddev seed: wp rewrite flush)
Rewrite::activate();
do_action(PrefixSync::CRON);
if (Settings::fromWordPress()->detectedPrefix() === null) {
    WP_CLI::warning('Detail-Praefix nicht aus ausstello ermittelt (Backend erreichbar, Termine veroeffentlicht?).');
}

WP_CLI::success(sprintf('Testseiten angelegt (Nebenkategorie "%s", Id %d).', AUSSTELLO_SEED_CATEGORY, $category));
