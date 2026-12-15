<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

use Werkraum\Ausstello\Client\EnvelopeClient;
use Werkraum\Ausstello\Config\Settings;
use Werkraum\Ausstello\Pages\PageRegistry;
use Werkraum\Ausstello\Pages\RegistryHooks;
use Werkraum\Ausstello\Routing\DetailPrefix;
use Werkraum\Ausstello\Routing\PrefixSync;
use Werkraum\Ausstello\Sitemap\SitemapSource;

/**
 * Seite "ausstello → Einstellungen" (Settings API, Spec Abschnitt 2). Werte, die per
 * Konstante in wp-config.php festliegen, sind gesperrt und behalten beim Speichern
 * ihren Wert. Aendern sich Detail-Seite oder weitere Seiten, wird die
 * Registry neu aufgebaut (die Rewrite-Regeln folgen beim naechsten Aufruf).
 *
 * Bei jedem Aufruf holt die Seite das Detail-Praefix aus ausstello (PrefixSync, nur
 * Anzeige, kein Feld) und zeigt rot, was nicht zusammenpasst (BackendCheck): oben und
 * am Feld „Seite mit Detail-Block“.
 */
final class SettingsPage
{
    public const GROUP = 'ausstello';

    /** Optionen, nach deren Aenderung die Registry neu gebaut wird */
    private const REGISTRY_OPTIONS = ['prefix_mapping', 'extra_pages'];

    public function __construct(
        private readonly EnvelopeClient $client,
        private readonly SitemapSource $sitemap,
        private readonly PrefixSync $prefixSync,
    ) {
    }

    public function register(): void
    {
        add_action('admin_init', [$this, 'registerSettings']);
        foreach (self::REGISTRY_OPTIONS as $key) {
            $option = Settings::OPTIONS[$key];
            add_action('update_option_' . $option, [$this, 'rebuildRegistry']);
            add_action('add_option_' . $option, [$this, 'rebuildRegistry']);
        }
    }

    public function registerSettings(): void
    {
        $o = Settings::OPTIONS;
        register_setting(self::GROUP, $o['backend_url'], ['type' => 'string', 'sanitize_callback' => [$this, 'sanitizeBackendUrl']]);
        register_setting(self::GROUP, $o['timeout'], ['type' => 'string', 'sanitize_callback' => fn (mixed $v): mixed => $this->locked('timeout') ?? SettingsSanitizer::timeout($v)]);
        register_setting(self::GROUP, $o['cache_max_lifetime'], ['type' => 'integer', 'sanitize_callback' => fn (mixed $v): mixed => $this->locked('cache_max_lifetime') ?? SettingsSanitizer::cacheLifetime($v)]);
        register_setting(self::GROUP, $o['prefix_mapping'], ['type' => 'array', 'sanitize_callback' => [SettingsSanitizer::class, 'detailPage']]);
        register_setting(self::GROUP, $o['extra_pages'], ['type' => 'array', 'sanitize_callback' => [SettingsSanitizer::class, 'extraPages']]);
        register_setting(self::GROUP, $o['editor_styles'], ['type' => 'string', 'sanitize_callback' => [SettingsSanitizer::class, 'flag']]);
    }

    /**
     * Eingabe: [url, password, remove]; beim zweiten Durchlauf von WordPress (neue
     * Option) schon die fertige Adresse.
     */
    public function sanitizeBackendUrl(mixed $input): string
    {
        $stored = (string) get_option(Settings::OPTIONS['backend_url'], '');
        $locked = $this->locked('backend_url');
        if ($locked !== null) {
            return (string) $locked;
        }
        if (is_string($input)) {
            return BackendUrlField::combine($input, '', false, $input);
        }
        $input = is_array($input) ? $input : [];
        $url = is_string($input['url'] ?? null) ? trim($input['url']) : '';
        $combined = BackendUrlField::fromForm(
            $url,
            ($input['auth'] ?? '') === '1',
            is_string($input['user'] ?? null) ? $input['user'] : '',
            is_string($input['password'] ?? null) ? $input['password'] : '',
            $stored,
        );
        if ($url !== '' && $combined === '') {
            add_settings_error(Settings::OPTIONS['backend_url'], 'backend_url', __('Die Backend-Adresse ist ungültig, die bisherige bleibt.', 'ausstello'));

            return $stored;
        }

        return $combined;
    }

    public function rebuildRegistry(): void
    {
        RegistryHooks::rebuildNow();
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $settings = Settings::fromWordPress();
        $stored = (string) get_option(Settings::OPTIONS['backend_url'], '');
        $o = Settings::OPTIONS;
        echo '<div class="wrap ausstello-admin"><h1>' . esc_html__('ausstello Einstellungen', 'ausstello') . '</h1>';
        settings_errors();
        if (($_GET['ausstello_notice'] ?? '') === 'cache') { // phpcs:ignore WordPress.Security.NonceVerification -- nur Anzeige
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Der Cache ist geleert.', 'ausstello') . '</p></div>';
        }
        $check = $this->check($settings);
        $this->renderStatus($settings, $check);

        echo '<form method="post" action="options.php">';
        settings_fields(self::GROUP);
        echo '<table class="form-table" role="presentation">';

        $lockedUrl = $settings->isLocked('backend_url');
        $this->row(__('Backend-Adresse', 'ausstello'), 'ausstello-backend-url', function () use ($o, $stored, $lockedUrl): void {
            printf(
                '<input type="text" class="regular-text code" id="ausstello-backend-url" name="%s[url]" value="%s" placeholder="https://mein.ausstello.de"%s>',
                esc_attr($o['backend_url']),
                esc_attr(BackendUrlField::displayHost($stored)),
                $lockedUrl ? ' disabled' : '',
            );
            echo '<p class="description">' . esc_html__('Die Adresse Ihres ausstello, z. B. https://mein.ausstello.de.', 'ausstello') . '</p>';
            $this->lockNote($lockedUrl, 'AUSSTELLO_BACKEND_URL');
            if ($lockedUrl) {
                return;
            }
            // Zugangsdaten braucht fast niemand (nur ein Backend hinter Basic Auth, z. B.
            // Staging): erst nach dem Haken sichtbar, damit niemand ein Passwort sucht.
            $user = BackendUrlField::user($stored);
            printf(
                '<p><label><input type="checkbox" id="ausstello-backend-auth" name="%s[auth]" value="1" data-ausstello-toggle="ausstello-backend-auth-fields"%s> %s</label></p>',
                esc_attr($o['backend_url']),
                checked($user !== '', true, false),
                esc_html__('Das Backend ist zusätzlich mit Benutzer und Passwort geschützt (Basic Auth)', 'ausstello'),
            );
            echo '<div id="ausstello-backend-auth-fields" class="ausstello-auth-fields">';
            echo '<p class="description">' . esc_html__('Nur ankreuzen, wenn Sie diese Zugangsdaten von ausstello bekommen haben. Haken entfernen löscht sie.', 'ausstello') . '</p>';
            printf(
                '<p><label for="ausstello-backend-user">%s</label><br><input type="text" class="regular-text" id="ausstello-backend-user" name="%s[user]" value="%s" autocomplete="off"></p>',
                esc_html__('Benutzer', 'ausstello'),
                esc_attr($o['backend_url']),
                esc_attr($user),
            );
            printf(
                '<p><label for="ausstello-backend-password">%s</label><br><input type="password" class="regular-text" id="ausstello-backend-password" name="%s[password]" value="" autocomplete="new-password" placeholder="%s"></p>',
                esc_html__('Passwort', 'ausstello'),
                esc_attr($o['backend_url']),
                esc_attr(BackendUrlField::hasPassword($stored) ? __('gespeichert – leer lassen, um es zu behalten', 'ausstello') : ''),
            );
            echo '</div>';
        });

        $lockedTimeout = $settings->isLocked('timeout');
        $this->row(__('Zeitlimit (Sekunden)', 'ausstello'), 'ausstello-timeout', function () use ($o, $settings, $lockedTimeout): void {
            printf('<input type="number" class="small-text" id="ausstello-timeout" name="%s" value="%s" min="0.5" max="60" step="0.5"%s>', esc_attr($o['timeout']), esc_attr((string) $settings->timeout()), $lockedTimeout ? ' disabled' : '');
            echo '<p class="description">' . esc_html__('So lange wartet die Seite höchstens auf das Backend.', 'ausstello') . '</p>';
            $this->lockNote($lockedTimeout, 'AUSSTELLO_TIMEOUT');
        });

        $lockedCache = $settings->isLocked('cache_max_lifetime');
        $this->row(__('Max. Cache-Lebensdauer (Sekunden)', 'ausstello'), 'ausstello-cache', function () use ($o, $settings, $lockedCache): void {
            printf('<input type="number" class="small-text" id="ausstello-cache" name="%s" value="%d" min="0" step="1"%s>', esc_attr($o['cache_max_lifetime']), $settings->cacheMaxLifetime(), $lockedCache ? ' disabled' : '');
            echo '<p class="description">' . esc_html__('Obergrenze, wie lange Termine zwischengespeichert werden; 0 = immer frisch vom Backend.', 'ausstello') . '</p>';
            $this->lockNote($lockedCache, 'AUSSTELLO_CACHE_MAX_LIFETIME');
        });

        $detected = $settings->detectedPrefix();
        $detailPages = PageRegistry::fromOption()->detailPages();
        $this->row(__('Seite mit Detail-Block', 'ausstello'), 'ausstello-prefix-page', function () use ($o, $settings, $detected, $detailPages, $check): void {
            echo self::detailPageSelect($o['prefix_mapping'] . '[pageId]', 'ausstello-prefix-page', $settings->detailPageId(), $detailPages); // phpcs:ignore WordPress.Security.EscapeOutput -- in detailPageSelect escaped
            echo '<p class="description">' . esc_html__('Die Seite, auf der der Block „ausstello Detail-Seite“ (oder der Shortcode [ausstello_detail]) steht. Klickt jemand in einer Liste auf einen Termin, zeigt WordPress ihn mit dieser Seite an. Zur Auswahl stehen nur Seiten mit diesem Block; gibt es genau eine, gilt sie automatisch.', 'ausstello');
            if ($detected !== null) {
                /* translators: %s: Termin-Adresse, z. B. /veranstaltungen/<termin> */
                echo ' ' . esc_html(sprintf(__('Die Adressen der Termine bestimmt ausstello: %s', 'ausstello'), $detected . '<termin>'));
            }
            echo '</p>';
            foreach ($check['problems'] as $problem) {
                if ($problem['field']) {
                    echo '<p class="ausstello-field-error" style="color:#d63638;font-weight:600">' . esc_html($problem['message']) . '</p>';
                }
            }
        });

        $extra = $settings->extraPages();
        $this->row(__('Weitere ausstello-Seiten', 'ausstello'), 'ausstello-extra-0', function () use ($o, $extra): void {
            echo '<p class="description">' . esc_html__('Nur nötig, wenn ein ausstello-Block oder -Shortcode außerhalb des normalen Seiteninhalts steht: in Seitenbaukästen wie Elementor, Bricks oder Oxygen oder in einer Theme-Vorlage. Block-Editor, klassischer Editor, Avada, Divi und WPBakery erkennt das Plugin selbst.', 'ausstello') . '</p>';
            // Alle Zeilen auf einmal: „Seite hinzufügen“ haengt eine Kopie der Vorlage an
            // (assets/admin/settings.js); ohne JavaScript bleibt eine leere Zeile wie bisher.
            echo '<div class="ausstello-extra-rows">';
            foreach ([...$extra, ['pageId' => 0, 'type' => 'list']] as $i => $row) {
                echo self::extraRow($o['extra_pages'], (string) $i, $row['pageId'], $row['type']); // phpcs:ignore WordPress.Security.EscapeOutput -- in extraRow escaped
            }
            echo '</div>';
            echo '<template class="ausstello-extra-template">' . self::extraRow($o['extra_pages'], '__i__', 0, 'list') . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in extraRow escaped
            printf('<p><button type="button" class="button ausstello-extra-add" hidden>%s</button></p>', esc_html__('Weitere Seite hinzufügen', 'ausstello'));
        });

        $this->row(__('Editor-Vorschau', 'ausstello'), 'ausstello-editor-styles', function () use ($o, $settings): void {
            printf('<input type="hidden" name="%s" value="0">', esc_attr($o['editor_styles']));
            printf(
                '<label><input type="checkbox" id="ausstello-editor-styles" name="%s" value="1"%s> %s</label>',
                esc_attr($o['editor_styles']),
                checked($settings->editorStyles(), true, false),
                esc_html__('Vorschau im Block-Editor im ausstello-Design', 'ausstello'),
            );
            echo '<p class="description">' . esc_html__('Ausschalten, falls die Vorschau im Editor nach einer Änderung im Backend stört; die Seite selbst bleibt unverändert.', 'ausstello') . '</p>';
        });

        echo '</table>';
        submit_button();
        echo '</form>';

        echo '<h2>' . esc_html__('Cache', 'ausstello') . '</h2>';
        printf('<form method="post" action="%s">', esc_url(admin_url('admin-post.php')));
        printf('<input type="hidden" name="action" value="%s">', esc_attr(AdminActions::FLUSH));
        wp_nonce_field(AdminActions::FLUSH);
        echo '<p>' . esc_html__('Termine, Optionen und Sitemap werden beim nächsten Aufruf neu vom Backend geholt.', 'ausstello') . '</p>';
        submit_button(__('Cache leeren', 'ausstello'), 'secondary', 'ausstello-flush-cache', false);
        echo '</form></div>';
    }

    /**
     * Praefix aus ausstello holen und abgleichen (nur mit Backend-Adresse).
     *
     * Dazu das Ziel des „zurück“-Links aus einem Termin (Listen-URL in ausstello).
     *
     * @return array{reachable: bool|null, problems: list<array{message: string, field: bool}>, backUrl: string|null} reachable null: keine Backend-Adresse
     */
    private function check(Settings $settings): array
    {
        if ($settings->backendBaseUrl() === '') {
            return ['reachable' => null, 'problems' => [], 'backUrl' => null];
        }
        $reachable = $this->client->json('optionen') !== null;
        if ($reachable) {
            $this->prefixSync->sync();
        }
        $settings = Settings::fromWordPress();
        $items = $reachable ? $this->sitemap->items() : [];
        $registry = PageRegistry::fromOption();
        $problems = BackendCheck::problems(
            $items[0]['loc'] ?? null,
            home_url('/'),
            $settings->detailPageId(),
            $settings->detectedPrefix(),
            $registry->detailPages(),
        );

        $backUrl = null;
        $segment = isset($items[0]) ? basename((string) parse_url($items[0]['loc'], PHP_URL_PATH)) : '';
        if ($segment !== '') {
            $detail = $this->client->envelope('termin/' . rawurlencode($segment));
            if ($detail->available && !$detail->isNotFound()) {
                $backUrl = BackLink::fromHtml($detail->html);
                $problems = [...$problems, ...BackendCheck::listProblems($backUrl, home_url('/'), $registry->listPages())];
            }
        }

        return ['reachable' => $reachable, 'problems' => $problems, 'backUrl' => $backUrl];
    }

    /**
     * @param array{reachable: bool|null, problems: list<array{message: string, field: bool}>, backUrl: string|null} $check
     */
    private function renderStatus(Settings $settings, array $check): void
    {
        $base = $settings->backendBaseUrl();
        echo '<h2>' . esc_html__('Verbindung', 'ausstello') . '</h2>';
        if ($check['reachable'] === null) {
            echo '<div class="notice notice-error inline ausstello-notice"><p>' . esc_html__('Noch keine Backend-Adresse eingetragen.', 'ausstello') . '</p></div>';

            return;
        }
        printf(
            '<p>%s <code>%s</code>%s – %s</p>',
            esc_html__('Backend:', 'ausstello'),
            esc_html($base),
            $settings->backendCredentials() !== null ? ' ' . esc_html__('(mit Basic Auth)', 'ausstello') : '',
            $check['reachable'] ? '<strong>' . esc_html__('erreichbar', 'ausstello') . '</strong>' : '<strong class="ausstello-error">' . esc_html__('nicht erreichbar', 'ausstello') . '</strong>',
        );
        foreach ($check['problems'] as $problem) {
            echo '<div class="notice notice-error inline ausstello-notice"><p>' . esc_html($problem['message']) . '</p></div>';
        }

        $detailPages = PageRegistry::fromOption()->detailPages();
        $resolved = DetailPrefix::resolve($settings->detailPageId(), $settings->detectedPrefix(), $detailPages);
        echo '<p>' . esc_html__('Im ausstello-Backend unter „Veröffentlichung → Integration“:', 'ausstello') . '</p><ul class="ul-disc">';
        printf('<li>%s <code>%s</code></li>', esc_html__('Listen-URL („zurück“-Link):', 'ausstello'), esc_html($check['backUrl'] ?? __('(nicht ermittelt)', 'ausstello')));
        printf(
            '<li>%s <code>%s</code>%s</li>',
            esc_html__('Detail-Pfad:', 'ausstello'),
            esc_html($resolved['prefix'] ?? __('(noch nicht ermittelt)', 'ausstello')),
            $resolved['prefix'] !== null ? ' ' . esc_html__('(aus ausstello übernommen)', 'ausstello') : '',
        );
        echo '</ul>';
    }

    private function row(string $label, string $for, \Closure $field): void
    {
        printf('<tr><th scope="row"><label for="%s">%s</label></th><td>', esc_attr($for), esc_html($label));
        $field();
        echo '</td></tr>';
    }

    private function lockNote(bool $locked, string $constant): void
    {
        if ($locked) {
            /* translators: %s: Name der Konstante */
            echo '<p class="description">' . esc_html(sprintf(__('Festgelegt in wp-config.php (%s).', 'ausstello'), $constant)) . '</p>';
        }
    }

    /**
     * Gespeicherter Wert, wenn das Feld per Konstante gesperrt ist (das Formular schickt dann nichts).
     */
    private function locked(string $key): mixed
    {
        return Settings::fromWordPress()->isLocked($key) ? get_option(Settings::OPTIONS[$key], '') : null;
    }

    /**
     * Eine Zeile „Weitere ausstello-Seiten“; $index '__i__' fuer die Vorlage.
     */
    private static function extraRow(string $option, string $index, int $pageId, string $type): string
    {
        $html = '<p class="ausstello-extra-row">';
        $html .= self::pageSelect($option . '[' . $index . '][pageId]', 'ausstello-extra-' . $index, $pageId);
        $html .= sprintf(' <select name="%s[%s][type]" aria-label="%s">', esc_attr($option), esc_attr($index), esc_attr__('Art', 'ausstello'));
        foreach (['list' => __('Liste', 'ausstello'), 'detail' => __('Detail-Seite', 'ausstello')] as $value => $label) {
            $html .= sprintf('<option value="%s"%s>%s</option>', esc_attr($value), selected($type, $value, false), esc_html($label));
        }
        $html .= '</select>';
        $html .= sprintf(' <button type="button" class="button-link ausstello-extra-remove" hidden>%s</button>', esc_html__('Entfernen', 'ausstello'));

        return $html . '</p>';
    }

    /**
     * Auswahl nur unter Seiten mit Detail-Block; eine gespeicherte Seite ohne Block
     * bleibt sichtbar (gekennzeichnet), damit Speichern sie nicht stillschweigend leert.
     *
     * @param array<int, string> $detailPages Seiten-Id => Pfad
     */
    private static function detailPageSelect(string $name, string $id, int $selected, array $detailPages): string
    {
        $options = [];
        foreach ($detailPages as $pageId => $path) {
            $options[$pageId] = sprintf('%s (%s)', get_the_title($pageId), PageRegistry::normalize($path));
        }
        if ($selected > 0 && !isset($options[$selected])) {
            /* translators: %s: Seitentitel */
            $options[$selected] = sprintf(__('%s – kein Detail-Block gefunden', 'ausstello'), get_the_title($selected));
        }
        $none = match (true) {
            $detailPages === [] => __('— noch keine Seite mit Detail-Block —', 'ausstello'),
            /* translators: %s: Titel der einzigen Detail-Seite */
            count($detailPages) === 1 => sprintf(__('— automatisch: „%s“ —', 'ausstello'), get_the_title((int) array_key_first($detailPages))),
            default => __('— bitte wählen —', 'ausstello'),
        };

        $html = sprintf('<select name="%s" id="%s"><option value="0">%s</option>', esc_attr($name), esc_attr($id), esc_html($none));
        foreach ($options as $pageId => $label) {
            $html .= sprintf('<option value="%d"%s>%s</option>', $pageId, selected($selected, $pageId, false), esc_html($label));
        }

        return $html . '</select>';
    }

    public function enqueue(): void
    {
        wp_enqueue_style('ausstello-admin', plugins_url('assets/admin/admin.css', AUSSTELLO_FILE), [], AUSSTELLO_VERSION);
        wp_enqueue_script('ausstello-admin-settings', plugins_url('assets/admin/settings.js', AUSSTELLO_FILE), [], AUSSTELLO_VERSION, true);
    }

    private static function pageSelect(string $name, string $id, int $selected, ?string $none = null): string
    {
        return (string) wp_dropdown_pages([
            'name' => $name,
            'id' => $id,
            'selected' => $selected,
            'show_option_none' => $none ?? __('— keine —', 'ausstello'),
            'option_none_value' => '0',
            'echo' => 0,
        ]);
    }
}
