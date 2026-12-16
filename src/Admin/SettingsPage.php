<?php
/**
 * Settings → Hardening screen (settings + status).
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening\Admin;

use AsimSaleem\WpHardening\Hardening;
use AsimSaleem\WpHardening\HeaderBuilder;
use AsimSaleem\WpHardening\Plugin;
use AsimSaleem\WpHardening\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen built on the WordPress Settings API.
 *
 * Saving goes through options.php: settings_fields() prints the nonce, and
 * WordPress checks it plus the "manage_options" capability before calling
 * Settings::sanitize().
 */
final class SettingsPage {

	const SLUG  = 'wp-hardening';
	const GROUP = 'wphardening';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Add the page under Settings.
	 *
	 * @return void
	 */
	public function add_page() {
		add_options_page(
			__( 'WP Hardening', 'wp-hardening' ),
			__( 'Hardening', 'wp-hardening' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Register the option, sections and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
				'show_in_rest'      => false,
			)
		);

		foreach ( $this->sections() as $section_id => $section ) {
			add_settings_section( $section_id, $section['title'], array( $this, 'render_section' ), self::SLUG );
			foreach ( $section['fields'] as $key => $field ) {
				add_settings_field(
					'wphardening_' . $key,
					$field['label'],
					array( $this, 'render_field' ),
					self::SLUG,
					$section_id,
					array_merge( $field, array( 'key' => $key ) )
				);
			}
		}
	}

	/**
	 * Section and field definitions.
	 *
	 * @return array<string, array{title: string, description: string, fields: array<string, array>}>
	 */
	private function sections() {
		return array(
			'wphardening_surface' => array(
				'title'       => __( 'Attack surface', 'wp-hardening' ),
				'description' => __( 'Turn off features most sites do not need.', 'wp-hardening' ),
				'fields'      => array(
					'disable_xmlrpc'                => array(
						'type'        => 'checkbox',
						'label'       => __( 'Disable XML-RPC', 'wp-hardening' ),
						'description' => __( 'Disables all XML-RPC methods (including pingbacks), removes the X-Pingback header and the RSD link. Jetpack and some old mobile/desktop publishing apps need XML-RPC.', 'wp-hardening' ),
					),
					'remove_version'                => array(
						'type'        => 'checkbox',
						'label'       => __( 'Hide WordPress version', 'wp-hardening' ),
						'description' => __( 'Removes the generator tag from the page head and feeds, and replaces "ver=" values equal to the WordPress version in script and style URLs with a site-specific hash (cache busting keeps working).', 'wp-hardening' ),
					),
					'disable_file_editor'           => array(
						'type'        => 'checkbox',
						'label'       => __( 'Disable file editor', 'wp-hardening' ),
						'description' => __( 'Defines DISALLOW_FILE_EDIT (if wp-config.php has not), removes the Theme and Plugin File Editor menus and blocks those screens.', 'wp-hardening' ),
					),
					'disable_application_passwords' => array(
						'type'        => 'checkbox',
						'label'       => __( 'Disable application passwords', 'wp-hardening' ),
						'description' => __( 'Turns off application passwords for REST API / XML-RPC authentication. Leave this off if any app or integration logs in with an application password.', 'wp-hardening' ),
					),
				),
			),
			'wphardening_users'   => array(
				'title'       => __( 'Users and login', 'wp-hardening' ),
				'description' => __( 'Make it harder to discover usernames and guess passwords.', 'wp-hardening' ),
				'fields'      => array(
					'block_user_enumeration' => array(
						'type'        => 'checkbox',
						'label'       => __( 'Block user enumeration', 'wp-hardening' ),
						'description' => __( 'For visitors who are not logged in: returns 404 for ?author=N requests and /author/username/ archives, points author links at the home page, removes comment-author-username classes and the users sitemap, and strips author details from oEmbed responses.', 'wp-hardening' ),
					),
					'restrict_rest_users'    => array(
						'type'        => 'checkbox',
						'label'       => __( 'Restrict REST users endpoint', 'wp-hardening' ),
						'description' => __( 'Hides /wp/v2/users and /wp/v2/users/{id} from everyone except logged-in users who can list users (administrators). /wp/v2/users/me keeps working.', 'wp-hardening' ),
					),
					'generic_login_errors'   => array(
						'type'        => 'checkbox',
						'label'       => __( 'Generic login errors', 'wp-hardening' ),
						'description' => __( 'Shows the same message for an unknown username, unknown email and wrong password, so the login form does not reveal which accounts exist.', 'wp-hardening' ),
					),
					'hide_admin_bar'         => array(
						'type'        => 'checkbox',
						'label'       => __( 'Hide admin bar for non-editors', 'wp-hardening' ),
						'description' => __( 'Hides the front-end toolbar for users who cannot edit others\' posts (subscribers, customers, contributors, authors).', 'wp-hardening' ),
					),
				),
			),
			'wphardening_headers' => array(
				'title'       => __( 'Security headers', 'wp-hardening' ),
				'description' => __( 'Sent on front-end responses. WordPress already sends X-Frame-Options on the dashboard and login screen. Headers already set by another plugin are not duplicated; headers added by your web server or CDN cannot be detected.', 'wp-hardening' ),
				'fields'      => array(
					'security_headers'              => array(
						'type'        => 'checkbox',
						'label'       => __( 'Send security headers', 'wp-hardening' ),
						'description' => __( 'Master switch for every header below, including HSTS.', 'wp-hardening' ),
					),
					'header_x_content_type_options' => array(
						'type'        => 'checkbox',
						'label'       => __( 'X-Content-Type-Options', 'wp-hardening' ),
						'description' => __( 'Sends "nosniff" so browsers do not guess content types.', 'wp-hardening' ),
					),
					'header_x_frame_options'        => array(
						'type'        => 'select',
						'label'       => __( 'X-Frame-Options', 'wp-hardening' ),
						'description' => __( 'Stops other sites from embedding yours in a frame (clickjacking).', 'wp-hardening' ),
						'options'     => array(
							'SAMEORIGIN' => 'SAMEORIGIN',
							'DENY'       => 'DENY',
							''           => __( 'Do not send', 'wp-hardening' ),
						),
					),
					'header_referrer_policy'        => array(
						'type'        => 'select',
						'label'       => __( 'Referrer-Policy', 'wp-hardening' ),
						'description' => __( 'How much of the page URL is shared with other sites.', 'wp-hardening' ),
						'options'     => array_combine(
							array_filter( Settings::choices()['header_referrer_policy'] ),
							array_filter( Settings::choices()['header_referrer_policy'] )
						) + array( '' => __( 'Do not send', 'wp-hardening' ) ),
					),
					'header_permissions_policy'     => array(
						'type'        => 'text',
						'label'       => __( 'Permissions-Policy', 'wp-hardening' ),
						'description' => __( 'Comma-separated directives, e.g. camera=(), microphone=(), geolocation=(self). Invalid directives are dropped when saving. Leave empty to not send the header. Remove geolocation=() if you use a store locator or map that asks for the visitor\'s location.', 'wp-hardening' ),
					),
					'hsts'                          => array(
						'type'        => 'checkbox',
						'label'       => __( 'HSTS (Strict-Transport-Security)', 'wp-hardening' ),
						'description' => __( 'Only sent over HTTPS. Warning: once browsers see this header they refuse plain HTTP for your domain until max-age expires. Enable it only when HTTPS works for the whole site and will stay that way; start with a short max-age.', 'wp-hardening' ),
						'warning'     => true,
					),
					'hsts_max_age'                  => array(
						'type'        => 'number',
						'label'       => __( 'HSTS max-age (seconds)', 'wp-hardening' ),
						'description' => __( '300 = 5 minutes, 86400 = 1 day, 31536000 = 1 year. Maximum two years.', 'wp-hardening' ),
						'min'         => 0,
						'max'         => Settings::HSTS_MAX_AGE_LIMIT,
					),
					'hsts_include_subdomains'       => array(
						'type'        => 'checkbox',
						'label'       => __( 'HSTS includeSubDomains', 'wp-hardening' ),
						'description' => __( 'Also applies HSTS to every subdomain. Make sure all of them support HTTPS.', 'wp-hardening' ),
					),
					'hsts_preload'                  => array(
						'type'        => 'checkbox',
						'label'       => __( 'HSTS preload', 'wp-hardening' ),
						'description' => __( 'Adds "preload" (only when max-age is at least one year and includeSubDomains is on). Submitting to the browser preload list is a separate, hard-to-undo step.', 'wp-hardening' ),
					),
				),
			),
		);
	}

	/**
	 * Section intro text.
	 *
	 * @param array $args Section args (id, title, callback).
	 * @return void
	 */
	public function render_section( $args ) {
		$sections = $this->sections();
		if ( isset( $args['id'], $sections[ $args['id'] ] ) ) {
			printf( '<p>%s</p>', esc_html( $sections[ $args['id'] ]['description'] ) );
		}
	}

	/**
	 * Render a field.
	 *
	 * @param array $field Field definition plus "key".
	 * @return void
	 */
	public function render_field( $field ) {
		$settings = Settings::from_storage( get_option( Settings::OPTION, array() ) );
		$key      = $field['key'];
		$id       = 'wphardening_' . $key;
		$name     = Settings::OPTION . '[' . $key . ']';
		$value    = isset( $settings[ $key ] ) ? $settings[ $key ] : '';

		switch ( $field['type'] ) {
			case 'checkbox':
				printf(
					'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( (bool) $value, true, false ),
					esc_html__( 'Enabled', 'wp-hardening' )
				);
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['options'] as $option_value => $label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( (string) $option_value ),
						selected( (string) $value, (string) $option_value, false ),
						esc_html( $label )
					);
				}
				echo '</select>';
				break;

			case 'number':
				printf(
					'<input type="number" class="regular-text" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d" step="1" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					(int) $field['min'],
					(int) $field['max']
				);
				break;

			case 'text':
			default:
				printf(
					'<input type="text" class="large-text code" id="%1$s" name="%2$s" value="%3$s" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;
		}

		if ( ! empty( $field['description'] ) ) {
			printf(
				'<p class="description"%s>%s</p>',
				empty( $field['warning'] ) ? '' : ' style="color:#b32d2e;"',
				esc_html( $field['description'] )
			);
		}
	}

	/**
	 * Current tab.
	 *
	 * @return string
	 */
	private function current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation only.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
		return in_array( $tab, array( 'settings', 'status' ), true ) ? $tab : 'settings';
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab  = $this->current_tab();
		$base = admin_url( 'options-general.php?page=' . self::SLUG );

		echo '<div class="wrap">';
		printf( '<h1>%s</h1>', esc_html__( 'WP Hardening', 'wp-hardening' ) );

		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Secondary menu', 'wp-hardening' ) . '">';
		foreach ( array(
			'settings' => __( 'Settings', 'wp-hardening' ),
			'status'   => __( 'Status', 'wp-hardening' ),
		) as $slug => $label ) {
			printf(
				'<a href="%1$s" class="nav-tab%2$s"%3$s>%4$s</a>',
				esc_url( add_query_arg( 'tab', $slug, $base ) ),
				$slug === $tab ? ' nav-tab-active' : '',
				$slug === $tab ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';

		if ( 'status' === $tab ) {
			$this->render_status();
		} else {
			if ( Plugin::is_mu_plugin() ) {
				printf(
					'<div class="notice notice-info inline"><p>%s</p></div>',
					esc_html__( 'Running as a must-use plugin.', 'wp-hardening' )
				);
			}
			echo '<form action="options.php" method="post">';
			settings_fields( self::GROUP );
			do_settings_sections( self::SLUG );
			submit_button();
			echo '</form>';
		}

		echo '</div>';
	}

	/**
	 * Status rows: [label, active (bool|null for partial), details].
	 *
	 * @return array<int, array{0: string, 1: bool|null, 2: string}>
	 */
	private function status_rows() {
		$s    = Plugin::settings();
		$rows = array();

		$xmlrpc_note = $s['disable_xmlrpc']
			? __( 'All XML-RPC methods disabled, X-Pingback header and RSD link removed.', 'wp-hardening' )
			: __( 'XML-RPC is available.', 'wp-hardening' );
		if ( $s['disable_xmlrpc'] && class_exists( 'Jetpack' ) ) {
			$xmlrpc_note .= ' ' . __( 'Jetpack is active and needs XML-RPC to connect.', 'wp-hardening' );
		}
		$rows[] = array( __( 'XML-RPC disabled', 'wp-hardening' ), (bool) $s['disable_xmlrpc'], $xmlrpc_note );

		$rows[] = array(
			__( 'WordPress version hidden', 'wp-hardening' ),
			(bool) $s['remove_version'],
			$s['remove_version'] ? __( 'Generator tag, feed generator and core asset versions hidden.', 'wp-hardening' ) : '',
		);

		$rows[] = array(
			__( 'User enumeration blocked', 'wp-hardening' ),
			(bool) $s['block_user_enumeration'],
			$s['block_user_enumeration'] ? __( '?author=N and /author/username/ return 404 for visitors; author links, comment author classes, users sitemap and oEmbed author removed.', 'wp-hardening' ) : '',
		);

		$rows[] = array(
			__( 'REST users endpoint restricted', 'wp-hardening' ),
			(bool) $s['restrict_rest_users'],
			$s['restrict_rest_users'] ? __( '/wp/v2/users is only available to logged-in users who can list users.', 'wp-hardening' ) : '',
		);

		$file_edit_defined = defined( 'DISALLOW_FILE_EDIT' );
		$file_edit_value   = $file_edit_defined && constant( 'DISALLOW_FILE_EDIT' );
		if ( $file_edit_value ) {
			$state = true;
			$note  = Hardening::defined_file_edit()
				? __( 'DISALLOW_FILE_EDIT defined by this plugin.', 'wp-hardening' )
				: __( 'DISALLOW_FILE_EDIT is set to true (wp-config.php or another plugin).', 'wp-hardening' );
		} elseif ( $s['disable_file_editor'] ) {
			$state = null;
			$note  = __( 'DISALLOW_FILE_EDIT is set to false elsewhere (usually wp-config.php). Editor menus are removed and the editor screens are blocked, but the capability itself is not removed. Remove that line from wp-config.php for full protection.', 'wp-hardening' );
		} else {
			$state = false;
			$note  = '';
		}
		$rows[] = array( __( 'File editor disabled', 'wp-hardening' ), $state, $note );

		$rows[] = array(
			__( 'Generic login errors', 'wp-hardening' ),
			(bool) $s['generic_login_errors'],
			'',
		);

		$headers = HeaderBuilder::build( $s, is_ssl() );
		$list    = array();
		foreach ( $headers as $name => $value ) {
			$list[] = $name . ': ' . $value;
		}
		$rows[] = array(
			__( 'Security headers', 'wp-hardening' ),
			$s['security_headers'] && $headers ? true : false,
			$list ? implode( "\n", $list ) : '',
		);

		if ( $s['hsts'] && $s['security_headers'] ) {
			$rows[] = array(
				__( 'HSTS', 'wp-hardening' ),
				is_ssl() ? true : null,
				is_ssl()
					? (string) HeaderBuilder::hsts_value( $s )
					: __( 'Enabled, but this page was not loaded over HTTPS, so the header is not sent here.', 'wp-hardening' ),
			);
		} else {
			$rows[] = array( __( 'HSTS', 'wp-hardening' ), false, __( 'Off (optional).', 'wp-hardening' ) );
		}

		$rows[] = array(
			__( 'Application passwords disabled', 'wp-hardening' ),
			(bool) $s['disable_application_passwords'],
			$s['disable_application_passwords'] ? '' : __( 'Off (optional).', 'wp-hardening' ),
		);

		$rows[] = array(
			__( 'Admin bar hidden for non-editors', 'wp-hardening' ),
			(bool) $s['hide_admin_bar'],
			$s['hide_admin_bar'] ? '' : __( 'Off (optional).', 'wp-hardening' ),
		);

		return $rows;
	}

	/**
	 * Render the status table.
	 *
	 * @return void
	 */
	private function render_status() {
		$rows   = $this->status_rows();
		$active = 0;
		foreach ( $rows as $row ) {
			if ( true === $row[1] ) {
				++$active;
			}
		}

		printf(
			'<p>%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: number of active measures, 2: total number of measures. */
					__( '%1$d of %2$d measures are fully active.', 'wp-hardening' ),
					$active,
					count( $rows )
				)
			)
		);

		echo '<table class="widefat striped"><thead><tr>';
		printf(
			'<th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th>',
			esc_html__( 'Measure', 'wp-hardening' ),
			esc_html__( 'Status', 'wp-hardening' ),
			esc_html__( 'Details', 'wp-hardening' )
		);
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			list( $label, $state, $details ) = $row;
			if ( true === $state ) {
				$badge = '<span class="dashicons dashicons-yes-alt" style="color:#00a32a;" aria-hidden="true"></span> ' . esc_html__( 'Active', 'wp-hardening' );
			} elseif ( null === $state ) {
				$badge = '<span class="dashicons dashicons-warning" style="color:#dba617;" aria-hidden="true"></span> ' . esc_html__( 'Partial', 'wp-hardening' );
			} else {
				$badge = '<span class="dashicons dashicons-minus" style="color:#787c82;" aria-hidden="true"></span> ' . esc_html__( 'Inactive', 'wp-hardening' );
			}
			printf(
				'<tr><td><strong>%1$s</strong></td><td>%2$s</td><td>%3$s</td></tr>',
				esc_html( $label ),
				$badge, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built above from static markup and esc_html__().
				nl2br( esc_html( $details ) )
			);
		}

		echo '</tbody></table>';

		printf(
			'<p class="description">%s</p>',
			esc_html__( 'This screen shows what the plugin applies. Verify the headers your visitors actually receive with your browser\'s developer tools, since a web server, CDN or another plugin can add, change or strip headers.', 'wp-hardening' )
		);
	}
}
