<?php
/**
 * Runs when the plugin is deleted under Plugins. Removes its settings and small per-member notes (pins, recent spaces).
 *
 * Kept on purpose: which posts are for members (_bopal_access) and who has the paid level (bopal_plan), so that installing
 * the plugin again doesn't open every members-only post to the public. Also which forum holds the course spaces
 * (bopal_board_courses_forum), so that a reinstall doesn't make a second one. Spaces, posts, profiles and messages belong to
 * bbPress and BuddyPress and stay with them.
 *
 * @package buddy-ol-pal
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Cleans one site.
 */
function bopal_uninstall_site() {
	foreach ( array( 'bopal_settings', 'bopal_ready', 'bopal_configured', 'bopal_open_setup', 'bopal_setup_spaces', 'bopal_addresses', 'bopal_profile_fields', 'bopal_username_cleanup', 'bopal_courses_synced' ) as $option ) {
		delete_option( $option );
	}
	delete_option( 'rewrite_rules' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $bopal_site ) {
		switch_to_blog( $bopal_site );
		bopal_uninstall_site();
		restore_current_blog();
	}
} else {
	bopal_uninstall_site();
}

foreach ( array( '_bopal_pinned_spaces', '_bopal_recent_spaces', '_bopal_seen_spaces', '_bopal_seen_since' ) as $bopal_key ) {
	delete_metadata( 'user', 0, $bopal_key, '', true );
}
