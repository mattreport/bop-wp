<?php
/**
 * What the plugin itself keeps about a member, for WordPress's privacy tools (Tools → Export and Erase Personal Data), and
 * cleaning up after someone who is gone. Posts, profiles and messages belong to bbPress and BuddyPress.
 *
 * Loaded even while the community is switched off: the data is there then, too.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Takes a member's likes off every post and reply.
 *
 * @param int $user_id User.
 */
function bopal_delete_likes( $user_id ) {
	delete_metadata( 'post', 0, '_bopal_like', (string) (int) $user_id, true );
}
add_action( 'deleted_user', 'bopal_delete_likes' );
add_action( 'remove_user_from_blog', 'bopal_delete_likes' ); // Multisite, on each site the member was on.

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $exporters ) {
		$exporters['buddy-ol-pal'] = array( 'exporter_friendly_name' => __( 'Community', 'buddy-ol-pal' ), 'callback' => 'bopal_export_member' );
		return $exporters;
	}
);
add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $erasers ) {
		$erasers['buddy-ol-pal'] = array( 'eraser_friendly_name' => __( 'Community', 'buddy-ol-pal' ), 'callback' => 'bopal_erase_member' );
		return $erasers;
	}
);

/**
 * Exports a member's level, spaces and likes. The likes come in pages of 100.
 *
 * @param string $email Address the request is for.
 * @param int    $page  Page, from 1.
 * @return array{data: array, done: bool}
 */
function bopal_export_member( $email, $page = 1 ) {
	global $wpdb;
	$user = get_user_by( 'email', $email );
	if ( ! $user ) {
		return array( 'data' => array(), 'done' => true );
	}
	$items  = array();
	$titles = fn( $ids ) => implode( ', ', array_filter( array_map( 'get_the_title', array_filter( array_map( 'intval', (array) $ids ) ) ) ) );
	if ( 1 === (int) $page ) {
		$until = (int) get_user_meta( $user->ID, 'bopal_plan_until', true );
		$seen  = array();
		foreach ( array_filter( (array) get_user_meta( $user->ID, '_bopal_seen_spaces', true ) ) as $forum => $date ) {
			$seen[] = get_the_title( $forum ) . ' (' . $date . ')';
		}
		$plan = (string) get_user_meta( $user->ID, 'bopal_plan', true );
		$rows = array(
			__( 'Level', 'buddy-ol-pal' )              => 'paid' === $plan ? bopal_setting( 'paid_label' ) : ( $plan ? __( 'Member', 'buddy-ol-pal' ) : '' ),
			__( 'Level ends on', 'buddy-ol-pal' )      => $until ? wp_date( 'Y-m-d', $until ) : '',
			__( 'Pinned spaces', 'buddy-ol-pal' )      => $titles( get_user_meta( $user->ID, '_bopal_pinned_spaces', true ) ),
			__( 'Recent spaces', 'buddy-ol-pal' )      => $titles( get_user_meta( $user->ID, '_bopal_recent_spaces', true ) ),
			__( 'Spaces last opened', 'buddy-ol-pal' ) => implode( ', ', $seen ),
			__( 'Finished courses answered about', 'buddy-ol-pal' ) => $titles( array_keys( array_filter( (array) get_user_meta( $user->ID, 'bopal_completion_posts', true ) ) ) ),
		);
		$data = array();
		foreach ( array_filter( $rows ) as $name => $value ) {
			$data[] = compact( 'name', 'value' );
		}
		if ( $data ) {
			$items[] = array( 'group_id' => 'bopal', 'group_label' => __( 'Community', 'buddy-ol-pal' ), 'item_id' => 'bopal-' . $user->ID, 'data' => $data );
		}
	}
	$liked = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_bopal_like' AND meta_value = %s ORDER BY meta_id LIMIT 100 OFFSET %d", (string) $user->ID, 100 * ( max( 1, (int) $page ) - 1 ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a one-time export.
	foreach ( $liked as $id ) {
		$items[] = array(
			'group_id'    => 'bopal-likes',
			'group_label' => __( 'Community likes', 'buddy-ol-pal' ),
			'item_id'     => 'bopal-like-' . $id,
			'data'        => array(
				array( 'name' => __( 'Post', 'buddy-ol-pal' ), 'value' => get_the_title( $id ) ),
				array( 'name' => __( 'Address', 'buddy-ol-pal' ), 'value' => get_permalink( $id ) ),
			),
		);
	}
	return array( 'data' => $items, 'done' => count( $liked ) < 100 );
}

/**
 * Erases a member's likes and their notes about spaces and courses. The level stays with the account.
 *
 * @param string $email Address the request is for.
 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
 */
function bopal_erase_member( $email ) {
	$user    = get_user_by( 'email', $email );
	$removed = false;
	$kept    = $user && '' !== (string) get_user_meta( $user->ID, 'bopal_plan', true );
	if ( $user ) {
		$removed = delete_metadata( 'post', 0, '_bopal_like', (string) $user->ID, true );
		foreach ( array( '_bopal_pinned_spaces', '_bopal_recent_spaces', '_bopal_seen_spaces', '_bopal_seen_since', 'bopal_completion_posts' ) as $key ) {
			$removed = delete_user_meta( $user->ID, $key ) || $removed;
		}
	}
	return array(
		'items_removed'  => $removed,
		'items_retained' => $kept,
		'messages'       => $kept ? array( __( 'The community level stays until the account is deleted.', 'buddy-ol-pal' ) ) : array(),
		'done'           => true,
	);
}

add_action(
	'admin_init',
	function () {
		wp_add_privacy_policy_content(
			__( 'Buddy Ol’ Pal', 'buddy-ol-pal' ),
			wp_kses_post( wpautop( __( 'Our community remembers which posts you like, which spaces you pin and when you last opened each one, whether you shared that you finished a course, and your membership level and when it ends. We delete this when your account is deleted. Other members can see your likes as a number, without your name.', 'buddy-ol-pal' ) ) )
		);
	}
);
