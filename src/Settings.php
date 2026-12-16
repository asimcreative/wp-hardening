<?php
/**
 * Settings schema, defaults and sanitizer.
 *
 * Framework-free: no WordPress functions are used here, so the sanitizer is
 * covered by plain PHPUnit tests.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening;

defined( 'ABSPATH' ) || exit;

/**
 * All settings live in one array option.
 */
final class Settings {

	const OPTION = 'wphardening_settings';

	const HSTS_MAX_AGE_LIMIT = 63072000; // Two years.

	const HSTS_PRELOAD_MIN_AGE = 31536000; // One year, required for preload lists.

	/**
	 * Default values. Measures that can break common setups (HSTS,
	 * application passwords, admin bar) are off by default.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'disable_xmlrpc'                => true,
			'remove_version'                => true,
			'block_user_enumeration'        => true,
			'restrict_rest_users'           => true,
			'disable_file_editor'           => true,
			'generic_login_errors'          => true,
			'security_headers'              => true,
			'header_x_content_type_options' => true,
			'header_x_frame_options'        => 'SAMEORIGIN',
			'header_referrer_policy'        => 'strict-origin-when-cross-origin',
			'header_permissions_policy'     => 'camera=(), microphone=(), geolocation=()',
			'hsts'                          => false,
			'hsts_max_age'                  => 31536000,
			'hsts_include_subdomains'       => false,
			'hsts_preload'                  => false,
			'disable_application_passwords' => false,
			'hide_admin_bar'                => false,
		);
	}

	/**
	 * Keys holding on/off values.
	 *
	 * @return string[]
	 */
	public static function boolean_keys() {
		$keys = array();
		foreach ( self::defaults() as $key => $value ) {
			if ( is_bool( $value ) ) {
				$keys[] = $key;
			}
		}
		return $keys;
	}

	/**
	 * Allowed values for select settings. An empty string means "do not send".
	 *
	 * @return array<string, string[]>
	 */
	public static function choices() {
		return array(
			'header_x_frame_options' => array( 'SAMEORIGIN', 'DENY', '' ),
			'header_referrer_policy' => array(
				'no-referrer',
				'no-referrer-when-downgrade',
				'origin',
				'origin-when-cross-origin',
				'same-origin',
				'strict-origin',
				'strict-origin-when-cross-origin',
				'',
			),
		);
	}

	/**
	 * Sanitize a full settings array (from the settings form or storage).
	 *
	 * Idempotent: sanitize( sanitize( $x ) ) === sanitize( $x ). This matters
	 * because WordPress may run the sanitize callback twice when the option is
	 * first created.
	 *
	 * Checkbox semantics: a boolean key that is missing from $input is false,
	 * because browsers do not submit unchecked checkboxes.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$clean = array();

		foreach ( self::boolean_keys() as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) && self::to_bool( $input[ $key ] );
		}

		foreach ( self::choices() as $key => $allowed ) {
			$value         = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : null;
			$clean[ $key ] = ( null !== $value && in_array( $value, $allowed, true ) ) ? $value : $defaults[ $key ];
		}

		$clean['hsts_max_age'] = self::sanitize_max_age(
			array_key_exists( 'hsts_max_age', $input ) ? $input['hsts_max_age'] : $defaults['hsts_max_age']
		);

		$clean['header_permissions_policy'] = array_key_exists( 'header_permissions_policy', $input )
			? self::sanitize_permissions_policy( $input['header_permissions_policy'] )
			: $defaults['header_permissions_policy'];

		// Keep the documented key order.
		return array_merge( $defaults, $clean );
	}

	/**
	 * Stored value merged over the defaults, then sanitized. Missing keys
	 * (e.g. added in a newer version) get their default.
	 *
	 * @param mixed $stored Stored option value.
	 * @return array<string, mixed>
	 */
	public static function from_storage( $stored ) {
		if ( ! is_array( $stored ) ) {
			return self::defaults();
		}
		return self::sanitize( array_merge( self::defaults(), $stored ) );
	}

	/**
	 * Interpret a submitted checkbox / stored boolean.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function to_bool( $value ) {
		if ( is_string( $value ) ) {
			$value = strtolower( trim( $value ) );
		}
		return in_array( $value, array( true, 1, '1', 'yes', 'on', 'true' ), true );
	}

	/**
	 * HSTS max-age: whole seconds between 0 and two years.
	 *
	 * @param mixed $value Value.
	 * @return int
	 */
	public static function sanitize_max_age( $value ) {
		if ( is_string( $value ) ) {
			$value = trim( $value );
		}
		if ( ! is_numeric( $value ) ) {
			return self::defaults()['hsts_max_age'];
		}
		$value = (int) floor( (float) $value );
		return max( 0, min( self::HSTS_MAX_AGE_LIMIT, $value ) );
	}

	/**
	 * Sanitize a Permissions-Policy header value.
	 *
	 * Keeps only well-formed directives such as "camera=()", "fullscreen=(self)",
	 * "geolocation=(self \"https://maps.example.com\")" or "autoplay=*".
	 * Invalid directives are dropped; duplicates keep the first occurrence.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_permissions_policy( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}

		// Never allow header injection.
		$value = str_replace( array( "\r", "\n", "\0" ), ' ', $value );

		$origin    = '"https?:\/\/[A-Za-z0-9.\-]+(?::\d{1,5})?"';
		$item      = '(?:self|\*|' . $origin . ')';
		$allowlist = '(?:\*|self|\(\s*(?:' . $item . '(?:\s+' . $item . ')*)?\s*\))';
		$pattern   = '/^([a-z][a-z0-9\-]*)\s*=\s*(' . $allowlist . ')$/';

		$directives = array();
		foreach ( explode( ',', $value ) as $part ) {
			$part = trim( $part );
			if ( '' === $part || ! preg_match( $pattern, $part, $m ) ) {
				continue;
			}
			$feature = $m[1];
			if ( isset( $directives[ $feature ] ) ) {
				continue;
			}
			// Normalise whitespace inside the allowlist: "( self )" -> "(self)".
			$list = trim( (string) preg_replace( '/\s+/', ' ', $m[2] ) );
			$list = (string) preg_replace( '/\(\s*/', '(', $list );
			$list = (string) preg_replace( '/\s*\)/', ')', $list );

			$directives[ $feature ] = $feature . '=' . $list;
		}

		return implode( ', ', $directives );
	}
}
