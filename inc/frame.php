<?php
/**
 * The page around the community. With the "app" frame (the default) every community page has its own top bar and none of
 * the theme's styles, so it looks the same whatever theme is active. With the "theme" frame the same pages sit between
 * the theme's header and footer.
 *
 * bbPress and BuddyPress still produce the content themselves (their theme compatibility fills the_content); this only
 * chooses the file around it.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Which kind of community page this request is, or '' for the rest of the site.
 *
 * @return string board (spaces, posts, profiles, members), join (sign up, confirm your email), home (the community as the
 *                site's home page, for visitors), or what an integration adds, such as courses.
 */
function bopal_page() {
	$page = '';
	if ( is_404() ) {
		return '';
	}
	if ( bopal_is_join_page() ) {
		$page = 'join';
	} elseif ( is_bbpress() || is_buddypress() ) {
		$page = 'board';
	} elseif ( bopal_setting( 'home' ) && is_front_page() && ! is_user_logged_in() ) {
		$page = 'home';
	}
	/**
	 * Filters which community page a request is. An integration returns its own name here to use the community's frame.
	 *
	 * @param string $page Page kind.
	 */
	return (string) apply_filters( 'bopal_page', $page );
}

/**
 * Whether this is BuddyPress's Register or Activate page.
 */
function bopal_is_join_page() {
	return bp_is_register_page() || bp_is_activation_page();
}

/**
 * Whether a member is looking at a community page, so the bars show.
 */
function bopal_has_bars() {
	return is_user_logged_in() && in_array( bopal_page(), array( 'board', 'courses' ), true );
}

add_filter(
	'template_include',
	function ( $template ) {
		if ( is_embed() || '' === bopal_page() ) {
			return $template;
		}
		return BOPAL_DIR . '/templates/' . ( 'theme' === bopal_setting( 'frame' ) ? 'frame-theme.php' : 'frame-app.php' );
	},
	PHP_INT_MAX
);

/**
 * The page's content: a template of ours for the visitors' home page and the course pages, otherwise what bbPress or
 * BuddyPress puts in the_content.
 */
function bopal_frame_content() {
	$page = bopal_page();
	if ( in_array( $page, array( 'home', 'courses' ), true ) ) {
		require BOPAL_DIR . "/templates/$page.php";
		return;
	}
	while ( have_posts() ) {
		the_post();
		the_content();
	}
}

add_filter(
	'body_class',
	function ( $classes ) {
		$page = bopal_page();
		if ( '' === $page ) {
			return $classes;
		}
		$classes[] = 'bopal-page';
		$classes[] = 'bopal-page--' . $page;
		$classes[] = 'bopal-frame--' . bopal_setting( 'frame' );
		if ( bopal_has_bars() ) {
			$classes[] = 'bopal-app';
			if ( bbp_is_single_topic() && ! bbp_is_topic_edit() ) {
				$classes[] = 'bopal-app--post';
			}
		}
		return $classes;
	}
);

/* ---------- Styles and scripts ---------- */

// Colors and fonts, for every stylesheet below and for the log-in page.
add_action( 'wp_enqueue_scripts', 'bopal_register_tokens', 1 );
add_action( 'login_enqueue_scripts', 'bopal_register_tokens', 1 );

/**
 * Registers the colors and fonts every other stylesheet builds on.
 */
function bopal_register_tokens() {
	wp_register_style( 'bopal-tokens', BOPAL_URL . 'assets/tokens.css', array(), bopal_asset_version( 'tokens.css' ) );
	wp_add_inline_style( 'bopal-tokens', bopal_color_css() );
	wp_register_style( 'bopal-community', BOPAL_URL . 'assets/community.css', array( 'bopal-tokens' ), bopal_asset_version( 'community.css' ) );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( '' === bopal_page() ) {
			return;
		}
		wp_enqueue_style( 'bopal-community' );
		wp_dequeue_style( 'bbp-default' ); // Our templates cover every board page.
		if ( bopal_is_join_page() || bp_is_members_directory() ) {
			wp_dequeue_style( 'bp-nouveau' ); // So do these; its rules for forms and cards would win over ours.
		}
		if ( is_user_logged_in() ) {
			wp_enqueue_script( 'bopal-community', BOPAL_URL . 'assets/community.js', array(), bopal_asset_version( 'community.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
	},
	20
);

// In the app frame the theme's styles stay out: they are written for the theme's own markup. The site's color and font
// presets stay, since posts and lessons can use them.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( '' === bopal_page() || 'app' !== bopal_setting( 'frame' ) ) {
			return;
		}
		$themes = array_unique( array( get_template_directory_uri(), get_stylesheet_directory_uri() ) );
		foreach ( wp_styles()->queue as $handle ) {
			$src = (string) ( wp_styles()->registered[ $handle ]->src ?? '' );
			foreach ( $themes as $theme ) {
				if ( str_starts_with( $src, $theme . '/' ) ) {
					wp_dequeue_style( $handle );
				}
			}
		}
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_add_inline_style( 'bopal-tokens', wp_get_global_stylesheet( array( 'variables', 'presets' ) ) );
	},
	PHP_INT_MAX
);

/* ---------- The bars ---------- */

/**
 * The community's logo: the one chosen in the settings, the site icon, or the first letter of its name.
 *
 * @param int $size Pixels.
 */
function bopal_logo( $size = 32 ) {
	$id  = (int) bopal_setting( 'logo' );
	$src = $id ? (string) wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	$src = $src ? $src : (string) get_site_icon_url( 2 * $size );
	return $src
		? sprintf( '<img class="bopal-logo" src="%1$s" alt="" width="%2$d" height="%2$d">', esc_url( $src ), (int) $size )
		: sprintf( '<span class="bopal-logo bopal-logo--letter" style="--size:%1$dpx" aria-hidden="true">%2$s</span>', (int) $size, esc_html( mb_strtoupper( mb_substr( bopal_name(), 0, 1 ) ) ) );
}

add_action(
	'wp_footer',
	function () {
		if ( bopal_has_bars() ) {
			bbp_get_template_part( 'bopal', 'tabbar' );
		}
	},
	5
);

/* ---------- The community as the home page ---------- */

// Members go straight to the community. Visitors see templates/home.php at the same address.
add_action(
	'template_redirect',
	function () {
		if ( bopal_setting( 'home' ) && is_front_page() && is_user_logged_in() && ! is_customize_preview() && ! is_preview() ) {
			nocache_headers();
			wp_safe_redirect( bopal_board_url() );
			exit;
		}
	},
	1
);
