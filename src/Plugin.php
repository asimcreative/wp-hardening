<?php
/**
 * Plugin bootstrap.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening;

use AsimSaleem\WpHardening\Admin\SettingsPage;

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything together.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Boot. Runs as soon as the main file is loaded so that measures such as
	 * DISALLOW_FILE_EDIT are applied as early as possible.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		( new Hardening( self::settings() ) )->register();

		if ( is_admin() ) {
			( new SettingsPage() )->register();
			if ( ! self::is_mu_plugin() ) {
				add_filter( 'plugin_action_links_' . plugin_basename( WPHARDENING_FILE ), array( __CLASS__, 'action_links' ) );
			}
		}
	}

	/**
	 * Effective settings: stored values merged over defaults, then the
	 * "wphardening_settings" filter (handy for forcing values from an
	 * mu-plugin).
	 *
	 * @return array<string, mixed>
	 */
	public static function settings() {
		$settings = Settings::from_storage( get_option( Settings::OPTION, array() ) );

		/**
		 * Filter the effective settings. Values are sanitized again afterwards.
		 *
		 * @param array<string, mixed> $settings Settings.
		 */
		$filtered = apply_filters( 'wphardening_settings', $settings );

		return Settings::from_storage( is_array( $filtered ) ? $filtered : $settings );
	}

	/**
	 * Whether the plugin is loaded from the mu-plugins directory.
	 *
	 * @return bool
	 */
	public static function is_mu_plugin() {
		if ( ! defined( 'WPMU_PLUGIN_DIR' ) ) {
			return false;
		}
		$file   = wp_normalize_path( WPHARDENING_FILE );
		$mu_dir = trailingslashit( wp_normalize_path( WPMU_PLUGIN_DIR ) );
		return 0 === strpos( $file, $mu_dir );
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		if ( self::is_mu_plugin() ) {
			$relative = ltrim( str_replace( wp_normalize_path( WPMU_PLUGIN_DIR ), '', wp_normalize_path( WPHARDENING_DIR ) ), '/' );
			load_muplugin_textdomain( 'wp-hardening', untrailingslashit( $relative ) . '/languages' );
			return;
		}
		load_plugin_textdomain( 'wp-hardening', false, dirname( plugin_basename( WPHARDENING_FILE ) ) . '/languages' );
	}

	/**
	 * Add a "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . SettingsPage::SLUG ) ),
				esc_html__( 'Settings', 'wp-hardening' )
			)
		);
		return $links;
	}
}
