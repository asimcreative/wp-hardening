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
		$GLOBALS['wphardening_test_hooks']     = array();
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

	/**
	 * Register only "Hide WordPress version".
	 */
	private function register_version_hiding() {
		$off = array_fill_keys( array_keys( Settings::defaults() ), false );
		( new Hardening( array_merge( $off, array( 'remove_version' => true ) ) ) )->register();
		return $GLOBALS['wphardening_test_hooks'];
	}

	/**
	 * wp-login.php prints load-styles.php and load-scripts.php URLs with the
	 * default version, and WordPress has no filter for them.
	 */
	public function test_login_page_bundles_do_not_use_the_wordpress_version() {
		$GLOBALS['wphardening_test_styles']  = (object) array( 'default_version' => '6.8.13' );
		$GLOBALS['wphardening_test_scripts'] = (object) array( 'default_version' => 'custom' );

		$hooks = $this->register_version_hiding();
		$this->assertArrayHasKey( 'login_init', $hooks );
		call_user_func( $hooks['login_init'][0] );

		$this->assertMatchesRegularExpression( '/^[0-9a-f]{10}$/', $GLOBALS['wphardening_test_styles']->default_version );
		$this->assertSame( 'custom', $GLOBALS['wphardening_test_scripts']->default_version );
	}

	/**
	 * @dataProvider asset_hooks
	 */
	public function test_version_is_hidden_in_every_kind_of_asset_url( $hook ) {
		$hooks = $this->register_version_hiding();
		$this->assertArrayHasKey( $hook, $hooks );

		$src = call_user_func( $hooks[ $hook ][0], 'https://example.com/a.js?ver=6.8.13' );

		$this->assertMatchesRegularExpression( '#^https://example\.com/a\.js\?ver=[0-9a-f]{10}$#', $src );
	}

	public function asset_hooks() {
		return array(
			'styles'         => array( 'style_loader_src' ),
			'scripts'        => array( 'script_loader_src' ),
			'script modules' => array( 'script_module_loader_src' ),
		);
	}
}
