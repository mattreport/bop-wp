<?php
/**
 * Member accounts: staying on the front end, private usernames, and the account menu.
 *
 * - People who can't edit posts are sent to the community after logging in and when they open wp-admin, and don't get the
 *   admin toolbar. Staff (anyone with edit_posts) keep WordPress's normal behavior. admin-ajax.php and admin-post.php stay
 *   open to members, since plugins use them on the front end.
 * - A username is never an email address, and members have no public author page.
 * - The log-in page is WordPress's own (wp-login.php), in the community's colors.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a URL is a front-end page on this site (not wp-admin or wp-login.php).
 *
 * @param string $url URL or path.
 * @return string The validated URL, or '' when it's off-site or not a front-end page.
 */
function bopal_front_end_url( $url ) {
	$url = $url ? wp_validate_redirect( $url, '' ) : '';
	if ( ! $url ) {
		return '';
	}
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	$admin = (string) wp_parse_url( admin_url(), PHP_URL_PATH );
	return str_starts_with( trailingslashit( $path ), $admin ) || str_contains( $path, 'wp-login.php' ) ? '' : $url;
}

/**
 * Where a member goes after logging in: the page they asked to come back to when it's a front-end page here,
 * otherwise the community.
 *
 * @param string $requested Requested redirect.
 * @return string
 */
function bopal_member_login_redirect( $requested ) {
	$to = bopal_front_end_url( (string) $requested );
	return $to ? $to : bopal_board_url();
}

// wp-login.php: WordPress defaults redirect_to to wp-admin, and bbPress fills the form's redirect_to with the home page,
// so a home-page request there means none was made (new members logging in from the set-password screen).
add_filter(
	'login_redirect',
	function ( $redirect_to, $requested, $user ) {
		if ( untrailingslashit( (string) $requested ) === untrailingslashit( home_url() ) ) {
			$requested = '';
		}
		return $user instanceof WP_User && ! bopal_is_staff( $user ) ? bopal_member_login_redirect( $requested ) : $redirect_to;
	},
	99,
	3
);

// Opening wp-admin directly.
add_action(
	'admin_init',
	function () {
		global $pagenow;
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || in_array( $pagenow, array( 'admin-ajax.php', 'admin-post.php' ), true ) ) {
			return;
		}
		if ( is_user_logged_in() && ! bopal_is_staff() ) {
			wp_safe_redirect( bopal_board_url() );
			exit;
		}
	},
	1
);

add_filter( 'show_admin_bar', fn( $show ) => is_user_logged_in() && ! bopal_is_staff() ? false : $show );

/* ---------- Usernames are never email addresses ---------- */

/*
 * WordPress puts a username in public addresses (/author/…) and BuddyPress shows it as the member's @handle, so an email
 * as username gives the email away. New accounts get a username made from the name they show; members log in with their
 * email either way. This runs as the account is created, so it covers every way in: signup, a form, a course checkout, an import and wp-admin.
 */

/**
 * A free username made from a name: priya, then priya-2. Without a usable name: member- and a random ending.
 *
 * @param string $name Name; ignored when it's an email address.
 */
function bopal_username_from_name( $name ) {
	$dash    = is_multisite() ? '' : '-'; // A network allows only letters and digits.
	$base    = is_email( $name ) ? '' : trim( substr( sanitize_title( sanitize_user( remove_accents( $name ), true ) ), 0, 40 ), '-' );
	$base    = str_replace( array( '-', '_' ), $dash, $base );
	$illegal = array_map( 'strtolower', array_merge( (array) apply_filters( 'illegal_user_logins', array() ), (array) get_site_option( 'illegal_names', array() ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- core filter.
	if ( ! preg_match( '/[a-z]/', $base ) ) { // Empty, only digits, or a script without Latin letters.
		$base = 'member' . $dash . strtolower( wp_generate_password( 6, false ) );
	} elseif ( strlen( $base ) < 4 ) { // BuddyPress's shortest username.
		$base .= $dash . wp_rand( 100, 999 );
	}
	$username = $base;
	$taken    = function ( $username ) use ( $illegal ) {
		$taken = username_exists( $username ) || get_user_by( 'slug', $username ) || in_array( $username, $illegal, true );
		/**
		 * Filters whether a username is taken, for signups that aren't accounts yet.
		 *
		 * @param bool   $taken    Whether it is.
		 * @param string $username Username.
		 */
		return apply_filters( 'bopal_username_taken', $taken, $username );
	};
	$n        = 2;
	while ( $taken( $username ) ) {
		$username = $base . $dash . ( $n++ );
	}
	return $username;
}

/**
 * Remembers the name on a signup, for plugins that create the account before they save any name.
 *
 * @param string      $email Email.
 * @param string|null $name  Name to remember, or null to read it.
 */
function bopal_signup_name( $email, $name = null ) {
	static $names = array();
	if ( null !== $name ) {
		$names[ strtolower( $email ) ] = $name;
	}
	return $names[ strtolower( $email ) ] ?? '';
}

add_filter(
	'wp_pre_insert_user_data',
	function ( $data, $update ) {
		if ( $update || ! is_email( $data['user_login'] ?? '' ) ) {
			return $data;
		}
		$email = $data['user_login'];
		$name  = is_email( $data['display_name'] ) ? bopal_signup_name( $email ) : $data['display_name'];

		$data['user_login']    = bopal_username_from_name( $name );
		$data['user_nicename'] = $data['user_login'];
		if ( is_email( $data['display_name'] ) ) {
			$data['display_name'] = $name && ! is_email( $name ) ? $name : $data['user_login'];
		}
		return $data;
	},
	10,
	2
);

// WordPress copies the username it was given into the nickname.
add_filter(
	'insert_user_meta',
	function ( $meta, $user, $update ) {
		if ( ! $update && is_email( $meta['nickname'] ?? '' ) ) {
			$meta['nickname'] = $user->display_name;
		}
		return $meta;
	},
	10,
	3
);

// Accounts from before this plugin: a new public address and @handle, once, 200 per page load. Their username itself can stay
// an email, since it no longer shows anywhere, and they may be logging in with it.
add_action(
	'init',
	function () {
		$after = get_option( 'bopal_username_cleanup', 0 );
		if ( 'done' === $after ) {
			return;
		}
		global $wpdb;
		$users = $wpdb->get_results( $wpdb->prepare( "SELECT ID, user_login, user_email, user_nicename, display_name FROM {$wpdb->users} WHERE ID > %d ORDER BY ID LIMIT 200", $after ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- runs once.
		update_option( 'bopal_username_cleanup', $users ? (int) end( $users )->ID : 'done' );
		foreach ( $users as $user ) {
			$slugs = array_map( fn( $s ) => sanitize_title( mb_substr( sanitize_user( $s, true ), 0, 50 ) ), array_filter( array( $user->user_login, $user->user_email ), 'is_email' ) );
			$new   = array();
			if ( in_array( preg_replace( '/-\d+$/', '', $user->user_nicename ), $slugs, true ) || in_array( $user->user_nicename, $slugs, true ) ) {
				$name                 = is_email( $user->display_name ) ? (string) get_user_meta( $user->ID, 'first_name', true ) : $user->display_name;
				$new['user_nicename'] = bopal_username_from_name( $name );
				update_user_meta( $user->ID, 'bopal_old_nicename', $user->user_nicename );
			}
			if ( is_email( $user->display_name ) ) {
				$first               = (string) get_user_meta( $user->ID, 'first_name', true );
				$new['display_name'] = $first && ! is_email( $first ) ? $first : ( $new['user_nicename'] ?? $user->user_nicename );
			}
			if ( $new ) {
				$wpdb->update( $wpdb->users, $new, array( 'ID' => $user->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_user_cache( $user->ID );
			}
			if ( is_email( get_user_meta( $user->ID, 'nickname', true ) ) ) {
				update_user_meta( $user->ID, 'nickname', $new['display_name'] ?? $user->display_name );
			}
		}
	},
	30
);

// Writers' old author pages, which search engines may know, lead to the new address.
add_action(
	'template_redirect',
	function () {
		$old = is_404() ? (string) ( $GLOBALS['wp']->query_vars['author_name'] ?? '' ) : '';
		if ( '' === $old ) {
			return;
		}
		$ids = get_users( array( 'meta_key' => 'bopal_old_nicename', 'meta_value' => $old, 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- only on a missing author page.
		if ( $ids && count_user_posts( (int) $ids[0], 'post', true ) ) {
			wp_safe_redirect( get_author_posts_url( (int) $ids[0] ), 301 );
			exit;
		}
	}
);

/* ---------- Members have no public author page ---------- */

/**
 * The kinds of content that carry a public byline: every public type except the community's own.
 *
 * @return string[]
 */
function bopal_byline_types() {
	$private = array( 'attachment', bbp_get_forum_post_type(), bbp_get_topic_post_type(), bbp_get_reply_post_type() );
	return array_values( array_diff( get_post_types( array( 'public' => true ) ), $private ) );
}

/**
 * Whether someone has published work on the site, so their author page is a real byline.
 *
 * @param int $user_id User.
 */
function bopal_is_published_author( $user_id ) {
	return $user_id && count_user_posts( $user_id, bopal_byline_types(), true ) > 0;
}

// Everyone else's /author/ address (and ?author=ID, its feed) is "not found". Before redirect_canonical (10), which would
// answer ?author=ID with the member's address.
add_action(
	'template_redirect',
	function () {
		global $wp_query;
		if ( ! is_author() || bopal_is_published_author( (int) get_queried_object_id() ) ) {
			return;
		}
		$wp_query->set_404();
		$wp_query->is_feed           = false;
		$wp_query->queried_object    = null; // Keeps the member's name out of the page's title and body class.
		$wp_query->queried_object_id = 0;
		$wp_query->set( 'author', '' );
		$wp_query->set( 'author_name', '' );
		status_header( 404 );
		nocache_headers();
	},
	1
);

// The same for WordPress's public user list and its sitemap of authors.
$bopal_published_authors = function ( $args ) {
	return array_merge( $args, array( 'has_published_posts' => bopal_byline_types() ) );
};
add_filter( 'rest_user_query', fn( $args ) => current_user_can( 'list_users' ) ? $args : $bopal_published_authors( $args ) );
add_filter( 'wp_sitemaps_users_query_args', $bopal_published_authors );
add_filter(
	'rest_prepare_user',
	function ( $response, $user ) {
		$allowed = current_user_can( 'list_users' ) || get_current_user_id() === (int) $user->ID || bopal_is_published_author( $user->ID );
		return $allowed ? $response : new WP_Error( 'rest_user_invalid_id', __( 'Invalid user ID.', 'buddy-ol-pal' ), array( 'status' => 404 ) );
	},
	10,
	2
);

/* ---------- The account menu ---------- */

/**
 * The account menu's items: the community, the member's profile and inbox, what integrations add, then Log out.
 *
 * @return array<int, array{key:string, title:string, url:string, current:bool}>
 */
function bopal_account_menu_items() {
	$user  = get_current_user_id();
	$items = array(
		array( 'key' => 'community', 'title' => __( 'Community', 'buddy-ol-pal' ), 'url' => bopal_board_url(), 'current' => bopal_board_is_home() ),
		array( 'key' => 'profile', 'title' => __( 'Your profile', 'buddy-ol-pal' ), 'url' => bopal_profile_url( $user ), 'current' => bp_is_my_profile() && bp_is_user_profile() && ! bp_is_user_profile_edit() ),
		array( 'key' => 'edit', 'title' => __( 'Edit profile', 'buddy-ol-pal' ), 'url' => bopal_account_url(), 'current' => bp_is_my_profile() && bp_is_user_profile_edit() ),
	);
	foreach ( array( 'notifications' => __( 'Notifications', 'buddy-ol-pal' ), 'messages' => __( 'Messages', 'buddy-ol-pal' ) ) as $component => $title ) {
		if ( bp_is_active( $component ) ) {
			$unread  = 'messages' === $component ? bopal_board_unread_messages() : bopal_board_unread_count();
			$items[] = array(
				'key'     => $component,
				'title'   => $unread ? sprintf( '%1$s (%2$d)', $title, $unread ) : $title,
				'url'     => bopal_member_url( $component ),
				'current' => bp_is_my_profile() && bp_is_current_component( $component ),
			);
		}
	}
	/**
	 * Filters the account menu, before "Visit the site", "Dashboard" and "Log out" are added.
	 *
	 * @param array $items Items: key, title, url, current.
	 */
	$items = (array) apply_filters( 'bopal_account_menu_items', $items );
	if ( 'app' === bopal_setting( 'frame' ) && ! bopal_setting( 'home' ) ) {
		$items[] = array( 'key' => 'site', 'title' => __( 'Visit the site', 'buddy-ol-pal' ), 'url' => home_url( '/' ), 'current' => false );
	}
	if ( current_user_can( 'manage_options' ) ) {
		$items[] = array( 'key' => 'settings', 'title' => __( 'Community settings', 'buddy-ol-pal' ), 'url' => admin_url( 'admin.php?page=buddy-ol-pal' ), 'current' => false );
	} elseif ( bopal_is_staff() ) {
		$items[] = array( 'key' => 'admin', 'title' => __( 'WordPress dashboard', 'buddy-ol-pal' ), 'url' => admin_url(), 'current' => false );
	}
	$items[] = array( 'key' => 'signout', 'title' => __( 'Log out', 'buddy-ol-pal' ), 'url' => wp_logout_url( home_url( '/' ) ), 'current' => false );
	return $items;
}

/**
 * The account area: "Log in" for visitors, otherwise the member's photo, which opens the account menu.
 *
 * @param string $wrapper Attributes for the outer element (class etc.), already escaped.
 */
function bopal_account_markup( $wrapper ) {
	if ( ! is_user_logged_in() ) {
		return sprintf( '<div %1$s><a class="bopal-account__login" href="%2$s">%3$s</a></div>', $wrapper, esc_url( bopal_login_url( bopal_current_page_url() ) ), esc_html__( 'Log in', 'buddy-ol-pal' ) );
	}
	$user = wp_get_current_user();
	$id   = wp_unique_id( 'bopal-account-' );
	$rows = '';
	foreach ( bopal_account_menu_items() as $item ) {
		$rows .= ( 'signout' === $item['key'] ? '<li role="separator" class="bopal-account__sep"></li>' : '' ) . sprintf(
			'<li role="none"><a role="menuitem" tabindex="-1" class="bopal-account__item is-%1$s" href="%2$s"%3$s>%4$s</a></li>',
			esc_attr( sanitize_html_class( $item['key'] ) ),
			esc_url( $item['url'] ),
			$item['current'] ? ' aria-current="page"' : '',
			esc_html( $item['title'] )
		);
	}
	wp_enqueue_style( 'bopal-account' );
	wp_enqueue_script( 'bopal-account-menu', BOPAL_URL . 'assets/account-menu.js', array(), bopal_asset_version( 'account-menu.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	return sprintf(
		'<div %1$s><button type="button" class="bopal-account__button" id="%2$s-button" aria-haspopup="menu" aria-expanded="false" aria-controls="%2$s-menu">%3$s<span class="screen-reader-text">%4$s</span></button>'
		. '<div class="bopal-account__panel" hidden><p class="bopal-account__who"><strong>%5$s</strong><span>%6$s</span></p><ul role="menu" id="%2$s-menu" aria-labelledby="%2$s-button" class="bopal-account__menu">%7$s</ul></div></div>',
		$wrapper,
		esc_attr( $id ),
		bopal_board_avatar( $user->ID, 36 ),
		/* translators: %s: member name */
		esc_html( sprintf( __( 'Account menu for %s', 'buddy-ol-pal' ), $user->display_name ) ),
		esc_html( $user->display_name ),
		esc_html( $user->user_email ),
		$rows
	);
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( bopal_has_bars() ) {
			wp_enqueue_style( 'bopal-account' );
		}
	},
	5
);

// The same menu as a block, for the header of a theme that stays around the community.
add_action(
	'init',
	function () {
		wp_register_style( 'bopal-account', BOPAL_URL . 'assets/account.css', array( 'bopal-tokens' ), bopal_asset_version( 'account.css' ) );
		wp_register_script( 'bopal-account-menu-editor', BOPAL_URL . 'assets/account-menu-editor.js', array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-server-side-render' ), bopal_asset_version( 'account-menu-editor.js' ), true );
		register_block_type(
			'bopal/account-menu',
			array(
				'api_version'           => 3,
				'title'                 => __( 'Community account menu', 'buddy-ol-pal' ),
				'description'           => __( 'A member’s photo with a menu: community, profile, messages and Log out. Visitors see “Log in”.', 'buddy-ol-pal' ),
				'category'              => 'widgets',
				'icon'                  => 'admin-users',
				'keywords'              => array( 'account', 'avatar', 'login', 'member', 'community' ),
				'supports'              => array( 'html' => false ),
				'editor_script_handles' => array( 'bopal-account-menu-editor' ),
				'style_handles'         => array( 'bopal-account' ),
				'render_callback'       => fn() => bopal_account_markup( get_block_wrapper_attributes( array( 'class' => 'bopal-account' ) ) ),
			)
		);
	}
);

/* ---------- The log-in page ---------- */

add_action(
	'login_enqueue_scripts',
	function () {
		wp_enqueue_style( 'bopal-login', BOPAL_URL . 'assets/login.css', array( 'bopal-tokens', 'login' ), bopal_asset_version( 'login.css' ) );
		$logo = (int) bopal_setting( 'logo' ) ? wp_get_attachment_image_url( (int) bopal_setting( 'logo' ), 'thumbnail' ) : get_site_icon_url( 160 );
		if ( $logo ) {
			wp_add_inline_style( 'bopal-login', '.login h1 a{padding-top:84px;background-image:url("' . esc_url( $logo ) . '")}' );
		}
	}
);
add_filter( 'login_headerurl', fn() => home_url( '/' ) );
add_filter( 'login_headertext', 'bopal_name' );
add_action(
	'login_footer',
	function () {
		// WordPress prints its own "Register" link while anyone can sign up; a Join form needs one from us.
		if ( 'form' === bopal_setting( 'join' ) && bopal_join_url() ) {
			printf( '<p class="bopal-login-join">%1$s <a href="%2$s">%3$s</a></p>', esc_html__( 'New here?', 'buddy-ol-pal' ), esc_url( bopal_join_url() ), esc_html__( 'Join the community', 'buddy-ol-pal' ) );
		}
	}
);
