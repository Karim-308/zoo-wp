<?php
define( 'DB_NAME', 'wordpress_local' );
define( 'DB_USER', 'sqlite' );
define( 'DB_PASSWORD', 'sqlite' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8' );
define( 'DB_COLLATE', '' );

define( 'AUTH_KEY',         'local-dev-auth-key-2026' );
define( 'SECURE_AUTH_KEY',  'local-dev-secure-auth-key-2026' );
define( 'LOGGED_IN_KEY',    'local-dev-logged-in-key-2026' );
define( 'NONCE_KEY',        'local-dev-nonce-key-2026' );
define( 'AUTH_SALT',        'local-dev-auth-salt-2026' );
define( 'SECURE_AUTH_SALT', 'local-dev-secure-auth-salt-2026' );
define( 'LOGGED_IN_SALT',   'local-dev-logged-in-salt-2026' );
define( 'NONCE_SALT',       'local-dev-nonce-salt-2026' );

$table_prefix = 'wp_';

define( 'WP_HOME', 'http://127.0.0.1:8000' );
define( 'WP_SITEURL', 'http://127.0.0.1:8000' );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'FS_METHOD', 'direct' );
define( 'WP_DEBUG', false );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
