<?php
/**
 * Tests for the WordPress hooks, using small stubs instead of WordPress.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening\Tests\Unit;

use AsimSaleem\WpHardening\Hardening;
use AsimSaleem\WpHardening\Settings;
use PHPUnit\Framework\TestCase;

final class HardeningTest extends TestCase {

	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/stubs/wp-functions.php';
		require_once dirname( __DIR__ ) . '/stubs/class-wp-query.php';
	}

	protected function setUp(): void {
		$GLOBALS['wphardening_test_logged_in'] = false;
		$GLOBALS['wphardening_test_status']    = 200;
	}

	/**
	 * Run the author check for /author/<username>/feed/ with one post found.
	 */
	private function request_author_feed() {
		$query              = new \WP_Query();
		$query->is_author   = true;
		$query->is_feed     = true;
		$query->posts       = array( (object) array( 'ID' => 1 ) );
		$query->post        = $query->posts[0];
		$query->post_count  = 1;
		$query->found_posts = 1;

		$GLOBALS['wp_query'] = $query;
		( new Hardening( Settings::defaults() ) )->block_author_query();
		return $query;
	}

	public function test_author_feed_is_empty_for_visitors() {
		$query = $this->request_author_feed();

		$this->assertSame( 404, $GLOBALS['wphardening_test_status'] );
		$this->assertTrue( $query->is_404 );
		// WordPress prints the feed from these, even after set_404().
		$this->assertSame( array(), $query->posts );
		$this->assertNull( $query->post );
		$this->assertSame( 0, $query->post_count );
		$this->assertSame( 0, $query->found_posts );
	}

	public function test_author_feed_is_unchanged_for_logged_in_users() {
		$GLOBALS['wphardening_test_logged_in'] = true;

		$query = $this->request_author_feed();

		$this->assertSame( 200, $GLOBALS['wphardening_test_status'] );
		$this->assertFalse( $query->is_404 );
		$this->assertCount( 1, $query->posts );
	}
}
