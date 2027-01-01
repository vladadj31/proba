<?php
/**
 * Sample WordPress config for MATRIX PRINT DOO.
 * scripts/setup.sh writes wordpress/wp-config.php with local secrets.
 * Do not commit the generated wp-config.php.
 */

define('DB_NAME', 'matrixprint');
define('DB_USER', 'matrixprint');
define('DB_PASSWORD', 'change-me');
define('DB_HOST', '127.0.0.1');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');

define('AUTH_KEY',         'put-unique-phrase-here');
define('SECURE_AUTH_KEY',  'put-unique-phrase-here');
define('LOGGED_IN_KEY',    'put-unique-phrase-here');
define('NONCE_KEY',        'put-unique-phrase-here');
define('AUTH_SALT',        'put-unique-phrase-here');
define('SECURE_AUTH_SALT', 'put-unique-phrase-here');
define('LOGGED_IN_SALT',   'put-unique-phrase-here');
define('NONCE_SALT',       'put-unique-phrase-here');

$table_prefix = 'wp_';

define('WP_DEBUG', false);
define('WP_HOME', 'http://matriks.loc');
define('WP_SITEURL', 'http://matriks.loc');
define('FS_METHOD', 'direct');

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

require_once ABSPATH . 'wp-settings.php';
