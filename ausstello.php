<?php
/**
 * Plugin Name:       ausstello
 * Description:       Termine aus ausstello auf WordPress-Seiten: Liste mit Filtern, Teaser und Detailseite mit vollständigen SEO-Daten.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            werkraum Digitalmanufaktur GmbH
 * Author URI:        https://werkraum.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ausstello
 * Update URI:        https://github.com/werkraum/ausstello-wordpress
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

// Version nur zusammen mit dem Plugin-Header aendern (Release-Workflow prueft beides).
define('AUSSTELLO_VERSION', '0.1.0');
define('AUSSTELLO_FILE', __FILE__);
define('AUSSTELLO_DIR', __DIR__ . '/');

// Ohne vendor/ (Checkout ohne composer install) nur ein Hinweis im Admin, kein Fatal Error.
if (!is_readable(AUSSTELLO_DIR . 'vendor/autoload.php')) {
    add_action('admin_notices', static function (): void {
        if (!current_user_can('activate_plugins')) {
            return;
        }
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__(
                'ausstello: Die Abhängigkeiten fehlen (vendor/autoload.php). Bitte das Plugin aus dem Release-ZIP installieren oder im Plugin-Ordner „composer install“ ausführen.',
                'ausstello'
            )
        );
    });

    return;
}

require_once AUSSTELLO_DIR . 'vendor/autoload.php';

add_action('plugins_loaded', [Werkraum\Ausstello\Plugin::class, 'boot']);
register_activation_hook(__FILE__, [Werkraum\Ausstello\Routing\Rewrite::class, 'activate']);
register_deactivation_hook(__FILE__, [Werkraum\Ausstello\Routing\Rewrite::class, 'deactivate']);
register_deactivation_hook(__FILE__, [Werkraum\Ausstello\Routing\PrefixSync::class, 'deactivate']);
