<?php
/**
 * Who may open a course's discussion space: the people who take the course, and moderators. Everyone else is sent to the
 * course, and the space's posts stay out of their navigation, feed, search, profiles and emails.
 *
 * Runs without LifterLMS too. Nobody can be shown to take a course then, so the spaces stay closed instead of opening to
 * every member. LifterLMS creates them (inc/lifterlms.php).
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/**
 * The courses a member is enrolled in.
 *
 * @param int $user_id Member; the current one by default.
 * @return int[]
 */
function bopal_member_courses( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$student = $user_id && class_exists( 'LifterLMS' ) ? llms_get_student( $user_id ) : null;
	return $student ? array_map( 'intval', $student->get_courses( array( 'status' => 'enrolled', 'limit' => 500 ) )['results'] ) : array();
}

/**
 * The spaces of courses a member doesn't take. Nothing for moderators.
 *
 * @param int $user_id Member.
 * @return int[]
 */
function bopal_closed_course_spaces( $user_id ) {
	global $wpdb;
	static $closed = array(); // bbPress asks on every query.
	if ( ! isset( $closed[ $user_id ] ) ) {
		$closed[ $user_id ] = array();
		if ( ! user_can( $user_id, 'moderate' ) ) {
			$mine = bopal_member_courses( $user_id );
			foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_bopal_course_id'" ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- once per request.
				if ( ! in_array( (int) $row->meta_value, $mine, true ) ) {
					$closed[ $user_id ][] = (int) $row->post_id;
				}
			}
		}
	}
	return $closed[ $user_id ];
}

/**
 * Whether a space, post or reply is in a course space that's closed to a member.
 *
 * @param int $post_id Forum, topic or reply.
 * @param int $user_id Member.
 */
function bopal_in_closed_space( $post_id, $user_id ) {
	$forum = bbp_get_forum_post_type() === get_post_type( $post_id ) ? (int) $post_id : (int) get_post_meta( $post_id, '_bbp_forum_id', true );
	return $forum && in_array( $forum, bopal_closed_course_spaces( $user_id ), true );
}

// The rule itself, as a capability: bbPress checks it before it takes a new post or reply, an edit or a move.
add_filter(
	'map_meta_cap',
	function ( $caps, $cap, $user_id, $args ) {
		return ! empty( $args[0] ) && is_numeric( $args[0] ) && in_array( $cap, array( 'read_forum', 'read_topic', 'read_reply', 'edit_topic', 'edit_reply' ), true ) && bopal_in_closed_space( (int) $args[0], (int) $user_id )
			? array( 'do_not_allow' )
			: $caps;
	},
	99,
	4
);
add_filter( 'bbp_user_can_view_forum', fn( $can, $forum_id, $user_id ) => $can && ! in_array( (int) $forum_id, bopal_closed_course_spaces( (int) $user_id ), true ), 10, 3 );

// bbPress leaves these spaces, and their posts and replies, out of feeds, search, the space picker and profiles.
add_filter( 'bbp_get_excluded_forum_ids', fn( $ids ) => is_user_logged_in() ? array_unique( array_merge( $ids, bopal_closed_course_spaces( get_current_user_id() ) ) ) : $ids, 20 );

// Someone who leaves a course stops getting emails about its space and the posts they followed there.
add_filter( 'bbp_get_subscribers', fn( $users, $id, $type ) => 'post' === $type ? array_values( array_filter( $users, fn( $user ) => ! bopal_in_closed_space( (int) $id, (int) $user ) ) ) : $users, 10, 3 );

// Opening one of them, or a post in it, leads to the course.
add_action(
	'template_redirect',
	function () {
		global $wp, $wpdb;
		if ( ! is_user_logged_in() ) {
			return;
		}
		$types = array( bbp_get_forum_post_type(), bbp_get_topic_post_type(), bbp_get_reply_post_type() );
		$id    = is_singular( $types ) ? (int) get_queried_object_id() : 0;
		foreach ( $id ? array() : $types as $type ) { // bbPress has turned it into "not found"; the address still says which it was.
			$slug = (string) ( $wp->query_vars[ $type ] ?? '' );
			if ( '' !== $slug ) {
				$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = %s", sanitize_title( basename( $slug ) ), $type ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WP_Query leaves out exactly the posts this looks for.
			}
		}
		if ( $id && bopal_in_closed_space( $id, get_current_user_id() ) ) {
			$forum  = get_post_type( $id ) === $types[0] ? $id : (int) get_post_meta( $id, '_bbp_forum_id', true );
			$course = bopal_space_course( $forum );
			wp_safe_redirect( $course && 'publish' === get_post_status( $course ) ? get_permalink( $course ) : bopal_board_url() );
			exit;
		}
	},
	2
);

// The navigation lists the member's own under "Course discussions".
add_filter(
	'bopal_board_spaces',
	function ( $groups ) {
		$closed = bopal_closed_course_spaces( get_current_user_id() );
		$forums = array_filter( $groups['spaces'], fn( $f ) => (int) get_option( 'bopal_board_courses_forum' ) !== $f->ID && ! in_array( $f->ID, $closed, true ) );
		return array(
			'spaces'  => array_values( array_filter( $forums, fn( $f ) => ! bopal_space_course( $f->ID ) ) ),
			'courses' => array_values( array_filter( $forums, fn( $f ) => bopal_space_course( $f->ID ) ) ),
		);
	}
);
