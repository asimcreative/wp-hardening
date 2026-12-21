<?php
/**
 * Stubs for the WordPress functions called by the Hardening class. They live in
 * the plugin's namespace, so PHP finds them before any global function.
 *
 * @package AsimSaleem\WpHardening
 */

namespace AsimSaleem\WpHardening;

function is_user_logged_in() {
	return $GLOBALS['wphardening_test_logged_in'];
}

function is_author() {
	return $GLOBALS['wp_query']->is_author;
}

function status_header( $code ) {
	$GLOBALS['wphardening_test_status'] = $code;
}

function nocache_headers() {}
