<?php
/**
 * Library: members-only posts and pages. "Who can see this?" in the editor's sidebar sets a post or page to Members (anyone
 * with an account) or, when there is a paid level, to that level; it then shows in the community's Library.
 *
 * - Everyone may see a locked item's title, featured image and handwritten excerpt. Its content is replaced wherever
 *   WordPress prints it (page, listings, feeds, REST API, embeds), its comments are left out, and searches skip it, since a
 *   match on a hidden word would give the word away.
 * - Files in the Media Library stay reachable by their own address.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

const BOPAL_LIBRARY_PER_PAGE = 24;

/**
 * The levels, as in the post meta _bopal_access.
 *
 * @return array<string, string>
 */
function bopal_library_levels() {
	return array(
		'free' => __( 'Members', 'buddy-ol-pal' ),
		'paid' => (string) bopal_setting( 'paid_label' ),
	);
}

/**
 * What a Library item can be, as in the post meta _bopal_library_type: singular and plural labels.
 *
 * @return array<string, array{0:string, 1:string}>
 */
function bopal_library_types() {
	return array(
		'article'   => array( __( 'Article', 'buddy-ol-pal' ), __( 'Articles', 'buddy-ol-pal' ) ),
		'recording' => array( __( 'Recording', 'buddy-ol-pal' ), __( 'Recordings', 'buddy-ol-pal' ) ),
		'download'  => array( __( 'Download', 'buddy-ol-pal' ), __( 'Downloads', 'buddy-ol-pal' ) ),
	);
}

/**
 * A post's level: free, paid, or '' when it's public. While the paid level is switched off, its items open to all members.
 *
 * @param int $post_id Post or page.
 */
function bopal_library_access( $post_id ) {
	$level = (string) get_post_meta( $post_id, '_bopal_access', true );
	if ( ! isset( bopal_library_levels()[ $level ] ) ) {
		return '';
	}
	return bopal_setting( 'paid' ) ? $level : 'free';
}

/**
 * Whether a member may read a level. Staff read everything.
 *
 * @param string   $level   free or paid.
 * @param int|null $user_id Member; the current one by default.
 */
function bopal_library_can( $level, $user_id = null ) {
	$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
	return $user_id && ( 'free' === $level || bopal_is_paid( $user_id ) || bopal_is_staff( $user_id ) );
}

/**
 * Whether a post is locked for the current visitor.
 *
 * @param int $post_id Post or page.
 */
function bopal_library_locked( $post_id ) {
	$level = bopal_library_access( $post_id );
	return $level && ! bopal_library_can( $level );
}

/**
 * Where a member gets the paid level, or '' when it isn't sold on this site.
 */
function bopal_upgrade_url() {
	/**
	 * Filters where members get the paid level.
	 *
	 * @param string $url Address; empty when there is none.
	 */
	return bopal_setting( 'paid' ) ? (string) apply_filters( 'bopal_upgrade_url', '' ) : '';
}

/* ---------- Locking ---------- */

/**
 * The part of a database query that lists the posts locked for the current visitor, or '' when nothing is.
 */
function bopal_library_locked_sql() {
	global $wpdb;
	$levels = array_filter( array_keys( bopal_library_levels() ), fn( $level ) => ! bopal_library_can( bopal_setting( 'paid' ) ? $level : 'free' ) );
	return $levels
		? "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_bopal_access' AND meta_value IN ('" . implode( "','", array_map( 'esc_sql', $levels ) ) . "')"
		: '';
}

// Searches skip locked items, on the site and in the REST API.
add_filter(
	'posts_where',
	function ( $where, $query ) {
		$locked = '' !== (string) $query->get( 's' ) ? bopal_library_locked_sql() : '';
		return $locked ? $where . " AND {$GLOBALS['wpdb']->posts}.ID NOT IN ($locked)" : $where;
	},
	10,
	2
);

// Comments on a locked item stay out of its page, comment feeds, "Latest comments" and the REST API. The cache domain keeps
// what one visitor may see out of the list another one gets.
add_action(
	'pre_get_comments',
	function ( $query ) {
		$locked = bopal_library_locked_sql();
		if ( $locked ) {
			$query->query_vars['cache_domain'] .= '-bopal-' . md5( $locked );
		}
	}
);
add_filter(
	'comments_clauses',
	function ( $clauses ) {
		$locked = bopal_library_locked_sql();
		if ( $locked ) {
			$clauses['where'] .= ( $clauses['where'] ? ' AND ' : '' ) . "{$GLOBALS['wpdb']->comments}.comment_post_ID NOT IN ($locked)";
		}
		return $clauses;
	}
);
add_filter(
	'comment_feed_where',
	function ( $where ) {
		$locked = bopal_library_locked_sql();
		return $locked ? $where . " AND comment_post_ID NOT IN ($locked)" : $where;
	}
);
add_filter( 'comments_open', fn( $open, $post_id ) => $open && ! bopal_library_locked( (int) $post_id ), 10, 2 );
add_filter( 'get_comments_number', fn( $count, $post_id ) => bopal_library_locked( (int) $post_id ) ? 0 : $count, 10, 2 );
add_filter(
	'rest_prepare_comment',
	fn( $response, $comment ) => bopal_library_locked( (int) $comment->comment_post_ID ) ? new WP_Error( 'rest_cannot_read', __( 'Sorry, this is for members.', 'buddy-ol-pal' ), array( 'status' => rest_authorization_required_code() ) ) : $response,
	10,
	2
);

// Audio and video attached to a post travel in its feed entry.
foreach ( array( 'rss_enclosure', 'atom_enclosure' ) as $bopal_filter ) {
	add_filter( $bopal_filter, fn( $tag ) => bopal_library_locked( (int) get_the_ID() ) ? '' : $tag );
}

// The Latest Posts block, set to show full posts, prints their content without the_content. It does hold back posts with a
// password, so while it runs a locked item counts as one, with our sentence instead of the one about a password.
add_filter(
	'pre_render_block',
	function ( $html, $block ) {
		if ( 'core/latest-posts' === $block['blockName'] && null === $html ) {
			bopal_library_in_latest_posts( 1 );
		}
		return $html;
	},
	PHP_INT_MAX,
	2
);
add_filter(
	'render_block_core/latest-posts',
	function ( $html ) {
		bopal_library_in_latest_posts( -1 );
		return $html;
	}
);
add_filter( 'post_password_required', fn( $required, $post ) => $required || ( $post && bopal_library_in_latest_posts() && bopal_library_locked( $post->ID ) ), 10, 2 );
add_filter( 'gettext_default', fn( $translation, $text ) => 'This content is password protected.' === $text && bopal_library_in_latest_posts() && bopal_library_locked( (int) get_the_ID() ) ? esc_html( bopal_library_sentence( get_the_ID() ) ) : $translation, 10, 2 );

/**
 * How many Latest Posts blocks are being printed, one inside another.
 *
 * @param int $change 1 when one starts, -1 when it ends.
 */
function bopal_library_in_latest_posts( $change = 0 ) {
	static $depth = 0;
	$depth       += $change;
	return $depth;
}

/**
 * One sentence in place of a locked item's content, where the whole card doesn't fit (listings, feeds, the REST API).
 *
 * @param int $post_id Post or page.
 */
function bopal_library_sentence( $post_id ) {
	return 'paid' === bopal_library_access( $post_id )
		/* translators: 1: name of the paid level, such as Supporter, 2: community name */
		? sprintf( __( 'For %1$s members of %2$s.', 'buddy-ol-pal' ), bopal_setting( 'paid_label' ), bopal_name() )
		/* translators: %s: community name */
		: sprintf( __( 'For members of %s.', 'buddy-ol-pal' ), bopal_name() );
}

// The handwritten excerpt is the public introduction; an automatic one is made from the content, so it never shows.
add_filter(
	'get_the_excerpt',
	function ( $excerpt, $post ) {
		if ( ! $post instanceof WP_Post || ! bopal_library_locked( $post->ID ) ) {
			return $excerpt;
		}
		$intro = trim( $post->post_excerpt );
		return '' !== $intro ? $intro : bopal_library_sentence( $post->ID );
	},
	PHP_INT_MAX,
	2
);

/* ---------- Editor: "Who can see this?" ---------- */

add_action(
	'init',
	function () {
		add_post_type_support( 'page', 'excerpt' ); // A locked page's introduction; WordPress offers excerpts on posts only.
		foreach ( array( '_bopal_access' => array_keys( bopal_library_levels() ), '_bopal_library_type' => array_keys( bopal_library_types() ) ) as $key => $values ) {
			foreach ( array( 'post', 'page' ) as $type ) {
				register_post_meta(
					$type,
					$key,
					array(
						'type'              => 'string',
						'single'            => true,
						'default'           => '',
						'show_in_rest'      => true, // Saved with the post itself, so it's never public for a moment first.
						'sanitize_callback' => fn( $value ) => in_array( $value, $values, true ) ? $value : '',
						'auth_callback'     => fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
					)
				);
			}
		}
	}
);

add_action(
	'enqueue_block_editor_assets',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}
		wp_enqueue_script( 'bopal-library-editor', BOPAL_URL . 'assets/library-editor.js', array( 'wp-plugins', 'wp-editor', 'wp-components', 'wp-element', 'wp-data', 'wp-i18n' ), bopal_asset_version( 'library-editor.js' ), true );
		wp_set_script_translations( 'bopal-library-editor', 'buddy-ol-pal' );
		wp_add_inline_script( 'bopal-library-editor', 'window.bopalLibrary = ' . wp_json_encode( array( 'paid' => bopal_setting( 'paid' ) ? bopal_setting( 'paid_label' ) : '' ) ) . ';', 'before' );
	}
);

/* ---------- Where the content would be ---------- */

/**
 * The card in place of a locked post: what it is, and how to open it.
 *
 * @param int $post_id Post or page.
 */
function bopal_library_card( $post_id ) {
	$url    = get_permalink( $post_id );
	$member = is_user_logged_in();
	$paid   = 'paid' === bopal_library_access( $post_id );
	$label  = (string) bopal_setting( 'paid_label' );
	$price  = (string) bopal_setting( 'paid_price' );
	$to     = $paid ? bopal_upgrade_url() : '';
	$button = '';
	if ( $to ) {
		/* translators: %s: name of the paid level, such as Supporter */
		$button = array( $to, sprintf( __( 'Get %s access', 'buddy-ol-pal' ), $label ) );
	} elseif ( ! $member && bopal_join_url() ) {
		$button = array( bopal_join_url(), __( 'Join the community', 'buddy-ol-pal' ) );
	} elseif ( ! $member ) {
		$button = array( bopal_login_url( $url ), __( 'Log in', 'buddy-ol-pal' ) );
	}
	if ( $paid ) {
		/* translators: 1: name of the paid level, 2: community name */
		$text = sprintf( __( '%1$s members of %2$s open everything in the Library.', 'buddy-ol-pal' ), $label, bopal_name() ) . ( '' !== $price ? ' ' . $price . '.' : '' );
	} else {
		/* translators: %s: community name */
		$text = sprintf( __( 'Members of %s can read it in full, along with the rest of the community.', 'buddy-ol-pal' ), bopal_name() );
	}
	return sprintf(
		'<aside class="bopal-locked"><span class="bopal-locked__icon">%1$s</span><p class="bopal-locked__title">%2$s</p><p>%3$s</p>%4$s%5$s</aside>',
		bopal_library_lock_icon( 22 ),
		/* translators: %s: name of the paid level */
		$paid ? esc_html( sprintf( __( 'This one is for %s members', 'buddy-ol-pal' ), $label ) ) : esc_html__( 'This one is for members', 'buddy-ol-pal' ),
		esc_html( $text ),
		$button ? sprintf( '<p><a class="bopal-locked__button" href="%1$s">%2$s</a></p>', esc_url( $button[0] ), esc_html( $button[1] ) ) : '',
		! $member && $button && bopal_login_url( $url ) !== $button[0] ? sprintf( '<p class="bopal-locked__login">%1$s <a href="%2$s">%3$s</a></p>', esc_html__( 'Already a member?', 'buddy-ol-pal' ), esc_url( bopal_login_url( $url ) ), esc_html__( 'Log in', 'buddy-ol-pal' ) ) : ''
	);
}

/**
 * A small padlock.
 *
 * @param int $size Pixels.
 */
function bopal_library_lock_icon( $size = 14 ) {
	return sprintf( '<svg viewBox="0 0 20 20" width="%1$d" height="%1$d" aria-hidden="true"><path d="M6.5 9V6.5a3.5 3.5 0 0 1 7 0V9M5 9h10v8H5z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/></svg>', (int) $size );
}

// Last, after every other plugin has had the content. On the item's own page: its introduction and the card, or, for members
// who may read it, the way back to the Library.
add_filter(
	'the_content',
	function ( $content ) {
		$id = (int) get_the_ID();
		if ( ! $id || ! bopal_library_access( $id ) ) {
			return $content;
		}
		$page = is_singular( array( 'post', 'page' ) ) && get_queried_object_id() === $id && ! doing_filter( 'get_the_excerpt' );
		if ( bopal_library_locked( $id ) ) {
			if ( ! $page ) {
				return '<p>' . esc_html( bopal_library_sentence( $id ) ) . '</p>';
			}
			$intro   = trim( (string) get_post( $id )->post_excerpt );
			$content = ( '' !== $intro ? '<p>' . esc_html( $intro ) . '</p>' : '' ) . bopal_library_card( $id );
		}
		return $page && is_user_logged_in()
			? sprintf( '<p class="bopal-library-back"><a href="%1$s"><span class="bopal-arrow" aria-hidden="true">←</span> %2$s</a> <span>%3$s</span></p>', esc_url( bopal_library_url() ), esc_html__( 'Library', 'buddy-ol-pal' ), esc_html( bopal_library_levels()[ bopal_library_access( $id ) ] ) ) . $content
			: $content;
	},
	PHP_INT_MAX
);

add_action(
	'template_redirect',
	function () {
		if ( is_user_logged_in() && is_singular( array( 'post', 'page' ) ) && bopal_library_access( get_queried_object_id() ) ) {
			nocache_headers(); // Depends on the member's level.
		}
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_singular( array( 'post', 'page' ) ) && bopal_library_access( get_queried_object_id() ) ) {
			wp_enqueue_style( 'bopal-library', BOPAL_URL . 'assets/library.css', array( 'bopal-tokens' ), bopal_asset_version( 'library.css' ) );
		}
	}
);

/* ---------- The Library page, inside the community ---------- */

/**
 * The Library's address.
 *
 * @param string $type Only this type of item.
 */
function bopal_library_url( $type = '' ) {
	$url = get_option( 'permalink_structure' ) ? trailingslashit( bopal_board_url() ) . 'library/' : add_query_arg( 'bopal_library', 1, bopal_board_url() );
	return $type ? add_query_arg( 'type', $type, $url ) : $url;
}

/**
 * Whether this is the Library page.
 */
function bopal_library_is_page() {
	return bbp_is_forum_archive() && get_query_var( 'bopal_library' );
}

// It's a view of the board home, so the board's login check, layout and app bars apply (inc/board.php, inc/frame.php).
add_filter( 'query_vars', fn( $vars ) => array_merge( $vars, array( 'bopal_library' ) ) );
add_action( 'init', fn() => add_rewrite_rule( '^' . preg_quote( bbp_get_root_slug(), '#' ) . '/library/?$', 'index.php?post_type=' . bbp_get_forum_post_type() . '&bopal_library=1', 'top' ), 30 );
add_filter( 'document_title_parts', fn( $parts ) => bopal_library_is_page() ? array_merge( $parts, array( 'title' => __( 'Library', 'buddy-ol-pal' ) ) ) : $parts, 99 );

/**
 * Library items, newest first. Locked ones are included; the templates mark them.
 *
 * @param array $args Extra WP_Query arguments, and bopal_type for one type of item.
 * @return WP_Query
 */
function bopal_library_query( $args = array() ) {
	$meta = array( array( 'key' => '_bopal_access', 'value' => array_keys( bopal_library_levels() ), 'compare' => 'IN' ) );
	$type = $args['bopal_type'] ?? '';
	if ( 'article' === $type ) { // Also what an item without a type is.
		$others = array_diff( array_keys( bopal_library_types() ), array( 'article' ) );
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => '_bopal_library_type', 'value' => $others, 'compare' => 'NOT IN' ),
			array( 'key' => '_bopal_library_type', 'compare' => 'NOT EXISTS' ),
		);
	} elseif ( $type ) {
		$meta[] = array( 'key' => '_bopal_library_type', 'value' => $type );
	}
	unset( $args['bopal_type'] );
	return new WP_Query( $args + array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'posts_per_page' => BOPAL_LIBRARY_PER_PAGE, 'ignore_sticky_posts' => true, 'meta_query' => $meta ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- a short list.
}

/**
 * An item's type label, such as Recording.
 *
 * @param int $post_id Post or page.
 */
function bopal_library_type_label( $post_id ) {
	$types = bopal_library_types();
	$type  = (string) get_post_meta( $post_id, '_bopal_library_type', true );
	return $types[ isset( $types[ $type ] ) ? $type : 'article' ][0];
}
