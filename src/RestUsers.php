<?php
/**
 * REST API users endpoint restriction.
 *
 * Framework-free.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening;

defined( 'ABSPATH' ) || exit;

/**
 * Removes the user listing / single user routes for visitors who may not
 * list users.
 */
final class RestUsers {

	/**
	 * Routes that expose user data. "/wp/v2/users/me" and the
	 * application-password routes are deliberately not included: they only
	 * return the logged-in user's own data and the block editor and profile
	 * screen rely on them.
	 *
	 * @return string[]
	 */
	public static function routes() {
		return array(
			'/wp/v2/users',
			'/wp/v2/users/(?P<id>[\d]+)',
		);
	}

	/**
	 * Filter the REST endpoint map.
	 *
	 * @param array $endpoints Route => handlers (from the rest_endpoints filter).
	 * @param bool  $allowed   Whether the current user may see the routes.
	 * @return array
	 */
	public static function filter( array $endpoints, $allowed ) {
		if ( $allowed ) {
			return $endpoints;
		}
		foreach ( self::routes() as $route ) {
			unset( $endpoints[ $route ] );
		}
		return $endpoints;
	}
}
