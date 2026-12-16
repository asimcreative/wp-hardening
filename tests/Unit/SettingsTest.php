<?php
/**
 * Tests for the settings sanitizer.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening\Tests\Unit;

use AsimSaleem\WpHardening\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {

	public function test_defaults_are_safe() {
		$d = Settings::defaults();
		$this->assertTrue( $d['disable_xmlrpc'] );
		$this->assertTrue( $d['remove_version'] );
		$this->assertTrue( $d['block_user_enumeration'] );
		$this->assertTrue( $d['restrict_rest_users'] );
		$this->assertTrue( $d['disable_file_editor'] );
		$this->assertTrue( $d['generic_login_errors'] );
		$this->assertTrue( $d['security_headers'] );
		// Opt-in only: these can lock people out or break integrations.
		$this->assertFalse( $d['hsts'] );
		$this->assertFalse( $d['hsts_preload'] );
		$this->assertFalse( $d['disable_application_passwords'] );
		$this->assertFalse( $d['hide_admin_bar'] );
	}

	public function test_defaults_survive_sanitizing() {
		$this->assertSame( Settings::defaults(), Settings::sanitize( Settings::defaults() ) );
	}

	public function test_non_array_input_returns_defaults() {
		$this->assertSame( Settings::defaults(), Settings::sanitize( 'nope' ) );
		$this->assertSame( Settings::defaults(), Settings::sanitize( null ) );
	}

	public function test_missing_checkboxes_are_false() {
		$clean = Settings::sanitize( array() );
		foreach ( Settings::boolean_keys() as $key ) {
			$this->assertFalse( $clean[ $key ], $key );
		}
	}

	public function test_checkbox_values() {
		foreach ( array( '1', 1, true, 'yes', 'on', 'true', ' ON ' ) as $truthy ) {
			$this->assertTrue( Settings::sanitize( array( 'hsts' => $truthy ) )['hsts'], var_export( $truthy, true ) );
		}
		foreach ( array( '0', 0, false, '', 'no', 'off', 'false', array( 1 ), null ) as $falsy ) {
			$this->assertFalse( Settings::sanitize( array( 'hsts' => $falsy ) )['hsts'], var_export( $falsy, true ) );
		}
	}

	public function test_output_has_exactly_the_default_keys_in_order() {
		$clean = Settings::sanitize(
			array(
				'evil'           => '<script>',
				'disable_xmlrpc' => '1',
			)
		);
		$this->assertSame( array_keys( Settings::defaults() ), array_keys( $clean ) );
		$this->assertArrayNotHasKey( 'evil', $clean );
	}

	public function test_select_values_are_whitelisted() {
		$clean = Settings::sanitize(
			array(
				'header_x_frame_options' => 'ALLOW-FROM https://evil.example',
				'header_referrer_policy' => 'unsafe-url',
			)
		);
		$this->assertSame( 'SAMEORIGIN', $clean['header_x_frame_options'] );
		$this->assertSame( 'strict-origin-when-cross-origin', $clean['header_referrer_policy'] );

		$clean = Settings::sanitize(
			array(
				'header_x_frame_options' => 'DENY',
				'header_referrer_policy' => ' no-referrer ',
			)
		);
		$this->assertSame( 'DENY', $clean['header_x_frame_options'] );
		$this->assertSame( 'no-referrer', $clean['header_referrer_policy'] );
	}

	public function test_select_can_be_turned_off_with_empty_string() {
		$clean = Settings::sanitize(
			array(
				'header_x_frame_options' => '',
				'header_referrer_policy' => '',
			)
		);
		$this->assertSame( '', $clean['header_x_frame_options'] );
		$this->assertSame( '', $clean['header_referrer_policy'] );
	}

	public function test_select_rejects_non_strings() {
		$clean = Settings::sanitize( array( 'header_x_frame_options' => array( 'DENY' ) ) );
		$this->assertSame( 'SAMEORIGIN', $clean['header_x_frame_options'] );
	}

	/**
	 * @return array<string, array{0: mixed, 1: int}>
	 */
	public function maxAges() {
		return array(
			'numeric string' => array( '86400', 86400 ),
			'padded'         => array( ' 300 ', 300 ),
			'float'          => array( '300.9', 300 ),
			'negative'       => array( '-5', 0 ),
			'too large'      => array( '999999999', Settings::HSTS_MAX_AGE_LIMIT ),
			'text'           => array( 'one year', 31536000 ),
			'empty'          => array( '', 31536000 ),
			'array'          => array( array( 5 ), 31536000 ),
			'int'            => array( 600, 600 ),
		);
	}

	/**
	 * @dataProvider maxAges
	 *
	 * @param mixed $input    Input.
	 * @param int   $expected Expected.
	 */
	public function test_hsts_max_age( $input, $expected ) {
		$this->assertSame( $expected, Settings::sanitize( array( 'hsts_max_age' => $input ) )['hsts_max_age'] );
	}

	/**
	 * @return array<string, array{0: mixed, 1: string}>
	 */
	public function policies() {
		return array(
			'basic'               => array( 'camera=(), microphone=(), geolocation=()', 'camera=(), microphone=(), geolocation=()' ),
			'self and origins'    => array( 'geolocation=(self "https://maps.example.com"), fullscreen=*', 'geolocation=(self "https://maps.example.com"), fullscreen=*' ),
			'origin with port'    => array( 'camera=("https://cam.example.com:8443")', 'camera=("https://cam.example.com:8443")' ),
			'bare self'           => array( 'fullscreen=self', 'fullscreen=self' ),
			'whitespace'          => array( "  camera = ( ) ,microphone=(  self  )\t", 'camera=(), microphone=(self)' ),
			'invalid dropped'     => array( 'camera=(), <script>=1, payment=(evil), usb=()', 'camera=(), usb=()' ),
			'unquoted origin'     => array( 'camera=(https://example.com)', '' ),
			'javascript origin'   => array( 'camera=("javascript:alert(1)")', '' ),
			'duplicates'          => array( 'camera=(), camera=*', 'camera=()' ),
			'uppercase feature'   => array( 'Camera=()', '' ),
			'header injection'    => array( "camera=()\r\nSet-Cookie: x=1", '' ),
			'injection next item' => array( "camera=(),\r\nusb=()", 'camera=(), usb=()' ),
			'empty'               => array( '', '' ),
			'not a string'        => array( array( 'camera=()' ), '' ),
			'only commas'         => array( ' , ,, ', '' ),
		);
	}

	/**
	 * @dataProvider policies
	 *
	 * @param mixed  $input    Input.
	 * @param string $expected Expected.
	 */
	public function test_permissions_policy( $input, $expected ) {
		$this->assertSame( $expected, Settings::sanitize_permissions_policy( $input ) );
	}

	public function test_missing_policy_key_keeps_default_but_empty_disables() {
		$this->assertSame( Settings::defaults()['header_permissions_policy'], Settings::sanitize( array() )['header_permissions_policy'] );
		$this->assertSame( '', Settings::sanitize( array( 'header_permissions_policy' => '' ) )['header_permissions_policy'] );
	}

	public function test_sanitize_is_idempotent() {
		$inputs = array(
			array(),
			Settings::defaults(),
			array(
				'disable_xmlrpc'            => '1',
				'hsts'                      => 'on',
				'hsts_max_age'              => '-20',
				'header_x_frame_options'    => 'bogus',
				'header_permissions_policy' => ' camera = (self) , junk ',
			),
		);
		foreach ( $inputs as $input ) {
			$once = Settings::sanitize( $input );
			$this->assertSame( $once, Settings::sanitize( $once ) );
		}
	}

	public function test_from_storage_fills_missing_keys_with_defaults() {
		$stored = array(
			'disable_xmlrpc' => false,
			'hsts'           => true,
		);
		$clean  = Settings::from_storage( $stored );
		$this->assertFalse( $clean['disable_xmlrpc'] );
		$this->assertTrue( $clean['hsts'] );
		// Not stored yet (e.g. a setting added in a later version): default applies.
		$this->assertTrue( $clean['remove_version'] );
		$this->assertSame( Settings::defaults(), Settings::from_storage( false ) );
	}
}
