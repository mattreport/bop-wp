<?php
/**
 * Settings, addresses and small checks shared by the admin screens and the community.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every setting with its default. Stored together in the option "bopal_settings".
 *
 * @return array<string, mixed>
 */
function bopal_defaults() {
	return array(
		'name'             => '',              // Community name; the site title when empty.
		'tagline'          => '',
		'rules'            => "Be generous. Everyone here was new once.\nShare what you know, not a pitch.\nWhat’s said here stays among members.",
		'logo'             => 0,               // Attachment ID; the site icon when empty.
		'dark'             => '#0a1a2f',       // Text and the selected space.
		'link'             => '#0047ed',       // Links and progress.
		'accent'           => '#ff6a3d',       // Buttons and unread dots.
		'frame'            => 'app',           // app: the community's own top bar. theme: the theme's header and footer.
		'home'             => 0,               // The community is the site's home page.
		'join'             => 'closed',        // open: anyone can sign up. form: a Gravity Forms form. closed: added by an admin.
		'form_id'          => 0,
		'paid'             => 0,               // Whether there is a paid level next to plain members.
		'paid_label'       => 'Supporter',
		'paid_price'       => '',              // Text, such as "$79 a year".
		'paid_period'      => 'year',          // How long one Gravity Forms payment lasts: month or year.
		'paid_memberships' => array(),         // LifterLMS memberships that count as the paid level.
		'erase'            => 0,               // Deleting the plugin also deletes what uninstall.php otherwise keeps.
	);
}

/**
 * One setting, or all of them.
 *
 * @param string $key Setting; empty for all.
 * @return mixed
 */
function bopal_setting( $key = '' ) {
	$all = array_merge( bopal_defaults(), (array) get_option( 'bopal_settings', array() ) );
	return '' === $key ? $all : ( $all[ $key ] ?? null );
}

/**
 * Checks and cleans settings from a form. Only the keys in $input change.
 *
 * @param array $input Raw values, unslashed.
 * @return array{0: array<string,mixed>, 1: string[]} All settings, and messages about values that were refused.
 */
function bopal_clean_settings( $input ) {
	$settings = array_intersect_key( bopal_setting(), bopal_defaults() );
	$errors   = array();
	$choices  = array(
		'frame'       => array( 'app', 'theme' ),
		'join'        => array( 'open', 'form', 'closed' ),
		'paid_period' => array( 'month', 'year' ),
	);
	foreach ( array_intersect_key( (array) $input, $settings ) as $key => $value ) {
		if ( isset( $choices[ $key ] ) ) {
			$settings[ $key ] = in_array( $value, $choices[ $key ], true ) ? $value : $settings[ $key ];
		} elseif ( in_array( $key, array( 'logo', 'form_id' ), true ) ) {
			$settings[ $key ] = absint( $value );
		} elseif ( in_array( $key, array( 'home', 'paid', 'erase' ), true ) ) {
			$settings[ $key ] = empty( $value ) ? 0 : 1;
		} elseif ( 'paid_memberships' === $key ) {
			$settings[ $key ] = array_values( array_filter( array_map( 'absint', (array) $value ) ) );
		} elseif ( 'rules' === $key ) {
			$settings[ $key ] = sanitize_textarea_field( (string) $value );
		} elseif ( in_array( $key, array( 'dark', 'link', 'accent' ), true ) ) {
			$color = sanitize_hex_color( (string) $value );
			$color = $color && 4 === strlen( $color ) ? '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3] : $color;
			if ( ! $color ) {
				$errors[] = __( 'A color needs to look like #0a1a2f. The previous color stays.', 'buddy-ol-pal' );
			} elseif ( 'accent' !== $key && bopal_contrast( $color, '#ffffff' ) < 4.5 ) {
				/* translators: %s: color code */
				$errors[] = sprintf( __( '%s is too light to read on white, so the previous color stays. Pick a darker one.', 'buddy-ol-pal' ), $color );
			} else {
				$settings[ $key ] = strtolower( $color );
			}
		} else {
			$settings[ $key ] = sanitize_text_field( (string) $value );
		}
	}
	if ( '' === $settings['paid_label'] ) {
		$settings['paid_label'] = bopal_defaults()['paid_label'];
	}
	return array( $settings, $errors );
}

/**
 * Saves settings, and WordPress's own "Anyone can register" with them: it is on only for open signup.
 *
 * @param array $settings All settings, cleaned.
 */
function bopal_save_settings( $settings ) {
	update_option( 'bopal_settings', $settings );
	update_option( 'users_can_register', 'open' === $settings['join'] ? 1 : 0 );
}

// The settings screen saves through WordPress's options.php.
add_action( 'update_option_bopal_settings', fn( $before, $after ) => ( $before['join'] ?? '' ) !== $after['join'] && update_option( 'users_can_register', 'open' === $after['join'] ? 1 : 0 ), 10, 2 );

/**
 * The community's name.
 */
function bopal_name() {
	$name = (string) bopal_setting( 'name' );
	return '' !== $name ? $name : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
}

/* ---------- Is it running? ---------- */

/**
 * Whether the community is on: setup finished, and both required plugins active in a version this plugin works with.
 */
function bopal_is_live() {
	return get_option( 'bopal_ready' ) && bopal_requirements_met();
}

/* ---------- Addresses ---------- */

/**
 * A log-in address that comes back to a page on this site afterwards.
 *
 * @param string $redirect Where to come back to; other sites are dropped.
 */
function bopal_login_url( $redirect = '' ) {
	return wp_login_url( $redirect ? wp_validate_redirect( $redirect, '' ) : '' );
}

/**
 * The address people join at, or '' when joining is closed.
 *
 * @param array $args Query arguments, such as array( 'plan' => 'paid' ).
 */
function bopal_join_url( $args = array() ) {
	if ( 'closed' === bopal_setting( 'join' ) || ! function_exists( 'bp_get_signup_page' ) ) {
		return '';
	}
	return add_query_arg( array_map( 'rawurlencode', $args ), bp_get_signup_page() );
}

/**
 * The current page's address, without its query string unless the site's addresses are made of one (?p=123).
 */
function bopal_current_page_url() {
	$home = wp_parse_url( home_url() );
	$path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH );
	$args = get_option( 'permalink_structure' ) ? '' : (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_QUERY );
	return $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . ( '' !== $path ? $path : '/' ) . ( '' !== $args ? '?' . $args : '' );
}

/* ---------- People ---------- */

/**
 * Whether a user is staff (can edit posts).
 *
 * @param WP_User|int|null $user User; the current user by default.
 */
function bopal_is_staff( $user = null ) {
	$user = null === $user ? wp_get_current_user() : ( $user instanceof WP_User ? $user : get_userdata( (int) $user ) );
	return $user && $user->exists() && user_can( $user, 'edit_posts' );
}

/**
 * Whether a member has the paid level. It can come from three places: set by hand on the user's screen in wp-admin, a
 * Gravity Forms payment (both in user meta), or one of the chosen LifterLMS memberships.
 *
 * @param int $user_id User.
 */
function bopal_is_paid( $user_id ) {
	if ( ! $user_id || ! bopal_setting( 'paid' ) ) {
		return false;
	}
	$until = (int) get_user_meta( $user_id, 'bopal_plan_until', true );
	$paid  = 'paid' === get_user_meta( $user_id, 'bopal_plan', true ) && ( ! $until || $until > time() );
	/**
	 * Filters whether a member has the paid level.
	 *
	 * @param bool $paid    Whether they do.
	 * @param int  $user_id User.
	 */
	return (bool) apply_filters( 'bopal_is_paid', $paid, (int) $user_id );
}

/**
 * Sets a member's level.
 *
 * @param int    $user_id User.
 * @param string $plan    paid or free.
 * @param int    $until   When the paid level ends (timestamp), or 0 for no end.
 */
function bopal_set_plan( $user_id, $plan, $until = 0 ) {
	$before = bopal_is_paid( $user_id );
	update_user_meta( $user_id, 'bopal_plan', 'paid' === $plan ? 'paid' : 'free' );
	if ( 'paid' === $plan && $until ) {
		update_user_meta( $user_id, 'bopal_plan_until', (int) $until );
	} else {
		delete_user_meta( $user_id, 'bopal_plan_until' );
	}
	if ( bopal_is_paid( $user_id ) !== $before ) {
		/**
		 * A member gained or lost the paid level.
		 *
		 * @param int  $user_id User.
		 * @param bool $paid    Whether they have it now.
		 */
		do_action( 'bopal_plan_changed', (int) $user_id, ! $before );
	}
}

/* ---------- Colors ---------- */

/**
 * A color's red, green and blue.
 *
 * @param string $hex Six-digit hex color.
 * @return int[]
 */
function bopal_rgb( $hex ) {
	return array_map( 'hexdec', str_split( ltrim( $hex, '#' ), 2 ) );
}

/**
 * Two colors mixed.
 *
 * @param string $a     Hex color.
 * @param string $b     Hex color.
 * @param float  $share How much of $a, from 0 to 1.
 */
function bopal_mix( $a, $b, $share ) {
	$b = bopal_rgb( $b );
	return '#' . implode( '', array_map( fn( $x, $i ) => sprintf( '%02x', (int) round( $x * $share + $b[ $i ] * ( 1 - $share ) ) ), bopal_rgb( $a ), array_keys( $b ) ) );
}

/**
 * The WCAG contrast ratio between two colors.
 *
 * @param string $a Hex color.
 * @param string $b Hex color.
 */
function bopal_contrast( $a, $b ) {
	$light = array_map(
		function ( $hex ) {
			$c = array_map( fn( $v ) => $v / 255 <= 0.03928 ? $v / 255 / 12.92 : ( ( $v / 255 + 0.055 ) / 1.055 ) ** 2.4, bopal_rgb( $hex ) );
			return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
		},
		array( $a, $b )
	);
	return ( max( $light ) + 0.05 ) / ( min( $light ) + 0.05 );
}

/**
 * The brand colors as CSS variables. The stylesheet carries the defaults, so this is '' until a color is changed.
 */
function bopal_color_css() {
	$s = bopal_setting();
	$d = bopal_defaults();
	if ( array( $s['dark'], $s['link'], $s['accent'] ) === array( $d['dark'], $d['link'], $d['accent'] ) ) {
		return '';
	}
	$vars = array(
		'navy'      => $s['dark'],
		'navy-3'    => bopal_mix( $s['dark'], '#ffffff', 0.88 ),
		'royal'     => $s['link'],
		'signal'    => $s['accent'],
		'on-signal' => bopal_contrast( $s['accent'], $s['dark'] ) >= bopal_contrast( $s['accent'], '#ffffff' ) ? $s['dark'] : '#ffffff',
		'tint'      => bopal_mix( $s['link'], '#ffffff', 0.07 ),
		'warm'      => bopal_mix( $s['accent'], '#ffffff', 0.17 ),
		'warm-line' => bopal_mix( $s['accent'], '#ffffff', 0.36 ),
		'warm-ink'  => bopal_mix( $s['accent'], '#0b0b0b', 0.4 ),
	);
	return ':root{' . implode( '', array_map( fn( $k, $v ) => "--bopal-$k:$v;", array_keys( $vars ), $vars ) ) . '}';
}

/**
 * A stylesheet or script's version: its modification time, so an update is never served from an old browser cache.
 *
 * @param string $file File under assets/.
 */
function bopal_asset_version( $file ) {
	return BOPAL_VERSION . '-' . filemtime( BOPAL_DIR . '/assets/' . $file );
}
