<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

use Werkraum\Ausstello\Request\ElementSettings;
use Werkraum\Ausstello\Request\ShortcodeAttributes;
use Werkraum\Ausstello\Rest\OptionsController;

/**
 * Seite "ausstello → Shortcodes" (Spec Abschnitt 7): Formular wie die Seitenleiste
 * der Bloecke, darunter der fertige Shortcode zum Kopieren und der gemeinsame
 * Verlauf. Erzeugt wird auf dem Server mit derselben Logik wie fuer Bloecke
 * (ShortcodeAttributes::fromSettings) - so landet nur im Verlauf, was jemand
 * wirklich erzeugt hat.
 */
final readonly class ShortcodePage
{
    private const TYPE_LABELS = ['list' => 'ausstello Liste', 'teaser' => 'ausstello Teaser Liste', 'detail' => 'ausstello Detail-Seite'];
    private const PRESET_LABELS = ['locations' => 'Orte', 'tags' => 'Tags', 'primary_category' => 'Hauptkategorien', 'secondary_category' => 'Nebenkategorien'];

    public function __construct(private OptionsController $options)
    {
    }

    public function enqueue(): void
    {
        wp_enqueue_style('ausstello-admin', plugins_url('assets/admin/admin.css', AUSSTELLO_FILE), [], AUSSTELLO_VERSION);
        wp_enqueue_script('ausstello-admin-shortcodes', plugins_url('assets/admin/shortcodes.js', AUSSTELLO_FILE), [], AUSSTELLO_VERSION, true);
    }

    public function render(): void
    {
        if (!current_user_can('edit_pages')) {
            return;
        }
        $history = AdminActions::history();
        // phpcs:disable WordPress.Security.NonceVerification -- nur Anzeige
        $entryId = is_string($_GET['entry'] ?? null) ? sanitize_key($_GET['entry']) : '';
        $loadId = is_string($_GET['load'] ?? null) ? sanitize_key($_GET['load']) : '';
        $notice = is_string($_GET['ausstello_notice'] ?? null) ? $_GET['ausstello_notice'] : '';
        // phpcs:enable
        $entry = self::find($history, $entryId);
        $settings = self::settingsFor(self::find($history, $loadId) ?? $entry);

        echo '<div class="wrap ausstello-admin"><h1>' . esc_html__('ausstello Shortcodes', 'ausstello') . '</h1>';
        echo '<p>' . esc_html__('Für Seiten, die nicht mit dem Block-Editor gebaut sind (klassischer Editor, Seitenbaukästen): Einstellungen wählen, Shortcode erzeugen und in die Seite einfügen. Im Block-Editor gibt es dafür die ausstello-Blöcke.', 'ausstello') . '</p>';
        if ($notice === 'deleted') {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Eintrag gelöscht.', 'ausstello') . '</p></div>';
        }
        if ($entry !== null) {
            echo '<div class="ausstello-result"><h2>' . esc_html__('Ihr Shortcode', 'ausstello') . '</h2>';
            self::copyField($entry['shortcode'], 'ausstello-result');
            echo '</div>';
        }

        $this->renderForm($settings);
        $this->renderHistory($history, $entryId);
        echo '</div>';
    }

    private function renderForm(ElementSettings $settings): void
    {
        $options = $this->options->options();
        echo '<h2>' . esc_html__('Shortcode erzeugen', 'ausstello') . '</h2>';
        printf('<form method="post" action="%s" class="ausstello-generator">', esc_url(admin_url('admin-post.php')));
        printf('<input type="hidden" name="action" value="%s">', esc_attr(AdminActions::GENERATE));
        wp_nonce_field(AdminActions::GENERATE);

        echo '<fieldset class="ausstello-type"><legend>' . esc_html__('Art', 'ausstello') . '</legend>';
        foreach (self::TYPE_LABELS as $type => $label) {
            printf('<label><input type="radio" name="type" value="%s"%s> %s</label> ', esc_attr($type), checked($settings->type, $type, false), esc_html($label));
        }
        echo '</fieldset>';

        echo '<div data-ausstello-for="list teaser">';
        foreach (['list' => __('Termine pro Seite', 'ausstello'), 'teaser' => __('Anzahl', 'ausstello')] as $type => $label) {
            [$min, $max, $default] = ElementSettings::PER_PAGE[$type];
            $value = $settings->type === $type ? ($settings->perPage ?? $default) : $default;
            printf(
                '<p data-ausstello-for="%1$s"><label>%2$s <input type="number" name="per_page" value="%3$d" min="%4$d" max="%5$d" class="small-text"%6$s></label> <span class="description">%4$d–%5$d</span></p>',
                esc_attr($type),
                esc_html($label),
                $value,
                $min,
                $max,
                $settings->type === $type ? '' : ' disabled',
            );
        }
        printf(
            '<p data-ausstello-for="list"><label><input type="checkbox" name="hide_filterbar" value="1"%s> %s</label></p>',
            checked($settings->type === 'list' && !$settings->filterbar, true, false),
            esc_html__('Filterleiste ausblenden', 'ausstello'),
        );

        if (!$options['available']) {
            echo '<div class="notice notice-warning inline ausstello-notice"><p>' . esc_html__('Die Auswahl ist gerade nicht verfügbar (ausstello-Backend nicht erreichbar).', 'ausstello') . '</p></div>';
        }
        echo '<h3>' . esc_html__('Vorauswahl', 'ausstello') . '</h3><div class="ausstello-presets">';
        foreach (self::PRESET_LABELS as $key => $label) {
            $entries = $options[$key];
            if ($entries === []) {
                continue;
            }
            $preset = $settings->preset[$key] ?? ['ids' => [], 'conjunctionAnd' => false, 'exclude' => []];
            echo '<fieldset class="ausstello-preset"><legend>' . esc_html($label) . '</legend>';
            self::checkboxes($key, 'ids', __('nur diese', 'ausstello'), $entries, $preset['ids']);
            printf('<p><label><input type="checkbox" name="preset[%s][and]" value="1"%s> %s</label></p>', esc_attr($key), checked($preset['conjunctionAnd'], true, false), esc_html__('alle müssen zutreffen', 'ausstello'));
            self::checkboxes($key, 'exclude', __('ausschließen', 'ausstello'), $entries, $preset['exclude']);
            echo '</fieldset>';
        }
        echo '</div></div>';
        submit_button(__('Shortcode erzeugen', 'ausstello'));
        echo '</form>';
    }

    private function renderHistory(ShortcodeHistory $history, string $highlight): void
    {
        echo '<h2>' . esc_html__('Verlauf', 'ausstello') . '</h2>';
        echo '<p class="description">' . esc_html__('Gemeinsam für alle. Unbenannte Einträge rotieren nach den letzten 30 heraus, benannte bleiben, bis jemand sie löscht.', 'ausstello') . '</p>';
        if ($history->entries() === []) {
            echo '<p>' . esc_html__('Noch keine Shortcodes erzeugt.', 'ausstello') . '</p>';

            return;
        }
        echo '<table class="widefat striped ausstello-history"><thead><tr>';
        foreach ([__('Shortcode', 'ausstello'), __('Name', 'ausstello'), __('Erzeugt', 'ausstello'), ''] as $head) {
            echo '<th scope="col">' . esc_html($head) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($history->entries() as $entry) {
            $user = get_userdata($entry['userId']);
            printf('<tr%s>', $entry['id'] === $highlight ? ' class="ausstello-highlight"' : '');
            echo '<td>';
            self::copyField($entry['shortcode'], 'ausstello-sc-' . $entry['id']);
            echo '</td><td>';
            printf('<form method="post" action="%s" class="ausstello-inline">', esc_url(admin_url('admin-post.php')));
            printf('<input type="hidden" name="action" value="%s"><input type="hidden" name="id" value="%s">', esc_attr(AdminActions::RENAME), esc_attr($entry['id']));
            wp_nonce_field(AdminActions::RENAME, '_wpnonce', false);
            printf(
                '<input type="text" name="name" value="%s" maxlength="80" aria-label="%s" placeholder="%s"> <button type="submit" class="button">%s</button></form>',
                esc_attr($entry['name']),
                esc_attr__('Name', 'ausstello'),
                esc_attr__('Name (bleibt im Verlauf)', 'ausstello'),
                esc_html__('Benennen', 'ausstello'),
            );
            echo '</td><td>';
            printf(
                '%s<br><span class="description">%s</span>',
                esc_html(wp_date((string) get_option('date_format') . ' ' . (string) get_option('time_format'), $entry['created']) ?: ''),
                esc_html($user instanceof \WP_User ? $user->display_name : '–'),
            );
            echo '</td><td>';
            printf('<a class="button" href="%s">%s</a> ', esc_url(Menu::url(Menu::SHORTCODES, ['load' => $entry['id']])), esc_html__('Ins Formular', 'ausstello'));
            printf('<form method="post" action="%s" class="ausstello-inline">', esc_url(admin_url('admin-post.php')));
            printf('<input type="hidden" name="action" value="%s"><input type="hidden" name="id" value="%s">', esc_attr(AdminActions::DELETE), esc_attr($entry['id']));
            wp_nonce_field(AdminActions::DELETE, '_wpnonce', false);
            printf('<button type="submit" class="button-link button-link-delete">%s</button></form>', esc_html__('Löschen', 'ausstello'));
            echo '</td></tr>';
        }
        echo '</tbody></table>';
    }

    /**
     * @param list<array{id: int, name: string, depth: int}> $entries
     * @param list<int> $selected
     */
    private static function checkboxes(string $key, string $field, string $legend, array $entries, array $selected): void
    {
        printf('<div class="ausstello-choices" role="group" aria-label="%s"><span class="ausstello-choices-legend">%s</span>', esc_attr($legend), esc_html($legend));
        foreach ($entries as $entry) {
            printf(
                '<label style="padding-left:%dem"><input type="checkbox" name="preset[%s][%s][]" value="%d"%s> %s</label>',
                $entry['depth'] * 1.5,
                esc_attr($key),
                esc_attr($field),
                $entry['id'],
                checked(in_array($entry['id'], $selected, true), true, false),
                esc_html($entry['name']),
            );
        }
        echo '</div>';
    }

    private static function copyField(string $shortcode, string $id): void
    {
        printf(
            '<span class="ausstello-copy"><input type="text" readonly class="code ausstello-code" id="%1$s" value="%2$s" aria-label="%3$s"> <button type="button" class="button" data-ausstello-copy="%1$s">%4$s</button></span>',
            esc_attr($id),
            esc_attr($shortcode),
            esc_attr__('Shortcode', 'ausstello'),
            esc_html__('Kopieren', 'ausstello'),
        );
    }

    /**
     * @return array{id: string, shortcode: string, name: string, userId: int, created: int}|null
     */
    private static function find(ShortcodeHistory $history, string $id): ?array
    {
        foreach ($id === '' ? [] : $history->entries() as $entry) {
            if ($entry['id'] === $id) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Formular vorbelegen: mit dem gewaehlten Eintrag, sonst Liste mit Vorgaben.
     *
     * @param array{shortcode: string}|null $entry
     */
    private static function settingsFor(?array $entry): ElementSettings
    {
        if ($entry !== null && preg_match('/^\[(ausstello_[a-z]+)(.*)\]$/s', $entry['shortcode'], $m) === 1) {
            $type = array_search($m[1], ShortcodeAttributes::TAGS, true);
            if (is_string($type)) {
                return ShortcodeAttributes::toSettings($type, shortcode_parse_atts(trim($m[2])));
            }
        }

        return ElementSettings::create('list', null, true, []);
    }
}
