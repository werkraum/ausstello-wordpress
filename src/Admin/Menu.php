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
        add_menu_page('ausstello', 'ausstello', 'edit_pages', self::SHORTCODES, [$this->shortcodes, 'render'], 'dashicons-calendar-alt', 58);
        $shortcodes = add_submenu_page(self::SHORTCODES, __('ausstello Shortcodes', 'ausstello'), __('Shortcodes', 'ausstello'), 'edit_pages', self::SHORTCODES, [$this->shortcodes, 'render']);
        add_submenu_page(self::SHORTCODES, __('ausstello Einstellungen', 'ausstello'), __('Einstellungen', 'ausstello'), 'manage_options', self::SETTINGS, [$this->settings, 'render']);
        if (is_string($shortcodes)) {
            add_action('admin_print_scripts-' . $shortcodes, [$this->shortcodes, 'enqueue']);
        }
    }

    /**
     * @param array<string, string> $args
     */
    public static function url(string $page, array $args = []): string
    {
        return add_query_arg($args, admin_url('admin.php?page=' . $page));
    }
}
