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

function get_bloginfo( $show ) {
	return 'version' === $show ? '6.8.13' : '';
}

function wp_hash( $data ) {
	return md5( $data );
}

function apply_filters( $hook, $value ) {
	return $value;
}

function add_filter( $hook, $callback ) {
	$GLOBALS['wphardening_test_hooks'][ $hook ][] = $callback;
}

function add_action( $hook, $callback ) {
	add_filter( $hook, $callback );
}

function remove_action( $hook, $callback ) {}

function wp_styles() {
	return $GLOBALS['wphardening_test_styles'];
}

function wp_scripts() {
	return $GLOBALS['wphardening_test_scripts'];
}
