<?php
/**
 * Hide the WordPress version in asset URLs.
 *
 * Framework-free.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening;

defined( 'ABSPATH' ) || exit;

/**
 * Rewrites "ver" query arguments that equal the WordPress version.
 */
final class AssetVersion {

	/**
	 * Replace (or remove) a "ver" argument equal to the WordPress version.
	 *
	 * Only that exact value is touched: plugin and theme versions, other
	 * query arguments, their order and the fragment are preserved.
	 *
	 * @param string $src         Asset URL.
	 * @param string $wp_version  WordPress version, e.g. "6.4.2".
	 * @param string $replacement Replacement value; empty string removes the argument.
	 * @return string
	 */
	public static function filter_src( $src, $wp_version, $replacement = '' ) {
		$src        = (string) $src;
		$wp_version = (string) $wp_version;
		if ( '' === $wp_version || false === strpos( $src, '?' ) ) {
			return $src;
		}

		$fragment = '';
		$hash_pos = strpos( $src, '#' );
		if ( false !== $hash_pos ) {
			$fragment = substr( $src, $hash_pos );
			$src      = substr( $src, 0, $hash_pos );
		}

		$query_pos = strpos( $src, '?' );
		if ( false === $query_pos ) {
			return $src . $fragment;
		}

		$base    = substr( $src, 0, $query_pos );
		$query   = substr( $src, $query_pos + 1 );
		$changed = false;
		$pairs   = array();

		foreach ( explode( '&', $query ) as $pair ) {
			if ( '' === $pair ) {
				continue;
			}
			$parts = explode( '=', $pair, 2 );
			$key   = rawurldecode( $parts[0] );
			$value = isset( $parts[1] ) ? rawurldecode( str_replace( '+', ' ', $parts[1] ) ) : null;

			if ( 'ver' === $key && $value === $wp_version ) {
				$changed = true;
				if ( '' !== $replacement ) {
					$pairs[] = 'ver=' . rawurlencode( (string) $replacement );
				}
				continue;
			}
			$pairs[] = $pair;
		}

		if ( ! $changed ) {
			return $src . $fragment;
		}

		return $base . ( $pairs ? '?' . implode( '&', $pairs ) : '' ) . $fragment;
	}
}
