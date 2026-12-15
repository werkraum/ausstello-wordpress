<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Admin;

/**
 * Eigener Menuepunkt "ausstello" oben in der Admin-Seitenleiste (nicht unter
 * Einstellungen oder Werkzeuge): "Shortcodes" fuer alle, die Seiten bearbeiten,
 * "Einstellungen" fuer Administratoren.
 */
final readonly class Menu
{
    public const SHORTCODES = 'ausstello';
    public const SETTINGS = 'ausstello-einstellungen';

    public function __construct(private SettingsPage $settings, private ShortcodePage $shortcodes)
    {
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addPages']);
    }

    public function addPages(): void
    {
        add_menu_page('ausstello', 'ausstello', 'edit_pages', self::SHORTCODES, [$this->shortcodes, 'render'], self::icon(), 58);
        $shortcodes = add_submenu_page(self::SHORTCODES, __('ausstello Shortcodes', 'ausstello'), __('Shortcodes', 'ausstello'), 'edit_pages', self::SHORTCODES, [$this->shortcodes, 'render']);
        $settings = add_submenu_page(self::SHORTCODES, __('ausstello Einstellungen', 'ausstello'), __('Einstellungen', 'ausstello'), 'manage_options', self::SETTINGS, [$this->settings, 'render']);
        if (is_string($shortcodes)) {
            add_action('admin_print_scripts-' . $shortcodes, [$this->shortcodes, 'enqueue']);
        }
        if (is_string($settings)) {
            add_action('admin_print_scripts-' . $settings, [$this->settings, 'enqueue']);
        }
    }

    /**
     * Das ausstello-Zeichen (assets/icon.svg, das "a" aus dem Backend) als Data-URI;
     * WordPress faerbt es passend zum Admin-Farbschema ein.
     */
    public static function icon(): string
    {
        $svg = @file_get_contents(AUSSTELLO_DIR . 'assets/icon.svg'); // phpcs:ignore WordPress.WP.AlternativeFunctions -- lokale Datei

        return is_string($svg) && $svg !== '' ? 'data:image/svg+xml;base64,' . base64_encode($svg) : 'dashicons-calendar-alt';
    }

    /**
     * @param array<string, string> $args
     */
    public static function url(string $page, array $args = []): string
    {
        return add_query_arg($args, admin_url('admin.php?page=' . $page));
    }
}
