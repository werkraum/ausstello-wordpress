<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

// ausstello.php bricht ohne ABSPATH ab (Direktaufruf-Schutz).
if (!defined('ABSPATH')) {
    define('ABSPATH', sys_get_temp_dir() . '/ausstello-wordpress/');
}

require_once __DIR__ . '/stubs/WP_Error.php';
require_once __DIR__ . '/stubs/wordpress/class-wp-block-parser-block.php';
require_once __DIR__ . '/stubs/wordpress/class-wp-block-parser-frame.php';
require_once __DIR__ . '/stubs/wordpress/class-wp-block-parser.php';
require_once __DIR__ . '/stubs/WP.php';
