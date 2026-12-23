<?php
/**
 * Sets bbPress and BuddyPress up for the community. Runs from the setup guide (inc/setup.php), once: settings an owner
 * changes in either plugin afterwards stay as they are.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/**
 * The spaces the setup guide offers to create: slug => title, description, ticked at first.
 *
 * @return array<string, array{0:string, 1:string, 2:bool}>
 */
function bopal_starter_spaces() {
	return array(
		'introductions' => array( __( 'Introductions', 'buddy-ol-pal' ), __( 'Say hello: who you are, what you do, and what brought you here.', 'buddy-ol-pal' ), true ),
		'general'       => array( __( 'General', 'buddy-ol-pal' ), __( 'Anything on your mind that doesn’t fit another space.', 'buddy-ol-pal' ), true ),
		'ask'           => array( __( 'Ask the community', 'buddy-ol-pal' ), __( 'Stuck on something? Ask the people who’ve been there.', 'buddy-ol-pal' ), true ),
		'wins'          => array( __( 'Wins', 'buddy-ol-pal' ), __( 'Finished something? Hit a goal? Tell us.', 'buddy-ol-pal' ), true ),
		'events'        => array( __( 'Events', 'buddy-ol-pal' ), __( 'Meetups, calls and dates worth knowing.', 'buddy-ol-pal' ), false ),
		'feedback'      => array( __( 'Feedback', 'buddy-ol-pal' ), __( 'What should this community do more of, or less of?', 'buddy-ol-pal' ), false ),
	);
}

/**
 * The number of forums bbPress already has.
 */
function bopal_forum_count() {
	return function_exists( 'bbp_get_forum_post_type' ) ? count( get_posts( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => array( 'publish', 'private', 'hidden' ), 'posts_per_page' => 500, 'fields' => 'ids' ) ) ) : 0; // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs only.
}

/**
 * Configures both plugins the first time, and turns the community on.
 */
function bopal_configure() {
	if ( ! bopal_requirements_met() ) {
		return;
	}
	if ( ! get_option( 'bopal_configured' ) ) {
		bopal_configure_bbpress();
		bopal_configure_buddypress();
		update_option( 'bopal_configured', 1 );
	}
	update_option( 'bopal_ready', 1 );
	bopal_refresh_addresses();
}

/**
 * Has WordPress rebuild its addresses on the next request. In this one, bbPress has already registered its old slug.
 */
function bopal_refresh_addresses() {
	add_action( 'shutdown', fn() => delete_option( 'rewrite_rules' ) );
}

/**
 * The bbPress side: where the board lives, and how posting works.
 */
function bopal_configure_bbpress() {
	// Forums that are already there keep their addresses, so no existing link breaks.
	if ( ! bopal_forum_count() && 'forums' === get_option( '_bbp_root_slug', 'forums' ) ) {
		foreach ( array( 'community', 'hub', 'members-area' ) as $slug ) {
			if ( ! get_page_by_path( $slug ) ) {
				update_option( '_bbp_root_slug', $slug );
				update_option( '_bbp_forum_slug', 'space' );
				break;
			}
		}
	}
	$options = array(
		'_bbp_allow_threaded_replies' => 1, // A reply to a reply sits under it, one level deep, as in a chat app.
		'_bbp_thread_replies_depth'   => 2,
		'_bbp_edit_lock'              => 0, // Members edit their own posts any time (bbPress: 5 minutes).
		'_bbp_use_autoembed'          => 1, // Pasted YouTube, Loom and similar links show inline.
		'_bbp_allow_topic_tags'       => 0, // Spaces sort the posts.
		'_bbp_enable_group_forums'    => 0, // Spaces are the only forums.
		'_bbp_allow_global_access'    => 1, // Everyone with an account can post.
		'_bbp_default_role'           => 'bbp_participant', // As a Participant.
		'_bbp_allow_anonymous'        => 0,
	);
	foreach ( $options as $option => $value ) {
		update_option( $option, $value );
	}
}

/**
 * The BuddyPress side: members only, private messages, and pages for joining.
 */
function bopal_configure_buddypress() {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	require_once buddypress()->plugin_dir . '/bp-core/admin/bp-core-admin-schema.php';

	bp_update_option( '_bp_community_visibility', array( 'global' => 'members' ) );
	bp_update_option( '_bp_theme_package_id', 'nouveau' ); // The profile templates build on it.
	bp_update_option( 'hide-loggedout-adminbar', 1 );

	$active = (array) bp_get_option( 'bp-active-components', array() );
	$wanted = array_fill_keys( array( 'members', 'xprofile', 'settings', 'activity', 'notifications', 'messages' ), 1 );
	bp_core_install( array_diff_key( $wanted, $active ) );
	bp_update_option( 'bp-active-components', $wanted + $active );

	// Register and Activate pages. BuddyPress makes them only while anyone can register; a Join form needs them too.
	add_filter( 'bp_allow_access_to_registration_pages', '__return_true' );
	bp_core_add_page_mappings( $wanted, 'keep' );
	remove_filter( 'bp_allow_access_to_registration_pages', '__return_true' );

	// The confirmation email, in words that match the page it opens. Only while it still has BuddyPress's own text.
	$email = bp_get_email( 'core-user-registration' );
	$post  = is_wp_error( $email ) ? null : $email->get_post_object();
	if ( $post && str_contains( $post->post_content, 'Activation Key' ) ) {
		wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_title'   => __( '[{{{site.name}}}] Confirm your email', 'buddy-ol-pal' ),
				'post_content' => __( "Welcome! One tap confirms your email and opens your account:\n\n<a href=\"{{{activate.url}}}\">Confirm my email</a>\n\nIf you didn’t sign up, ignore this email and nothing happens.", 'buddy-ol-pal' ),
				'post_excerpt' => __( "Welcome! Open this link to confirm your email and open your account:\n\n{{{activate.url}}}\n\nIf you didn’t sign up, ignore this email and nothing happens.", 'buddy-ol-pal' ),
			)
		);
	}
}

/**
 * Adds the profile fields the community shows (called from inc/profiles.php, where profiles are sure to be loaded). Edit
 * or remove them under Users → Profile Fields.
 */
function bopal_add_profile_fields() {
	$fields = array(
		'Headline' => array( 'textbox', __( 'One line about you.', 'buddy-ol-pal' ) ),
		'Location' => array( 'textbox', '' ),
		'Website'  => array( 'url', '' ),
		'About'    => array( 'textarea', __( 'What you do, and what you’re working on.', 'buddy-ol-pal' ) ),
	);
	$order  = 1;
	foreach ( $fields as $name => list( $type, $description ) ) {
		++$order;
		if ( ! xprofile_get_field_id_from_name( $name ) ) {
			xprofile_insert_field( array( 'field_group_id' => 1, 'type' => $type, 'name' => $name, 'description' => $description, 'field_order' => $order, 'can_delete' => true ) );
		}
	}
}

/**
 * Creates starter spaces that don't exist yet. Spaces are private forums: bbPress then shows them to members only.
 *
 * @param string[] $slugs Keys of bopal_starter_spaces().
 * @param string[] $own   Titles of spaces the owner typed in.
 */
function bopal_create_spaces( $slugs, $own = array() ) {
	$order  = bopal_forum_count();
	$spaces = array_values( array_intersect_key( bopal_starter_spaces(), array_flip( $slugs ) ) );
	$keys   = array_values( array_intersect( array_keys( bopal_starter_spaces() ), $slugs ) );
	foreach ( $own as $title ) {
		$spaces[] = array( $title, '' );
		$keys[]   = sanitize_title( $title );
	}
	foreach ( $spaces as $i => $space ) {
		if ( '' !== $keys[ $i ] && ! get_page_by_path( $keys[ $i ], OBJECT, bbp_get_forum_post_type() ) ) {
			bbp_insert_forum(
				array(
					'post_title'   => $space[0],
					'post_name'    => $keys[ $i ],
					'post_content' => $space[1],
					'post_status'  => bbp_get_private_status_id(),
					'menu_order'   => ++$order,
				)
			);
		}
	}
	bbp_repair_forum_visibility();
}
