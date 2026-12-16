<?php
/**
 * Plugin Name:       WP Hardening
 * Plugin URI:        https://github.com/asimcreative/wp-hardening
 * Description:       Lightweight, toggleable security hardening: disable XML-RPC, hide the WordPress version, block user enumeration, disable the file editor, generic login errors, security headers and more. Works as a regular plugin or a must-use plugin.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Muhammad Asim Saleem
 * Author URI:        https://www.asimsaleem.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-hardening
 * Domain Path:       /languages
 *
 * @package AsimSaleem\WpHardening
 */

defined( 'ABSPATH' ) || exit;

// Guard against the file being loaded twice (e.g. as a plugin and an mu-plugin).
if ( defined( 'WPHARDENING_VERSION' ) ) {
	return;
}

define( 'WPHARDENING_VERSION', '1.0.0' );
define( 'WPHARDENING_FILE', __FILE__ );
define( 'WPHARDENING_DIR', __DIR__ . '/' );

/*
 * Tiny PSR-4 autoloader for the plugin's own classes. Composer is only used
 * for development tooling, so the plugin works without a vendor directory.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'AsimSaleem\\WpHardening\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = WPHARDENING_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

\AsimSaleem\WpHardening\Plugin::boot();
