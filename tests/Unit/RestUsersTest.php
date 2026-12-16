<?php
/**
 * Tests for the REST users route filter.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening\Tests\Unit;

use AsimSaleem\WpHardening\RestUsers;
use PHPUnit\Framework\TestCase;

final class RestUsersTest extends TestCase {

	/**
	 * Route map shaped like WordPress core's.
	 *
	 * @return array
	 */
	private function endpoints() {
		return array(
			'/'                                                   => array( 'index' ),
			'/wp/v2/posts'                                        => array( 'posts' ),
			'/wp/v2/users'                                        => array( 'list' ),
			'/wp/v2/users/(?P<id>[\d]+)'                          => array( 'single' ),
			'/wp/v2/users/me'                                     => array( 'me' ),
			'/wp/v2/users/(?P<user_id>(?:[\d]+|me))/application-passwords' => array( 'app-passwords' ),
		);
	}

	public function test_removes_list_and_single_routes_when_not_allowed() {
		$filtered = RestUsers::filter( $this->endpoints(), false );
		$this->assertArrayNotHasKey( '/wp/v2/users', $filtered );
		$this->assertArrayNotHasKey( '/wp/v2/users/(?P<id>[\d]+)', $filtered );
	}

	public function test_keeps_me_and_application_password_routes() {
		$filtered = RestUsers::filter( $this->endpoints(), false );
		$this->assertArrayHasKey( '/wp/v2/users/me', $filtered );
		$this->assertArrayHasKey( '/wp/v2/users/(?P<user_id>(?:[\d]+|me))/application-passwords', $filtered );
		$this->assertArrayHasKey( '/wp/v2/posts', $filtered );
		$this->assertCount( 4, $filtered );
	}

	public function test_allowed_users_see_everything() {
		$this->assertSame( $this->endpoints(), RestUsers::filter( $this->endpoints(), true ) );
	}

	public function test_missing_routes_are_fine() {
		$this->assertSame( array(), RestUsers::filter( array(), false ) );
	}
}
