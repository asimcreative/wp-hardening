<?php
/**
 * PHPUnit bootstrap.
 *
 * Only the framework-free classes are tested, so no WordPress test suite is
 * needed. ABSPATH is defined so the "defined( 'ABSPATH' ) || exit;" guard in
 * each class file passes.
 *
 * @package AsimSaleem\WpHardening
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
