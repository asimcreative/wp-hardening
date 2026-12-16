<?php
/**
 * Checks that uninstall.php removes the settings option.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening\Tests\Unit;

use AsimSaleem\WpHardening\Settings;
use PHPUnit\Framework\TestCase;

final class UninstallTest extends TestCase {

	public function test_uninstall_deletes_the_settings_option() {
		require_once dirname( __DIR__ ) . '/stubs/uninstall-stubs.php';

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'wp-hardening/wp-hardening.php' );
		}

		$GLOBALS['wphardening_test_deleted_options'] = array();
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertSame( array( Settings::OPTION ), $GLOBALS['wphardening_test_deleted_options'] );
	}
}
