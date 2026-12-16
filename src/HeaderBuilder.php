<?php
/**
 * Security header builder.
 *
 * Framework-free.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening;

defined( 'ABSPATH' ) || exit;

/**
 * Turns settings into a list of HTTP response headers.
 */
final class HeaderBuilder {

	/**
	 * Build the headers to send.
	 *
	 * @param array $settings Sanitized settings (see Settings::sanitize()).
	 * @param bool  $is_ssl   Whether the current request is served over HTTPS.
	 * @return array<string, string> Header name => value.
	 */
	public static function build( array $settings, $is_ssl ) {
		$settings = Settings::sanitize( array_merge( Settings::defaults(), $settings ) );
		$headers  = array();

		if ( ! $settings['security_headers'] ) {
			return $headers;
		}

		if ( $settings['header_x_content_type_options'] ) {
			$headers['X-Content-Type-Options'] = 'nosniff';
		}

		if ( '' !== $settings['header_x_frame_options'] ) {
			$headers['X-Frame-Options'] = $settings['header_x_frame_options'];
		}

		if ( '' !== $settings['header_referrer_policy'] ) {
			$headers['Referrer-Policy'] = $settings['header_referrer_policy'];
		}

		if ( '' !== $settings['header_permissions_policy'] ) {
			$headers['Permissions-Policy'] = $settings['header_permissions_policy'];
		}

		$hsts = self::hsts_value( $settings );
		if ( $is_ssl && null !== $hsts ) {
			$headers['Strict-Transport-Security'] = $hsts;
		}

		return $headers;
	}

	/**
	 * HSTS header value, or null when HSTS is disabled.
	 *
	 * "preload" is only added when the requirements of browser preload lists
	 * are met: max-age of at least one year and includeSubDomains.
	 *
	 * @param array $settings Sanitized settings.
	 * @return string|null
	 */
	public static function hsts_value( array $settings ) {
		if ( empty( $settings['hsts'] ) ) {
			return null;
		}

		$max_age = Settings::sanitize_max_age( isset( $settings['hsts_max_age'] ) ? $settings['hsts_max_age'] : null );
		$value   = 'max-age=' . $max_age;

		$subdomains = ! empty( $settings['hsts_include_subdomains'] );
		if ( $subdomains ) {
			$value .= '; includeSubDomains';
		}

		if ( ! empty( $settings['hsts_preload'] ) && $subdomains && $max_age >= Settings::HSTS_PRELOAD_MIN_AGE ) {
			$value .= '; preload';
		}

		return $value;
	}

	/**
	 * Remove headers that were already set (case-insensitive), e.g. by
	 * another plugin via header(). Server-level headers (nginx, Apache,
	 * Cloudflare) are invisible to PHP and cannot be detected here.
	 *
	 * @param array<string, string> $headers      Headers to send.
	 * @param string[]              $already_sent Lines from headers_list(), e.g. "X-Frame-Options: DENY".
	 * @return array<string, string>
	 */
	public static function without_existing( array $headers, array $already_sent ) {
		$existing = array();
		foreach ( $already_sent as $line ) {
			$name = strtolower( trim( (string) strtok( (string) $line, ':' ) ) );
			if ( '' !== $name ) {
				$existing[ $name ] = true;
			}
		}

		$result = array();
		foreach ( $headers as $name => $value ) {
			if ( ! isset( $existing[ strtolower( $name ) ] ) ) {
				$result[ $name ] = $value;
			}
		}
		return $result;
	}
}
