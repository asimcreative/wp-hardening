<?php
/**
 * Tests for the security header builder.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening\Tests\Unit;

use AsimSaleem\WpHardening\HeaderBuilder;
use AsimSaleem\WpHardening\Settings;
use PHPUnit\Framework\TestCase;

final class HeaderBuilderTest extends TestCase {

	public function test_default_headers() {
		$this->assertSame(
			array(
				'X-Content-Type-Options' => 'nosniff',
				'X-Frame-Options'        => 'SAMEORIGIN',
				'Referrer-Policy'        => 'strict-origin-when-cross-origin',
				'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=()',
			),
			HeaderBuilder::build( Settings::defaults(), true )
		);
	}

	public function test_master_switch_disables_everything_including_hsts() {
		$settings = array_merge(
			Settings::defaults(),
			array(
				'security_headers' => false,
				'hsts'             => true,
			)
		);
		$this->assertSame( array(), HeaderBuilder::build( $settings, true ) );
	}

	public function test_individual_headers_can_be_turned_off() {
		$settings = array_merge(
			Settings::defaults(),
			array(
				'header_x_content_type_options' => false,
				'header_x_frame_options'        => '',
				'header_referrer_policy'        => '',
				'header_permissions_policy'     => '',
			)
		);
		$this->assertSame( array(), HeaderBuilder::build( $settings, true ) );
	}

	public function test_hsts_only_over_https() {
		$settings = array_merge( Settings::defaults(), array( 'hsts' => true ) );
		$this->assertArrayHasKey( 'Strict-Transport-Security', HeaderBuilder::build( $settings, true ) );
		$this->assertArrayNotHasKey( 'Strict-Transport-Security', HeaderBuilder::build( $settings, false ) );
	}

	public function test_hsts_off_by_default() {
		$this->assertArrayNotHasKey( 'Strict-Transport-Security', HeaderBuilder::build( Settings::defaults(), true ) );
		$this->assertNull( HeaderBuilder::hsts_value( Settings::defaults() ) );
	}

	public function test_hsts_value_variants() {
		$base = array_merge(
			Settings::defaults(),
			array(
				'hsts'         => true,
				'hsts_max_age' => 300,
			)
		);
		$this->assertSame( 'max-age=300', HeaderBuilder::hsts_value( $base ) );

		$this->assertSame(
			'max-age=300; includeSubDomains',
			HeaderBuilder::hsts_value( array_merge( $base, array( 'hsts_include_subdomains' => true ) ) )
		);
	}

	public function test_preload_requires_one_year_and_subdomains() {
		$base = array_merge(
			Settings::defaults(),
			array(
				'hsts'                    => true,
				'hsts_preload'            => true,
				'hsts_include_subdomains' => true,
			)
		);

		$this->assertSame(
			'max-age=31536000; includeSubDomains; preload',
			HeaderBuilder::hsts_value( array_merge( $base, array( 'hsts_max_age' => 31536000 ) ) )
		);
		// Too short for preload.
		$this->assertSame(
			'max-age=86400; includeSubDomains',
			HeaderBuilder::hsts_value( array_merge( $base, array( 'hsts_max_age' => 86400 ) ) )
		);
		// No includeSubDomains, no preload.
		$this->assertSame(
			'max-age=63072000',
			HeaderBuilder::hsts_value(
				array_merge(
					$base,
					array(
						'hsts_max_age'            => 63072000,
						'hsts_include_subdomains' => false,
					)
				)
			)
		);
	}

	public function test_hsts_max_age_is_clamped() {
		$settings = array_merge(
			Settings::defaults(),
			array(
				'hsts'         => true,
				'hsts_max_age' => '9999999999',
			)
		);
		$this->assertSame( 'max-age=63072000', HeaderBuilder::hsts_value( $settings ) );
	}

	public function test_build_sanitizes_unsafe_values() {
		$settings = array_merge(
			Settings::defaults(),
			array(
				'header_x_frame_options'    => "DENY\r\nSet-Cookie: a=b",
				'header_permissions_policy' => "camera=()\r\nX-Evil: 1",
			)
		);
		$headers = HeaderBuilder::build( $settings, false );
		$this->assertSame( 'SAMEORIGIN', $headers['X-Frame-Options'] );
		$this->assertArrayNotHasKey( 'Permissions-Policy', $headers );
		foreach ( $headers as $name => $value ) {
			$this->assertDoesNotMatchRegularExpression( '/[\r\n]/', $name . $value );
		}
	}

	public function test_without_existing_skips_headers_already_set() {
		$headers = array(
			'X-Frame-Options'        => 'SAMEORIGIN',
			'X-Content-Type-Options' => 'nosniff',
			'Referrer-Policy'        => 'no-referrer',
		);
		$sent    = array(
			'x-frame-options: DENY',
			'Content-Type: text/html; charset=UTF-8',
			'REFERRER-POLICY:same-origin',
		);
		$this->assertSame(
			array( 'X-Content-Type-Options' => 'nosniff' ),
			HeaderBuilder::without_existing( $headers, $sent )
		);
		$this->assertSame( $headers, HeaderBuilder::without_existing( $headers, array() ) );
	}
}
