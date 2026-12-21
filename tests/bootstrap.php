<?php
/**
 * PHPUnit bootstrap.
 *
 * The framework-free classes are tested directly and the hooks with the stubs
 * in tests/stubs, so no WordPress test suite is needed. ABSPATH is defined so the "defined( 'ABSPATH' ) || exit;" guard in
 * each class file passes.
 *
 * @package AsimSaleem\WpHardening
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
