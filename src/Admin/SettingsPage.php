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
 * ihren Wert. Aendern sich Listen-Seite, Praefix oder weitere Seiten, wird die
 * Registry neu aufgebaut (die Rewrite-Regeln folgen beim naechsten Aufruf).
 *
 * Bei jedem Aufruf holt die Seite das Detail-Praefix aus ausstello (PrefixSync) und
 * zeigt rot, was nicht zusammenpasst (BackendCheck): oben und am Feld „Detail-Präfix“.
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
        register_setting(self::GROUP, $o['prefix_mapping'], ['type' => 'array', 'sanitize_callback' => [$this, 'sanitizePrefix']]);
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
        $combined = BackendUrlField::combine($url, is_string($input['password'] ?? null) ? $input['password'] : '', ($input['remove'] ?? '') === '1', $stored);
        if ($url !== '' && $combined === '') {
            add_settings_error(Settings::OPTIONS['backend_url'], 'backend_url', __('Die Backend-Adresse ist ungültig, die bisherige bleibt.', 'ausstello'));

            return $stored;
        }

        return $combined;
    }

    /**
     * Ungueltiges Praefix: Fehlermeldung, Praefix wieder automatisch.
     *
     * @return array{prefix: string, pageId: int}
     */
    public function sanitizePrefix(mixed $input): array
    {
        $mapping = SettingsSanitizer::prefixMapping($input);
        if ($mapping === null) {
            add_settings_error(Settings::OPTIONS['prefix_mapping'], 'prefix', __('Das Detail-Präfix darf nur Buchstaben, Ziffern, - _ . ~ und / enthalten.', 'ausstello'));

            return ['prefix' => '', 'pageId' => SettingsSanitizer::pageId(is_array($input) ? ($input['pageId'] ?? null) : null)];
        }

        return $mapping;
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
        echo '<div class="wrap"><h1>' . esc_html__('ausstello Einstellungen', 'ausstello') . '</h1>';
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
                '<input type="text" class="regular-text code" id="ausstello-backend-url" name="%s[url]" value="%s" placeholder="https://ausstello.example"%s>',
                esc_attr($o['backend_url']),
                esc_attr(BackendUrlField::display($stored)),
                $lockedUrl ? ' disabled' : '',
            );
            echo '<p class="description">' . esc_html__('Nur Host und Port zählen. Für ein Backend hinter Passwort (Basic Auth) den Benutzer in die Adresse schreiben: https://benutzer@host – das Passwort kommt ins Feld darunter.', 'ausstello') . '</p>';
            printf(
                '<p><label for="ausstello-backend-password">%s</label><br><input type="password" class="regular-text" id="ausstello-backend-password" name="%s[password]" value="" autocomplete="new-password" placeholder="%s"%s></p>',
                esc_html__('Passwort (Basic Auth)', 'ausstello'),
                esc_attr($o['backend_url']),
                esc_attr(BackendUrlField::hasPassword($stored) ? __('gespeichert – leer lassen, um es zu behalten', 'ausstello') : ''),
                $lockedUrl ? ' disabled' : '',
            );
            if (BackendUrlField::hasPassword($stored) && !$lockedUrl) {
                printf('<label><input type="checkbox" name="%s[remove]" value="1"> %s</label>', esc_attr($o['backend_url']), esc_html__('Gespeichertes Passwort entfernen', 'ausstello'));
            }
            $this->lockNote($lockedUrl, 'AUSSTELLO_BACKEND_URL');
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

        $input = $settings->prefixMapping();
        $detected = $settings->detectedPrefix();
        $detailPages = PageRegistry::fromOption()->detailPages();
        $this->row(__('Detail-Präfix', 'ausstello'), 'ausstello-prefix', function () use ($o, $input, $detected, $detailPages, $check): void {
            printf(
                '<input type="text" class="regular-text code" id="ausstello-prefix" name="%s[prefix]" value="%s" placeholder="%s"> ',
                esc_attr($o['prefix_mapping']),
                esc_attr($input['prefix']),
                /* translators: %s: Praefix aus ausstello, z. B. /veranstaltungen/ */
                esc_attr($detected !== null ? sprintf(__('automatisch: %s', 'ausstello'), $detected) : __('automatisch', 'ausstello')),
            );
            echo '<label for="ausstello-prefix-page">' . esc_html__('zeigt Termine mit der Detail-Seite', 'ausstello') . '</label> ';
            $only = count($detailPages) === 1 ? get_the_title((int) array_key_first($detailPages)) : null;
            echo self::pageSelect( // phpcs:ignore WordPress.Security.EscapeOutput -- wp_dropdown_pages
                $o['prefix_mapping'] . '[pageId]',
                'ausstello-prefix-page',
                $input['pageId'],
                /* translators: %s: Titel der einzigen Detail-Seite */
                $only !== null ? sprintf(__('— automatisch: „%s“ —', 'ausstello'), $only) : __('— automatisch —', 'ausstello'),
            );
            echo '<p class="description">';
            if ($detected !== null) {
                /* translators: %s: Praefix aus ausstello, z. B. /veranstaltungen/ */
                echo esc_html(sprintf(__('Leer lassen: Das Präfix kommt automatisch aus ausstello (Detail-Pfad unter „Veröffentlichung → Integration“, zuletzt ermittelt: %s).', 'ausstello'), $detected));
            } else {
                echo esc_html__('Leer lassen: Das Präfix kommt automatisch aus ausstello (Detail-Pfad unter „Veröffentlichung → Integration“), sobald dort Termine veröffentlicht sind.', 'ausstello');
            }
            echo ' ' . esc_html__('Von Hand nur eintragen, wenn es sich nicht ermitteln lässt – dann muss es 1:1 mit dem Detail-Pfad in ausstello übereinstimmen. Beispiel: Präfix /veranstaltungen/ mit der Seite „Termin“ – Termine stehen dann unter /veranstaltungen/<termin>, die Liste kann auf /veranstaltungen liegen. Echte Unterseiten unter dem Präfix bleiben erreichbar.', 'ausstello') . '</p>';
            foreach ($check['problems'] as $problem) {
                if ($problem['field']) {
                    echo '<p class="ausstello-field-error" style="color:#d63638;font-weight:600">' . esc_html($problem['message']) . '</p>';
                }
            }
        });

        $extra = $settings->extraPages();
        $this->row(__('Weitere ausstello-Seiten', 'ausstello'), 'ausstello-extra-0', function () use ($o, $extra): void {
            echo '<p class="description">' . esc_html__('Nur für Seiten, deren Inhalt das Plugin nicht sieht, z. B. mit einem Seitenbaukasten gebaut. Seiten mit ausstello-Block oder -Shortcode im Inhalt werden automatisch erkannt.', 'ausstello') . '</p>';
            $rows = [...$extra, ['pageId' => 0, 'type' => 'list']];
            foreach ($rows as $i => $row) {
                echo '<p>';
                echo self::pageSelect($o['extra_pages'] . '[' . $i . '][pageId]', 'ausstello-extra-' . $i, $row['pageId']); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_dropdown_pages
                printf(' <select name="%s[%d][type]" aria-label="%s">', esc_attr($o['extra_pages']), $i, esc_attr__('Art', 'ausstello'));
                foreach (['list' => __('Liste', 'ausstello'), 'detail' => __('Detail-Seite', 'ausstello')] as $value => $label) {
                    printf('<option value="%s"%s>%s</option>', esc_attr($value), selected($row['type'], $value, false), esc_html($label));
                }
                echo '</select></p>';
            }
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
            $settings->prefixMapping(),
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
        $input = $settings->prefixMapping();
        $resolved = DetailPrefix::resolve($input['prefix'], $input['pageId'], $settings->detectedPrefix(), $detailPages);
        echo '<p>' . esc_html__('Im ausstello-Backend unter „Veröffentlichung → Integration“:', 'ausstello') . '</p><ul class="ul-disc">';
        printf('<li>%s <code>%s</code></li>', esc_html__('Listen-URL („zurück“-Link):', 'ausstello'), esc_html($check['backUrl'] ?? __('(nicht ermittelt)', 'ausstello')));
        printf(
            '<li>%s <code>%s</code>%s</li>',
            esc_html__('Detail-Präfix:', 'ausstello'),
            esc_html($resolved['prefix'] ?? __('(noch nicht ermittelt)', 'ausstello')),
            $resolved['source'] === 'detected' ? ' ' . esc_html__('(aus ausstello übernommen)', 'ausstello') : '',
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
