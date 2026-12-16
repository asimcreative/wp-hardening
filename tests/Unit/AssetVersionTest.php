<?php
/**
 * Tests for asset version stripping.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening\Tests\Unit;

use AsimSaleem\WpHardening\AssetVersion;
use PHPUnit\Framework\TestCase;

final class AssetVersionTest extends TestCase {

	const WP = '6.4.2';

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function removals() {
		return array(
			'only arg'           => array( 'https://ex.test/a.css?ver=6.4.2', 'https://ex.test/a.css' ),
			'first of two'       => array( 'https://ex.test/a.js?ver=6.4.2&foo=bar', 'https://ex.test/a.js?foo=bar' ),
			'last of two'        => array( 'https://ex.test/a.js?foo=bar&ver=6.4.2', 'https://ex.test/a.js?foo=bar' ),
			'middle'             => array( '/a.js?a=1&ver=6.4.2&b=2', '/a.js?a=1&b=2' ),
			'with fragment'      => array( '/a.js?ver=6.4.2#x', '/a.js#x' ),
			'plugin version'     => array( '/p.js?ver=1.2.3', '/p.js?ver=1.2.3' ),
			'similar version'    => array( '/p.js?ver=6.4.21', '/p.js?ver=6.4.21' ),
			'prefix match only'  => array( '/p.js?ver=6.4', '/p.js?ver=6.4' ),
			'different key'      => array( '/p.js?version=6.4.2', '/p.js?version=6.4.2' ),
			'key suffix'         => array( '/p.js?myver=6.4.2', '/p.js?myver=6.4.2' ),
			'no query'           => array( '/p.js', '/p.js' ),
			'empty'              => array( '', '' ),
			'question in frag'   => array( '/p.js#a?ver=6.4.2', '/p.js#a?ver=6.4.2' ),
		);
	}

	/**
	 * @dataProvider removals
	 *
	 * @param string $src      Input.
	 * @param string $expected Expected.
	 */
	public function test_remove( $src, $expected ) {
		$this->assertSame( $expected, AssetVersion::filter_src( $src, self::WP, '' ) );
	}

	public function test_replace_keeps_position_and_other_args() {
		$this->assertSame(
			'/a.js?a=1&ver=abc123&b=2',
			AssetVersion::filter_src( '/a.js?a=1&ver=6.4.2&b=2', self::WP, 'abc123' )
		);
	}

	public function test_replacement_is_encoded() {
		$this->assertSame(
			'/a.js?ver=a%26b',
			AssetVersion::filter_src( '/a.js?ver=6.4.2', self::WP, 'a&b' )
		);
	}

	public function test_prerelease_versions() {
		$this->assertSame(
			'/a.js',
			AssetVersion::filter_src( '/a.js?ver=6.5-beta1-57000', '6.5-beta1-57000', '' )
		);
	}

	public function test_empty_wp_version_changes_nothing() {
		$this->assertSame( '/a.js?ver=', AssetVersion::filter_src( '/a.js?ver=', '', '' ) );
	}

	public function test_url_without_changes_is_returned_verbatim() {
		$src = '/a.js?b=%20x&&c';
		$this->assertSame( $src, AssetVersion::filter_src( $src, self::WP, '' ) );
	}
}
