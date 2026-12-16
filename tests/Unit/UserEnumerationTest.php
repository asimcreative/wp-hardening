<?php
/**
 * Tests for the user enumeration rules.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening\Tests\Unit;

use AsimSaleem\WpHardening\UserEnumeration;
use PHPUnit\Framework\TestCase;

final class UserEnumerationTest extends TestCase {

	public function test_author_id_query_is_blocked_for_visitors() {
		$this->assertTrue( UserEnumeration::should_block( false, false, array( 'author' => '1' ) ) );
		$this->assertTrue( UserEnumeration::should_block( false, false, array( 'author' => array( '1' ) ) ) );
		$this->assertTrue( UserEnumeration::should_block( false, false, array( 'author_name' => 'admin' ) ) );
	}

	public function test_pretty_author_archive_is_blocked_for_visitors() {
		// /author/admin/ has no query string; WordPress resolves it to an author archive.
		$this->assertTrue( UserEnumeration::should_block( false, true, array() ) );
	}

	public function test_logged_in_users_are_not_blocked() {
		$this->assertFalse( UserEnumeration::should_block( true, true, array( 'author' => '1' ) ) );
	}

	public function test_other_requests_are_not_blocked() {
		$this->assertFalse( UserEnumeration::should_block( false, false, array() ) );
		$this->assertFalse( UserEnumeration::should_block( false, false, array( 's' => 'author', 'authority' => '1' ) ) );
	}

	public function test_author_link_points_home_for_visitors() {
		$link = 'https://example.com/author/admin/';
		$home = 'https://example.com/';

		$this->assertSame( $home, UserEnumeration::author_link( $link, false, $home ) );
		$this->assertSame( $link, UserEnumeration::author_link( $link, true, $home ) );
	}

	public function test_comment_author_class_is_removed_for_visitors() {
		$classes = array( 'comment', 'byuser', 'comment-author-admin', 'bypostauthor', 'even' );

		$this->assertSame( array( 'comment', 'byuser', 'bypostauthor', 'even' ), UserEnumeration::comment_classes( $classes, false ) );
		$this->assertSame( $classes, UserEnumeration::comment_classes( $classes, true ) );
		$this->assertSame( 'x', UserEnumeration::comment_classes( 'x', false ) );
	}
}
