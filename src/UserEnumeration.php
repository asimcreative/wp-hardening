<?php
/**
 * User enumeration rules.
 *
 * Framework-free.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening;

defined( 'ABSPATH' ) || exit;

/**
 * Decides which requests and markup would reveal usernames to visitors.
 *
 * Usernames leak in three places this class covers:
 *
 * - "?author=N" (and "?author_name=x"): WordPress redirects a valid user ID
 *   to "/author/<username>/", so counting up from 1 lists every account.
 * - "/author/<username>/" archives: a 200 response confirms the account.
 * - Author links and "comment-author-<username>" classes in page markup.
 */
final class UserEnumeration {

	/**
	 * Query arguments that select an author archive.
	 */
	const QUERY_ARGS = array( 'author', 'author_name' );

	/**
	 * Whether a front-end request must get a 404.
	 *
	 * @param bool  $logged_in      Whether the visitor is logged in.
	 * @param bool  $author_archive Whether WordPress resolved the request to an author archive (is_author()).
	 * @param array $query          Query arguments of the request ($_GET).
	 * @return bool
	 */
	public static function should_block( $logged_in, $author_archive, array $query ) {
		if ( $logged_in ) {
			return false;
		}
		if ( $author_archive ) {
			return true;
		}
		foreach ( self::QUERY_ARGS as $arg ) {
			if ( array_key_exists( $arg, $query ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Author archive link shown to a visitor. Logged-out visitors get the
	 * home page, so the username in "/author/<username>/" is not printed in
	 * bylines and the link does not lead to a 404.
	 *
	 * @param string $link      Author archive URL.
	 * @param bool   $logged_in Whether the visitor is logged in.
	 * @param string $home      Home page URL.
	 * @return string
	 */
	public static function author_link( $link, $logged_in, $home ) {
		return $logged_in ? $link : $home;
	}

	/**
	 * Remove "comment-author-<username>" from comment classes for visitors.
	 * "bypostauthor" and every other class are kept.
	 *
	 * @param mixed $classes   Comment classes.
	 * @param bool  $logged_in Whether the visitor is logged in.
	 * @return mixed
	 */
	public static function comment_classes( $classes, $logged_in ) {
		if ( $logged_in || ! is_array( $classes ) ) {
			return $classes;
		}
		return array_values(
			array_filter(
				$classes,
				static function ( $class_name ) {
					return ! is_string( $class_name ) || 0 !== strpos( $class_name, 'comment-author-' );
				}
			)
		);
	}
}
