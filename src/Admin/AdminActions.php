<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

use Werkraum\Ausstello\Request\ElementSettings;
use Werkraum\Ausstello\Request\ShortcodeAttributes;

/**
 * Formular-Aktionen der Admin-Seiten ueber admin-post.php: Cache leeren,
 * Shortcode erzeugen, Verlaufseintrag benennen oder loeschen. Jede Aktion prueft
 * zuerst Recht und Nonce; ohne beides bricht sie mit wp_die ab. Die Methoden geben
 * das Ziel der Weiterleitung zurueck (testbar), register() leitet weiter.
 */
final class AdminActions
{
    public const FLUSH = 'ausstello_flush_cache';
    public const GENERATE = 'ausstello_shortcode_generate';
    public const RENAME = 'ausstello_shortcode_rename';
    public const DELETE = 'ausstello_shortcode_delete';

    /** Aktion => noetiges Recht */
    public const CAPABILITIES = [
        self::FLUSH => 'manage_options',
        self::GENERATE => 'edit_pages',
        self::RENAME => 'edit_pages',
        self::DELETE => 'edit_pages',
    ];

    /**
     * @param \Closure(): void $flushCache leert den Cache des Plugins (TransientCache::flush)
     */
    public function __construct(private readonly \Closure $flushCache)
    {
    }

    public function register(): void
    {
        foreach ([self::FLUSH => 'flush', self::GENERATE => 'generate', self::RENAME => 'rename', self::DELETE => 'delete'] as $action => $method) {
            add_action('admin_post_' . $action, function () use ($method): void {
                wp_safe_redirect($this->{$method}(wp_unslash($_POST))); // phpcs:ignore WordPress.Security.NonceVerification -- prueft guard()
                exit;
            });
        }
    }

    /**
     * @param array<string, mixed> $post
     */
    public function flush(array $post = []): string
    {
        $this->guard(self::FLUSH);
        ($this->flushCache)();

        return Menu::url(Menu::SETTINGS, ['ausstello_notice' => 'cache']);
    }

    /**
     * @param array<string, mixed> $post Formular des Generators
     */
    public function generate(array $post): string
    {
        $this->guard(self::GENERATE);
        $shortcode = ShortcodeAttributes::fromSettings(self::settingsFromForm($post));
        $history = self::history();
        $history->add($shortcode, (int) get_current_user_id(), time());
        self::saveHistory($history);

        return Menu::url(Menu::SHORTCODES, ['entry' => ShortcodeHistory::idFor($shortcode)]);
    }

    /**
     * @param array<string, mixed> $post
     */
    public function rename(array $post): string
    {
        $this->guard(self::RENAME);
        $history = self::history();
        if ($history->rename(self::string($post['id'] ?? ''), self::string($post['name'] ?? ''))) {
            self::saveHistory($history);
        }

        return Menu::url(Menu::SHORTCODES);
    }

    /**
     * @param array<string, mixed> $post
     */
    public function delete(array $post): string
    {
        $this->guard(self::DELETE);
        $history = self::history();
        if ($history->delete(self::string($post['id'] ?? ''))) {
            self::saveHistory($history);
        }

        return Menu::url(Menu::SHORTCODES, ['ausstello_notice' => 'deleted']);
    }

    /**
     * Formularfelder: type, per_page, hide_filterbar, preset[<art>][ids][], preset[<art>][and],
     * preset[<art>][exclude][].
     *
     * @param array<string, mixed> $post
     */
    public static function settingsFromForm(array $post): ElementSettings
    {
        $type = in_array($post['type'] ?? null, ElementSettings::TYPES, true) ? (string) $post['type'] : 'list';
        $raw = is_array($post['preset'] ?? null) ? $post['preset'] : [];
        $preset = [];
        foreach (ElementSettings::PRESET_KEYS as $key) {
            $values = is_array($raw[$key] ?? null) ? $raw[$key] : [];
            $preset[$key] = [
                'ids' => $values['ids'] ?? [],
                'conjunctionAnd' => ($values['and'] ?? '') === '1',
                'exclude' => $values['exclude'] ?? [],
            ];
        }

        return ElementSettings::create($type, self::string($post['per_page'] ?? ''), ($post['hide_filterbar'] ?? '') !== '1', $preset);
    }

    public static function history(): ShortcodeHistory
    {
        return ShortcodeHistory::fromArray(get_option(ShortcodeHistory::OPTION, []));
    }

    private static function saveHistory(ShortcodeHistory $history): void
    {
        update_option(ShortcodeHistory::OPTION, $history->toArray(), false);
    }

    private function guard(string $action): void
    {
        if (!current_user_can(self::CAPABILITIES[$action])) {
            wp_die(esc_html__('Dafür fehlen die Rechte.', 'ausstello'), '', ['response' => 403]);
        }
        check_admin_referer($action);
    }

    private static function string(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
