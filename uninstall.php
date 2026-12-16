<?php
/**
 * Uninstall: remove the plugin's settings.
 *
 * Note: if wp-config.php defines DISALLOW_FILE_EDIT, that line is yours and
 * is left untouched.
 *
 * @package AsimSaleem\WpHardening
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	$wphardening_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wphardening_site_ids as $wphardening_site_id ) {
		switch_to_blog( (int) $wphardening_site_id );
		delete_option( 'wphardening_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'wphardening_settings' );
}
