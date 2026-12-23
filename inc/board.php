<?php
/**
 * The board, on bbPress: spaces on the left, a feed of posts, a composer at the top.
 *
 * - Members only: every bbPress page (the board, spaces, posts, search, feeds) sends visitors to log in and come back.
 *   Spaces the setup guide makes are also private forums, so nothing leaks to search engines, feeds or sitemaps.
 *   Accounts get bbPress's Participant role by themselves (bbPress's own default).
 * - Every forum is a space. Forums made in wp-admin under Forums show up too.
 *
 * Markup lives in templates/bbpress, as bbPress template parts; a theme can override each one from a buddy-ol-pal/bbpress folder.
 * Styles: assets/community.css. The page around the board: inc/frame.php. Course spaces: inc/lifterlms.php.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/**
 * The board's home URL. bbPress gives a readable address even on a site with ?p=123 ones, where it leads nowhere.
 */
function bopal_board_url() {
	return get_option( 'permalink_structure' ) ? bbp_get_forums_url() : add_query_arg( 'post_type', bbp_get_forum_post_type(), home_url( '/' ) );
}

/* ---------- Members only ---------- */

// bbPress saves a member's forum role on their first logged-in page but leaves the loaded user without it, so that page
// would answer "not found" for private spaces. Reload the role for the page that adds it.
add_action(
	'bbp_setup_current_user',
	function () {
		$user = wp_get_current_user();
		if ( $user->exists() && ! array_intersect( $user->roles, array_keys( bbp_get_dynamic_roles() ) ) ) {
			$user->for_site();
		}
	},
	20
);

/**
 * Whether request query vars ask for a board page: a space, post, reply, view, tag, member profile or the board home.
 * Private spaces and their posts are already a 404 for visitors by the time is_bbpress() could tell.
 *
 * @param array $vars Query vars.
 */
function bopal_board_requested( $vars ) {
	$types = array( bbp_get_forum_post_type(), bbp_get_topic_post_type(), bbp_get_reply_post_type() );
	$keys  = array_merge( $types, array( bbp_get_view_rewrite_id(), bbp_get_topic_tag_tax_id(), bbp_get_user_rewrite_id(), bbp_get_search_rewrite_id() ) );
	return (bool) array_filter( array_intersect_key( $vars, array_flip( $keys ) ) ) || in_array( $vars['post_type'] ?? '', $types, true );
}

add_action(
	'template_redirect',
	function () {
		global $wp;
		if ( ! ( is_bbpress() || bopal_board_requested( $wp->query_vars ) ) ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( bopal_login_url( bopal_current_page_url() ) );
			exit;
		}
		nocache_headers(); // Per-member pages: never cached.
	},
	1
);

// Feeds are answered before template_redirect (bbPress's feed trap), so visitors get a 404 there instead.
add_filter(
	'request',
	fn( $vars ) => ! is_user_logged_in() && ! empty( $vars['feed'] ) && bopal_board_requested( $vars ) ? array( 'error' => '404' ) : $vars,
	1
);

add_filter(
	'wp_sitemaps_post_types',
	function ( $types ) {
		return array_diff_key( $types, array_flip( array( bbp_get_forum_post_type(), bbp_get_topic_post_type(), bbp_get_reply_post_type() ) ) );
	}
);

// A forum from before may be public; its posts still don't give visitors a title and author through oEmbed.
add_filter(
	'oembed_response_data',
	fn( $data, $post ) => ! is_user_logged_in() && in_array( $post->post_type, array( bbp_get_forum_post_type(), bbp_get_topic_post_type(), bbp_get_reply_post_type() ), true ) ? false : $data,
	20,
	2
);

// Private spaces are the norm here, so their titles don't carry WordPress's "Private:" prefix.
add_filter(
	'private_title_format',
	fn( $format, $post ) => in_array( get_post_type( $post ), array( bbp_get_forum_post_type(), bbp_get_topic_post_type() ), true ) ? '%s' : $format,
	10,
	2
);

/* ---------- Layout ---------- */

// Our template parts replace bbPress's. Many themes ship a bbpress/ folder made for bbPress's own look (Kadence, for one),
// which would take the board apart, so that folder is skipped. A theme can override ours from buddy-ol-pal/bbpress.
add_action(
	'bbp_register_theme_packages',
	function () {
		bbp_deregister_template_stack( 'get_stylesheet_directory', 6 );
		bbp_deregister_template_stack( 'get_template_directory', 8 );
		bbp_register_template_stack( fn() => get_stylesheet_directory() . '/buddy-ol-pal/bbpress', 1 );
		bbp_register_template_stack( fn() => get_template_directory() . '/buddy-ol-pal/bbpress', 2 );
		bbp_register_template_stack( fn() => BOPAL_DIR . '/templates/bbpress', 3 );
	},
	20
);

// The board home has a composer too (bbPress adds a space picker to it); bbPress allows the form only inside a space.
add_filter( 'bbp_current_user_can_access_create_topic_form', fn( $can ) => $can || ( bbp_is_forum_archive() && bbp_current_user_can_publish_topics() ) );
add_filter(
	'bbp_after_get_dropdown_parse_args',
	function ( $args ) {
		if ( 'bbp_forum_id' === $args['select_id'] && ! empty( $args['show_none'] ) ) {
			$args['show_none'] = __( 'Choose a space…', 'buddy-ol-pal' );
		}
		return $args;
	}
);

// Search finds posts and replies; spaces are all in the side navigation already.
add_filter(
	'bbp_after_has_search_results_parse_args',
	function ( $args ) {
		$args['post_type'] = array( bbp_get_topic_post_type(), bbp_get_reply_post_type() );
		return $args;
	}
);

// The forms speak of posts and spaces, like the rest of the board.
add_filter(
	'gettext_bbpress',
	function ( $translation, $text ) {
		$labels = array(
			'Topic Title (Maximum Length: %d):' => __( 'Title', 'buddy-ol-pal' ),
			'Topic Tags:'                       => __( 'Tags (optional)', 'buddy-ol-pal' ),
			'Forum:'                            => __( 'Space', 'buddy-ol-pal' ),
			'Topic Type:'                       => __( 'Post type', 'buddy-ol-pal' ),
			'Topic Status:'                     => __( 'Post status', 'buddy-ol-pal' ),
			'Submit'                            => __( 'Post', 'buddy-ol-pal' ),
		);
		return ! is_admin() && isset( $labels[ $text ] ) ? $labels[ $text ] : $translation;
	},
	10,
	2
);

// Moderators pin posts (bbPress's sticky posts) from the edit screen.
add_filter( 'bbp_get_topic_types', fn( $types ) => array_intersect_key( array( 'unstick' => __( 'Not pinned', 'buddy-ol-pal' ), 'stick' => __( 'Pinned in this space', 'buddy-ol-pal' ), 'super' => __( 'Pinned everywhere', 'buddy-ol-pal' ) ), $types ) + $types );

// The opening post sits above the replies instead of being the first reply.
add_filter( 'bbp_show_lead_topic', '__return_true' );

/* ---------- The member's own pages ---------- */

/**
 * One of the member's own BuddyPress pages.
 *
 * @param string   $component notifications or messages.
 * @param string[] $path      The rest of the path, such as array( 'compose' ).
 */
function bopal_member_url( $component, $path = array() ) {
	return bp_is_active( $component ) ? bp_members_get_user_url( get_current_user_id(), bp_members_get_path_chunks( array_merge( array( call_user_func( "bp_get_{$component}_slug" ) ), $path ) ) ) : '';
}

/**
 * The member's unread notifications (mentions, replies). A private message has its own count.
 */
function bopal_board_unread_count() {
	return bp_is_active( 'notifications' ) ? (int) bp_notifications_get_unread_notification_count( get_current_user_id() ) : 0;
}

/**
 * The member's unread private messages.
 */
function bopal_board_unread_messages() {
	return bp_is_active( 'messages' ) ? (int) messages_get_unread_count( get_current_user_id() ) : 0;
}

/* ---------- Feeds: Latest, Unanswered, Following ---------- */

/**
 * The feed the member picked (?show=unanswered or following), or "latest".
 */
function bopal_board_feed() {
	$show = sanitize_key( wp_unslash( $_GET['show'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a view filter.
	return in_array( $show, array( 'unanswered', 'following' ), true ) ? $show : 'latest';
}

/**
 * Arguments for bbp_has_topics() that show the picked feed.
 *
 * @param array $args Arguments so far.
 */
function bopal_board_feed_args( $args = array() ) {
	if ( 'unanswered' === bopal_board_feed() ) {
		$args['meta_query'] = array( array( 'key' => '_bbp_reply_count', 'value' => 0, 'type' => 'NUMERIC' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- one key.
	} elseif ( 'following' === bopal_board_feed() ) {
		// Posts the member follows, started or replied to, as Circle counts them.
		$user             = get_current_user_id();
		$replies          = get_posts( array( 'post_type' => bbp_get_reply_post_type(), 'author' => $user, 'posts_per_page' => 200, 'fields' => 'id=>parent' ) ); // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs only.
		$started          = get_posts( array( 'post_type' => bbp_get_topic_post_type(), 'author' => $user, 'posts_per_page' => 200, 'fields' => 'ids' ) ); // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs only.
		$ids              = array_unique( array_merge( bbp_get_user_subscribed_topic_ids( $user ), $started, array_values( $replies ) ) );
		$args['post__in'] = $ids ? array_map( 'intval', $ids ) : array( 0 );
	}
	return $args;
}

/* ---------- Reactions ---------- */

/**
 * Members who gave a post or reply a thumbs-up.
 *
 * @param int $post_id Topic or reply.
 * @return int[]
 */
function bopal_board_likes( $post_id ) {
	return array_map( 'intval', get_post_meta( $post_id, '_bopal_like', false ) );
}

/**
 * The thumbs-up button: a form that works without JavaScript; assets/community.js sends it in the background.
 *
 * @param int $post_id Topic or reply.
 */
function bopal_board_like_button( $post_id ) {
	$likes = bopal_board_likes( $post_id );
	$liked = in_array( get_current_user_id(), $likes, true );
	return sprintf(
		'<form class="bopal-like" method="post" action="%1$s" data-ajax="%2$s"><input type="hidden" name="action" value="bopal_like"><input type="hidden" name="post" value="%3$d">%4$s<button type="submit" class="bopal-like__button" aria-pressed="%5$s" aria-label="%6$s"><span aria-hidden="true">👍</span><span class="bopal-like__count">%7$s</span></button></form>',
		esc_url( admin_url( 'admin-post.php' ) ),
		esc_url( admin_url( 'admin-ajax.php' ) ),
		(int) $post_id,
		wp_nonce_field( 'bopal_like', '_wpnonce', true, false ),
		$liked ? 'true' : 'false',
		/* translators: %d: number of thumbs-up */
		esc_attr( sprintf( _n( 'Like (%d like)', 'Like (%d likes)', count( $likes ), 'buddy-ol-pal' ), count( $likes ) ) ),
		$likes ? (int) count( $likes ) : ''
	);
}

/**
 * Toggles the current member's thumbs-up; answers JSON to assets/community.js, otherwise goes back to the page.
 */
function bopal_board_toggle_like() {
	$post = get_post( absint( $_POST['post'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked next.
	$ok   = is_user_logged_in() && check_ajax_referer( 'bopal_like', '_wpnonce', false ) && $post
		&& ( ( bbp_get_topic_post_type() === $post->post_type && in_array( $post->post_status, bbp_get_public_topic_statuses(), true ) )
			|| ( bbp_get_reply_post_type() === $post->post_type && bbp_get_public_status_id() === $post->post_status ) )
		&& bbp_user_can_view_forum( array( 'forum_id' => bbp_get_reply_post_type() === $post->post_type ? bbp_get_reply_forum_id( $post->ID ) : bbp_get_topic_forum_id( $post->ID ) ) );
	if ( $ok ) {
		$user = get_current_user_id();
		if ( in_array( $user, bopal_board_likes( $post->ID ), true ) ) {
			delete_post_meta( $post->ID, '_bopal_like', $user );
		} else {
			add_post_meta( $post->ID, '_bopal_like', $user );
		}
	}
	if ( wp_doing_ajax() ) {
		$ok ? wp_send_json_success( array( 'count' => count( bopal_board_likes( $post->ID ) ), 'liked' => in_array( get_current_user_id(), bopal_board_likes( $post->ID ), true ) ) ) : wp_send_json_error( null, 403 );
	}
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : bopal_board_url() );
	exit;
}
add_action( 'admin_post_bopal_like', 'bopal_board_toggle_like' );
add_action( 'wp_ajax_bopal_like', 'bopal_board_toggle_like' );

/* ---------- Replies ---------- */

// **bold** from the sheet's toolbar shows as bold; bbPress already links plain addresses.
foreach ( array( 'bbp_get_topic_content', 'bbp_get_reply_content' ) as $bopal_filter ) {
	add_filter( $bopal_filter, fn( $content ) => preg_replace( '/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong>$1</strong>', $content ), 30 );
}

// "Reply" sits in each reply's action row (loop-single-reply.php), not among the moderation links.
add_filter( 'bbp_reply_admin_links', fn( $links ) => array_diff_key( $links, array( 'reply' => 1 ) ) );
add_filter( 'bbp_topic_admin_links', fn( $links ) => array_diff_key( $links, array( 'reply' => 1 ) ) );
// assets/community.js opens the reply sheet; bbPress's own script would move the form around the page instead.
add_filter( 'bbp_get_reply_to_link', fn( $html ) => preg_replace( '/\s+onclick="[^"]*"/', '', $html ) );
add_action( 'wp_enqueue_scripts', fn() => wp_dequeue_script( 'bbpress-reply' ), 30 );

/* ---------- Follow and Save ---------- */

// Set here, not in the templates: after a click bbPress draws the link again with its own words and a "|" before it.
add_filter(
	'bbp_after_get_user_subscribe_link_parse_args',
	fn( $args ) => array(
		'before'      => '',
		'subscribe'   => bbp_get_forum_post_type() === get_post_type( (int) $args['object_id'] ) ? __( 'Follow space', 'buddy-ol-pal' ) : __( 'Follow', 'buddy-ol-pal' ),
		'unsubscribe' => __( 'Following', 'buddy-ol-pal' ),
	) + $args
);
add_filter( 'bbp_after_get_user_favorites_link_parse_args', fn( $args ) => array( 'before' => '', 'favorite' => __( 'Save', 'buddy-ol-pal' ), 'favorited' => __( 'Saved', 'buddy-ol-pal' ) ) + $args );

/* ---------- Pieces the templates share ---------- */

/**
 * A member's avatar: initials on a brand color, under their Gravatar when they have one.
 *
 * @param int $user_id User (0 for a deleted account).
 * @param int $size    Pixels.
 */
function bopal_board_avatar( $user_id, $size = 40 ) {
	$user     = $user_id ? get_userdata( $user_id ) : null;
	$name     = $user ? ( $user->display_name ? $user->display_name : $user->user_login ) : '?';
	$initials = strtoupper( implode( '', array_map( fn( $w ) => mb_substr( $w, 0, 1 ), array_slice( preg_split( '/\s+/', trim( $name ) ), 0, 2 ) ) ) );
	$img      = $user && get_option( 'show_avatars' ) ? get_avatar_url( $user_id, array( 'size' => $size * 2, 'default' => 'blank' ) ) : '';
	return sprintf(
		'<span class="bopal-avatar bopal-avatar--c%1$d" style="--size:%2$dpx" aria-hidden="true">%3$s%4$s</span>',
		$user_id % 4,
		$size,
		esc_html( $initials ),
		$img ? '<img src="' . esc_url( $img ) . '" alt="" width="' . $size . '" height="' . $size . '" loading="lazy" decoding="async">' : ''
	);
}

/**
 * A member's name with a badge for the team or the paid level.
 *
 * @param int $user_id User.
 */
function bopal_board_name( $user_id ) {
	$user  = $user_id ? get_userdata( $user_id ) : null;
	$name  = $user ? ( $user->display_name ? $user->display_name : $user->user_login ) : __( 'Former member', 'buddy-ol-pal' );
	$badge = '';
	if ( $user && ( bopal_is_staff( $user ) || user_can( $user, 'moderate' ) ) ) {
		$badge = '<span class="bopal-badge bopal-badge--team">' . esc_html__( 'Team', 'buddy-ol-pal' ) . '</span>';
	} elseif ( $user && bopal_is_paid( $user_id ) ) {
		$badge = '<span class="bopal-badge bopal-badge--supporter">' . esc_html( bopal_setting( 'paid_label' ) ) . '</span>';
	}
	$url = $user ? bopal_profile_url( $user_id ) : '';
	return ( $url ? '<a class="bopal-name" href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : '<span class="bopal-name">' . esc_html( $name ) . '</span>' ) . $badge;
}

/**
 * A "…" menu for the less used actions on a post or reply (Save, Edit, moderation); '' when there are none.
 *
 * @param string $links Links' markup, built and escaped by bbPress.
 */
function bopal_board_more_menu( $links ) {
	if ( '' === trim( wp_strip_all_tags( $links ) ) ) {
		return '';
	}
	return '<details class="bopal-more"><summary aria-label="' . esc_attr__( 'More actions', 'buddy-ol-pal' ) . '"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="5" cy="12" r="1.8" fill="currentColor"/><circle cx="12" cy="12" r="1.8" fill="currentColor"/><circle cx="19" cy="12" r="1.8" fill="currentColor"/></svg></summary><div class="bopal-more__menu">' . $links . '</div></details>';
}

/**
 * "3 hours ago" for a post.
 *
 * @param int $post_id Topic or reply.
 */
function bopal_board_ago( $post_id ) {
	$time = (int) get_post_time( 'U', true, $post_id );
	/* translators: %s: time span such as "3 hours" */
	return sprintf( '<time datetime="%1$s">%2$s</time>', esc_attr( gmdate( 'c', $time ) ), esc_html( sprintf( __( '%s ago', 'buddy-ol-pal' ), human_time_diff( $time ) ) ) );
}

/**
 * The spaces the member can see, for the navigation: every forum that isn't a category. Forums inside a category are
 * listed with the rest. Course spaces come as their own group (inc/course-spaces.php).
 *
 * @return array{spaces: WP_Post[], courses: WP_Post[]}
 */
function bopal_board_spaces() {
	static $groups = null;
	if ( null === $groups ) {
		$statuses = array_merge( array( 'publish', 'private' ), current_user_can( 'read_hidden_forums' ) ? array( bbp_get_hidden_status_id() ) : array() );
		$forums   = get_posts( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => $statuses, 'posts_per_page' => 500, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ); // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- a navigation list.
		$groups   = array( 'spaces' => array_values( array_filter( $forums, fn( $f ) => ! bbp_is_forum_category( $f->ID ) ) ), 'courses' => array() );
		/**
		 * Filters the member's spaces.
		 *
		 * @param array $groups spaces and courses, each a list of forums.
		 */
		$groups = (array) apply_filters( 'bopal_board_spaces', $groups );
	}
	return $groups;
}

/**
 * The course a space belongs to, or 0. Always 0 without LifterLMS.
 *
 * @param int $forum_id Space.
 */
function bopal_space_course( $forum_id ) {
	return class_exists( 'LifterLMS' ) ? (int) get_post_meta( $forum_id, '_bopal_course_id', true ) : 0;
}

/**
 * A space's icon: its course's image or first letter, otherwise #.
 *
 * @param WP_Post $forum Space.
 */
function bopal_space_icon( $forum ) {
	$course = bopal_space_course( $forum->ID );
	$thumb  = $course ? get_the_post_thumbnail_url( $course, 'thumbnail' ) : '';
	return $thumb
		? '<span class="bopal-space__icon bopal-space__icon--img" aria-hidden="true"><img src="' . esc_url( $thumb ) . '" alt="" width="36" height="36" loading="lazy"></span>'
		: '<span class="bopal-space__icon" aria-hidden="true">' . ( $course ? esc_html( mb_substr( $forum->post_title, 0, 1 ) ) : '#' ) . '</span>';
}

/* ---------- Your spaces: pins, recent spaces and what's new ---------- */

/**
 * The spaces the member pinned with the star (user meta _bopal_pinned_spaces), in pin order.
 *
 * @return int[]
 */
function bopal_board_pinned() {
	return array_values( array_map( 'intval', (array) get_user_meta( get_current_user_id(), '_bopal_pinned_spaces', true ) ) );
}

/**
 * The member's spaces for the row of pills on phones: pinned ones, then the ones they opened or posted in lately,
 * then (for new members) the general spaces and their course spaces. Five, plus any extra pins.
 *
 * @return WP_Post[]
 */
function bopal_board_my_spaces() {
	$all     = bopal_board_spaces();
	$visible = array();
	foreach ( array_merge( $all['spaces'], $all['courses'] ) as $forum ) {
		$visible[ $forum->ID ] = $forum;
	}
	$pinned = array_intersect( bopal_board_pinned(), array_keys( $visible ) );
	$recent = array_map( 'intval', (array) get_user_meta( get_current_user_id(), '_bopal_recent_spaces', true ) );
	$ids    = array_unique( array_merge( $pinned, $recent, array_map( fn( $f ) => $f->ID, array_merge( $all['spaces'], $all['courses'] ) ) ) );
	$ids    = array_slice( array_values( array_intersect( $ids, array_keys( $visible ) ) ), 0, max( 5, count( $pinned ) ) );
	return array_map( fn( $id ) => $visible[ $id ], $ids );
}

/**
 * New posts and replies from others in each space since the member last opened it.
 *
 * @return array<int,int> Space ID => count, only spaces with something new.
 */
function bopal_board_unread_spaces() {
	static $counts = null;
	if ( null !== $counts ) {
		return $counts;
	}
	global $wpdb;
	$user = get_current_user_id();
	$seen = (array) get_user_meta( $user, '_bopal_seen_spaces', true );
	// The first time we look, everything already there counts as seen.
	$since = (string) get_user_meta( $user, '_bopal_seen_since', true );
	if ( '' === $since ) {
		$since = current_time( 'mysql' );
		update_user_meta( $user, '_bopal_seen_since', $since );
	}
	// Only the last 30 days, or a member with an old account would have every post since then counted on each page.
	$since  = max( $since, wp_date( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) );
	$rows   = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a per-member count, not cacheable.
		$wpdb->prepare(
			"SELECT m.meta_value AS forum, p.post_date AS date FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_bbp_forum_id'
			WHERE p.post_type IN (%s, %s) AND p.post_status IN ('publish', 'closed') AND p.post_author != %d AND p.post_date > %s",
			bbp_get_topic_post_type(),
			bbp_get_reply_post_type(),
			$user,
			$since
		)
	);
	$counts = array();
	foreach ( $rows as $row ) {
		$forum = (int) $row->forum;
		if ( $row->date > max( $since, $seen[ $forum ] ?? '' ) ) {
			$counts[ $forum ] = ( $counts[ $forum ] ?? 0 ) + 1;
		}
	}
	return $counts;
}

// Opening a space marks it read and moves it to the front of the member's recent spaces; opening a post there
// counts as a recent visit too.
add_action(
	'template_redirect',
	function () {
		if ( ! is_user_logged_in() || ! ( bbp_is_single_forum() || bbp_is_single_topic() ) ) {
			return;
		}
		$forum = bbp_is_single_topic() ? bbp_get_topic_forum_id() : bbp_get_forum_id();
		if ( ! $forum || bbp_is_forum_category( $forum ) ) {
			return;
		}
		$user   = get_current_user_id();
		$recent = array_map( 'intval', (array) get_user_meta( $user, '_bopal_recent_spaces', true ) );
		update_user_meta( $user, '_bopal_recent_spaces', array_slice( array_values( array_unique( array_merge( array( $forum ), $recent ) ) ), 0, 8 ) );
		if ( bbp_is_single_forum() ) {
			$seen           = (array) get_user_meta( $user, '_bopal_seen_spaces', true );
			$seen[ $forum ] = current_time( 'mysql' );
			update_user_meta( $user, '_bopal_seen_spaces', $seen );
		}
	},
	20
);

/**
 * The star that pins a space to the member's pills: a form that works without JavaScript, like 👍.
 *
 * @param int $forum_id Space.
 */
function bopal_board_pin_button( $forum_id ) {
	$pinned = in_array( (int) $forum_id, bopal_board_pinned(), true );
	$name   = bbp_get_forum_title( $forum_id );
	return sprintf(
		'<form class="bopal-pin" method="post" action="%1$s" data-ajax="%2$s"><input type="hidden" name="action" value="bopal_pin"><input type="hidden" name="forum" value="%3$d">%4$s<button type="submit" class="bopal-pin__button" aria-pressed="%5$s" aria-label="%6$s"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="m12 3.8 2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.6-5 2.6 1-5.6-4.1-3.9 5.6-.8z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></button></form>',
		esc_url( admin_url( 'admin-post.php' ) ),
		esc_url( admin_url( 'admin-ajax.php' ) ),
		(int) $forum_id,
		wp_nonce_field( 'bopal_pin', '_wpnonce', true, false ),
		$pinned ? 'true' : 'false',
		/* translators: %s: space name */
		esc_attr( sprintf( __( 'Pin %s to your spaces', 'buddy-ol-pal' ), $name ) )
	);
}

/**
 * Pins or unpins a space the member can see; answers JSON to assets/community.js, otherwise goes back to the page.
 */
function bopal_board_toggle_pin() {
	$forum = absint( $_POST['forum'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked next.
	$all   = is_user_logged_in() ? bopal_board_spaces() : array( 'spaces' => array(), 'courses' => array() );
	$ok    = check_ajax_referer( 'bopal_pin', '_wpnonce', false ) && in_array( $forum, array_map( fn( $f ) => $f->ID, array_merge( $all['spaces'], $all['courses'] ) ), true );
	if ( $ok ) {
		$pinned = bopal_board_pinned();
		$pinned = in_array( $forum, $pinned, true ) ? array_values( array_diff( $pinned, array( $forum ) ) ) : array_merge( $pinned, array( $forum ) );
		update_user_meta( get_current_user_id(), '_bopal_pinned_spaces', $pinned );
	}
	if ( wp_doing_ajax() ) {
		$ok ? wp_send_json_success( array( 'pinned' => in_array( $forum, bopal_board_pinned(), true ) ) ) : wp_send_json_error( null, 403 );
	}
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : bopal_board_url() );
	exit;
}
add_action( 'admin_post_bopal_pin', 'bopal_board_toggle_pin' );
add_action( 'wp_ajax_bopal_pin', 'bopal_board_toggle_pin' );

/**
 * Whether this is the board's home feed, and not another view at the same address (All spaces, the Library, courses).
 */
function bopal_board_is_home() {
	return bbp_is_forum_archive() && 'board' === bopal_page() && ! bopal_board_is_spaces_page() && ! bopal_library_is_page();
}

// WordPress rebuilds its addresses when one of ours is added or moves: after setup or an update, when the board gets
// another address, and when LifterLMS comes or goes.
add_action(
	'init',
	function () {
		$now = implode( '|', array( BOPAL_VERSION, bbp_get_root_slug(), (int) class_exists( 'LifterLMS' ) ) );
		if ( get_option( 'bopal_addresses' ) !== $now ) {
			update_option( 'bopal_addresses', $now );
			bopal_refresh_addresses();
		}
	},
	99
);

/**
 * The All spaces page: the board home with ?spaces=1.
 */
function bopal_board_spaces_url() {
	return add_query_arg( 'spaces', 1, bopal_board_url() );
}

/**
 * Whether this is the All spaces page.
 */
function bopal_board_is_spaces_page() {
	return bbp_is_forum_archive() && ! empty( $_GET['spaces'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a view switch.
}
