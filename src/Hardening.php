<?php
/**
 * Applies the enabled hardening measures.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks for each measure. Every measure is independent and only registered
 * when enabled.
 */
final class Hardening {

	/**
	 * Effective settings.
	 *
	 * @var array<string, mixed>
	 */
	private $settings;

	/**
	 * Whether this plugin defined DISALLOW_FILE_EDIT.
	 *
	 * @var bool
	 */
	private static $defined_file_edit = false;

	/**
	 * Whether a login failed with an error that reveals account existence.
	 *
	 * @var bool
	 */
	private $login_failed = false;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 */
	public function __construct( array $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Whether this plugin defined DISALLOW_FILE_EDIT (for the status screen).
	 *
	 * @return bool
	 */
	public static function defined_file_edit() {
		return self::$defined_file_edit;
	}

	/**
	 * Register hooks for enabled measures.
	 *
	 * @return void
	 */
	public function register() {
		$s = $this->settings;

		if ( $s['disable_xmlrpc'] ) {
			$this->disable_xmlrpc();
		}
		if ( $s['remove_version'] ) {
			$this->remove_version();
		}
		if ( $s['block_user_enumeration'] ) {
			$this->block_user_enumeration();
		}
		if ( $s['restrict_rest_users'] ) {
			add_filter( 'rest_endpoints', array( $this, 'filter_rest_endpoints' ) );
		}
		if ( $s['disable_file_editor'] ) {
			$this->disable_file_editor();
		}
		if ( $s['generic_login_errors'] ) {
			add_filter( 'authenticate', array( $this, 'generic_authenticate_error' ), 99 );
			add_filter( 'login_errors', array( $this, 'generic_login_errors' ) );
		}
		if ( $s['security_headers'] ) {
			add_action( 'send_headers', array( $this, 'send_security_headers' ) );
		}
		if ( $s['disable_application_passwords'] ) {
			add_filter( 'wp_is_application_passwords_available', '__return_false' );
		}
		if ( $s['hide_admin_bar'] ) {
			add_filter( 'show_admin_bar', array( $this, 'filter_admin_bar' ) );
		}
	}

	/*
	 * XML-RPC.
	 */

	/**
	 * Disable XML-RPC and remove its discovery links.
	 *
	 * @return void
	 */
	private function disable_xmlrpc() {
		// Disables methods that require authentication.
		add_filter( 'xmlrpc_enabled', '__return_false' );
		// Removes every remaining method, including pingback.ping (used for DDoS amplification).
		add_filter( 'xmlrpc_methods', '__return_empty_array' );
		add_filter( 'wp_headers', array( $this, 'remove_pingback_header' ) );
		remove_action( 'wp_head', 'rsd_link' );
		// No-op on WordPress 6.3+, where core no longer prints this link.
		remove_action( 'wp_head', 'wlwmanifest_link' );
	}

	/**
	 * Remove the X-Pingback response header.
	 *
	 * @param array $headers Headers.
	 * @return array
	 */
	public function remove_pingback_header( $headers ) {
		if ( is_array( $headers ) ) {
			unset( $headers['X-Pingback'] );
		}
		return $headers;
	}

	/*
	 * WordPress version.
	 */

	/**
	 * Remove the version from the generator tag, feeds and asset URLs.
	 *
	 * @return void
	 */
	private function remove_version() {
		remove_action( 'wp_head', 'wp_generator' );
		// Covers the head meta tag and every feed type.
		add_filter( 'the_generator', '__return_empty_string' );
		add_filter( 'style_loader_src', array( $this, 'filter_asset_src' ), 9999 );
		add_filter( 'script_loader_src', array( $this, 'filter_asset_src' ), 9999 );
		// Script modules, WordPress 6.5+.
		add_filter( 'script_module_loader_src', array( $this, 'filter_asset_src' ), 9999 );
		add_action( 'login_init', array( $this, 'hide_version_on_login_page' ) );
	}

	/**
	 * Hide the version in the load-styles.php and load-scripts.php URLs of
	 * wp-login.php. WordPress prints these with the default asset version and
	 * without a filter, so the default itself is replaced.
	 *
	 * @return void
	 */
	public function hide_version_on_login_page() {
		$version = (string) get_bloginfo( 'version' );
		foreach ( array( wp_styles(), wp_scripts() ) as $assets ) {
			if ( $version === $assets->default_version ) {
				$assets->default_version = $this->asset_version( $version );
			}
		}
	}

	/**
	 * Replace "ver=<WordPress version>" with a site-specific hash, which hides
	 * the version but still changes after an update (keeps cache busting).
	 *
	 * @param string $src Asset URL.
	 * @return string
	 */
	public function filter_asset_src( $src ) {
		if ( ! is_string( $src ) || '' === $src ) {
			return $src;
		}
		$version = (string) get_bloginfo( 'version' );
		return AssetVersion::filter_src( $src, $version, $this->asset_version( $version ) );
	}

	/**
	 * Value shown instead of the WordPress version in asset URLs.
	 *
	 * @param string $version WordPress version.
	 * @return string
	 */
	private function asset_version( $version ) {
		static $replacement = null;
		if ( null === $replacement ) {
			$replacement = substr( wp_hash( 'wphardening-ver-' . $version ), 0, 10 );
		}
		/**
		 * Filter the value that replaces the WordPress version in asset URLs.
		 * Return an empty string to remove the "ver" argument entirely.
		 *
		 * @param string $replacement Replacement value.
		 * @param string $version     WordPress version.
		 */
		return (string) apply_filters( 'wphardening_asset_version', $replacement, $version );
	}

	/*
	 * User enumeration.
	 */

	/**
	 * Block common ways of discovering usernames. The REST users routes are
	 * a separate measure (restrict_rest_users).
	 *
	 * @return void
	 */
	private function block_user_enumeration() {
		// Before redirect_canonical (priority 10) turns ?author=1 into /author/username/.
		add_action( 'template_redirect', array( $this, 'block_author_query' ), 1 );
		add_filter( 'author_link', array( $this, 'filter_author_link' ), 99 );
		add_filter( 'comment_class', array( $this, 'filter_comment_class' ), 99 );
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'remove_users_sitemap' ), 10, 2 );
		add_filter( 'oembed_response_data', array( $this, 'strip_oembed_author' ) );
	}

	/**
	 * Return a 404 to visitors who are not logged in for ?author=N and
	 * ?author_name=x requests (before WordPress redirects them to
	 * /author/username/) and for /author/username/ archives themselves.
	 *
	 * WordPress still renders a feed after a 404, so the posts are removed as
	 * well. Otherwise /author/username/feed/ would list the author's posts and
	 * confirm the username.
	 *
	 * @return void
	 */
	public function block_author_query() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check, no state change; only the keys are used.
		$query = is_array( $_GET ) ? $_GET : array();
		if ( ! UserEnumeration::should_block( is_user_logged_in(), is_author(), $query ) ) {
			return;
		}

		global $wp_query;
		if ( $wp_query instanceof \WP_Query ) {
			$wp_query->set_404();
			$wp_query->posts       = array();
			$wp_query->post        = null;
			$wp_query->post_count  = 0;
			$wp_query->found_posts = 0;
		}
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * Point author links at the home page for visitors, so bylines do not
	 * print /author/username/ (which would also lead to a 404 now).
	 *
	 * @param string $link Author archive URL.
	 * @return string
	 */
	public function filter_author_link( $link ) {
		return UserEnumeration::author_link( $link, is_user_logged_in(), home_url( '/' ) );
	}

	/**
	 * Remove the "comment-author-<username>" class from comments for visitors.
	 *
	 * @param mixed $classes Comment classes.
	 * @return mixed
	 */
	public function filter_comment_class( $classes ) {
		return UserEnumeration::comment_classes( $classes, is_user_logged_in() );
	}

	/**
	 * Remove the users sitemap (it lists author archive URLs, which contain usernames).
	 *
	 * @param mixed  $provider Sitemap provider.
	 * @param string $name     Provider name.
	 * @return mixed
	 */
	public function remove_users_sitemap( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	/**
	 * Remove author name and URL from oEmbed responses.
	 *
	 * @param array $data oEmbed data.
	 * @return array
	 */
	public function strip_oembed_author( $data ) {
		if ( is_array( $data ) ) {
			unset( $data['author_name'], $data['author_url'] );
		}
		return $data;
	}

	/**
	 * Hide /wp/v2/users routes from users without the required capability.
	 *
	 * @param array $endpoints REST endpoints.
	 * @return array
	 */
	public function filter_rest_endpoints( $endpoints ) {
		if ( ! is_array( $endpoints ) ) {
			return $endpoints;
		}
		/**
		 * Filter the capability needed to use the /wp/v2/users list and single-user routes.
		 *
		 * @param string $capability Capability. Default "list_users".
		 */
		$capability = (string) apply_filters( 'wphardening_rest_users_capability', 'list_users' );
		$allowed    = is_user_logged_in() && current_user_can( $capability );
		return RestUsers::filter( $endpoints, $allowed );
	}

	/*
	 * File editor.
	 */

	/**
	 * Disable the theme and plugin file editors.
	 *
	 * @return void
	 */
	private function disable_file_editor() {
		if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
			define( 'DISALLOW_FILE_EDIT', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core constant.
			self::$defined_file_edit = true;
		}

		// Belt and braces, also effective when wp-config.php sets DISALLOW_FILE_EDIT to false.
		add_action( 'admin_menu', array( $this, 'remove_editor_menus' ), 999 );
		add_action( 'network_admin_menu', array( $this, 'remove_editor_menus' ), 999 );
		add_action( 'load-theme-editor.php', array( $this, 'block_editor_screen' ) );
		add_action( 'load-plugin-editor.php', array( $this, 'block_editor_screen' ) );
	}

	/**
	 * Remove editor menu entries.
	 *
	 * @return void
	 */
	public function remove_editor_menus() {
		remove_submenu_page( 'themes.php', 'theme-editor.php' );
		remove_submenu_page( 'tools.php', 'theme-editor.php' ); // Block themes.
		remove_submenu_page( 'plugins.php', 'plugin-editor.php' );
	}

	/**
	 * Refuse access to the editor screens.
	 *
	 * @return void
	 */
	public function block_editor_screen() {
		wp_die(
			esc_html__( 'The file editor is disabled on this site.', 'wp-hardening' ),
			esc_html__( 'File editor disabled', 'wp-hardening' ),
			array( 'response' => 403 )
		);
	}

	/*
	 * Login errors.
	 */

	/**
	 * Codes that reveal whether an account exists.
	 *
	 * @return string[]
	 */
	private function revealing_codes() {
		return array( 'invalid_username', 'invalid_email', 'incorrect_password' );
	}

	/**
	 * Generic login failure message (HTML, safe).
	 *
	 * @return string
	 */
	private function generic_message() {
		return sprintf(
			'<strong>%s</strong> %s',
			esc_html__( 'Error:', 'wp-hardening' ),
			esc_html__( 'The username, email address or password is incorrect.', 'wp-hardening' )
		);
	}

	/**
	 * Replace account-revealing authentication errors with a generic one.
	 * Runs for every login form that uses wp_authenticate() (wp-login.php,
	 * WooCommerce My Account and others).
	 *
	 * @param mixed $user User, WP_Error or null.
	 * @return mixed
	 */
	public function generic_authenticate_error( $user ) {
		if ( ! is_wp_error( $user ) ) {
			return $user;
		}
		if ( ! array_intersect( $user->get_error_codes(), $this->revealing_codes() ) ) {
			return $user; // Keep e.g. "empty password" or other plugins' errors.
		}
		$this->login_failed = true;
		return new \WP_Error( 'wphardening_login_failed', $this->generic_message() );
	}

	/**
	 * Generic message on wp-login.php after a failed login.
	 *
	 * @param string $errors Error HTML.
	 * @return string
	 */
	public function generic_login_errors( $errors ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which wp-login.php screen is shown.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
		if ( 'login' !== $action || ! $this->login_failed ) {
			return $errors;
		}
		return $this->generic_message();
	}

	/*
	 * Headers.
	 */

	/**
	 * Send security headers on front-end requests.
	 *
	 * @return void
	 */
	public function send_security_headers() {
		if ( headers_sent() ) {
			return;
		}
		$headers = HeaderBuilder::build( $this->settings, is_ssl() );
		$headers = HeaderBuilder::without_existing( $headers, headers_list() );

		/**
		 * Filter the security headers right before they are sent.
		 *
		 * @param array<string, string> $headers Header name => value.
		 */
		$headers = apply_filters( 'wphardening_headers', $headers );

		foreach ( (array) $headers as $name => $value ) {
			$name  = preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $name );
			$value = str_replace( array( "\r", "\n" ), '', (string) $value );
			if ( '' !== $name && '' !== $value ) {
				header( $name . ': ' . $value );
			}
		}
	}

	/*
	 * Admin bar.
	 */

	/**
	 * Hide the front-end admin bar for users below editor level.
	 *
	 * @param bool $show Whether to show the admin bar.
	 * @return bool
	 */
	public function filter_admin_bar( $show ) {
		if ( ! $show ) {
			return $show;
		}
		/**
		 * Filter the capability needed to see the front-end admin bar.
		 *
		 * @param string $capability Capability. Default "edit_others_posts" (editors and administrators).
		 */
		$capability = (string) apply_filters( 'wphardening_admin_bar_capability', 'edit_others_posts' );
		return current_user_can( $capability );
	}
}
