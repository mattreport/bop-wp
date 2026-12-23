<?php
/**
 * Runs when the plugin is deleted under Plugins. Removes its settings and small per-member notes (pins, recent spaces).
 *
 * Kept, unless the owner ticked "Delete those too" under Community: which posts are for members (_bopal_access) and who has
 * the paid level (bopal_plan), so that installing the plugin again doesn't open every members-only post to the public. Also
 * likes, course links, and which forum holds the course spaces, so that a reinstall doesn't make a second one. Spaces, posts,
 * profiles and messages belong to bbPress and BuddyPress and always stay with them.
 *
 * @package buddy-ol-pal
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Cleans one site.
 *
 * @return bool Whether what's about members can go too: the owner asked for it, or the site never used the plugin.
 */
function bopal_uninstall_site() {
	global $wpdb;
	$settings = get_option( 'bopal_settings' );
	$erase    = ! empty( $settings['erase'] );
	foreach ( array( 'bopal_settings', 'bopal_ready', 'bopal_configured', 'bopal_open_setup', 'bopal_setup_spaces', 'bopal_addresses', 'bopal_profile_fields', 'bopal_username_cleanup', 'bopal_courses_synced' ) as $option ) {
		delete_option( $option );
	}
	if ( $erase ) {
		delete_option( 'bopal_board_courses_forum' );
		foreach ( array( '_bopal_access', '_bopal_library_type', '_bopal_like', '_bopal_forum_id', '_bopal_course_id', '_bopal_lesson_id', '_bopal_completed_course' ) as $key ) {
			delete_metadata( 'post', 0, $key, '', true );
		}
		$table = $wpdb->prefix . 'gf_entry_meta';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Gravity Forms may be switched off, so its own functions may be missing.
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE meta_key IN (%s, %s)', $table, 'bopal_paid_until', 'bopal_partly_refunded' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- as above.
		}
	}
	delete_option( 'rewrite_rules' );
	return $erase || false === $settings;
}

$bopal_erased = true;
if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $bopal_site ) {
		switch_to_blog( $bopal_site );
		$bopal_erased = bopal_uninstall_site() && $bopal_erased;
		restore_current_blog();
	}
} else {
	$bopal_had    = false !== get_option( 'bopal_settings' );
	$bopal_erased = bopal_uninstall_site() && $bopal_had;
}

// About members, who are shared by all sites of a network: the level goes only when every site that used the plugin agrees.
$bopal_keys = array( '_bopal_pinned_spaces', '_bopal_recent_spaces', '_bopal_seen_spaces', '_bopal_seen_since' );
foreach ( $bopal_erased ? array_merge( $bopal_keys, array( 'bopal_plan', 'bopal_plan_until', 'bopal_completion_posts' ) ) : $bopal_keys as $bopal_key ) {
	delete_metadata( 'user', 0, $bopal_key, '', true );
}
