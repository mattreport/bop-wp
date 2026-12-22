<?php
/**
 * Joining. BuddyPress's own Register and Activate pages do the work, with two things made simpler:
 *
 * - The form asks for a name, an email and a password. The username is made from the name.
 * - One email. Its link opens the Activate page, where one button confirms the address, signs the member in and opens the
 *   welcome step (a photo and a headline).
 *
 * With "Join form" chosen in the settings, the same address shows a Gravity Forms form instead (inc/gravityforms.php).
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

// Both pages stay reachable while a Join form does the signing up.
add_filter( 'bp_allow_access_to_registration_pages', fn( $allow ) => $allow || 'form' === bopal_setting( 'join' ) );

// The form leaves out the username and the second password box; BuddyPress checks both, so fill them in before it does.
add_action(
	'bp_signup_pre_validate',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- BuddyPress checked its nonce just before this action.
		if ( ! isset( $_POST['bopal_signup'] ) ) {
			return;
		}
		$field = 'field_' . bp_xprofile_fullname_field_id();
		$name  = sanitize_text_field( wp_unslash( $_POST[ $field ] ?? '' ) );

		$_POST[ $field ]                  = wp_slash( $name );
		$_POST['signup_username']         = bopal_username_from_name( $name );
		$_POST['signup_password_confirm'] = $_POST['signup_password'] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a password; BuddyPress compares and hashes it.
		// phpcs:enable
	}
);

add_filter(
	'bp_members_validate_user_password',
	function ( $errors, $password ) {
		if ( '' !== (string) $password && strlen( $password ) < 8 ) {
			$errors->add( 'short_user_password', __( 'Use at least 8 characters.', 'buddy-ol-pal' ) );
		}
		return $errors;
	},
	10,
	2
);

// A signup that waits for its email already holds a username; the next Priya gets priya-2.
add_filter(
	'bopal_username_taken',
	fn( $taken, $username ) => $taken || (bool) BP_Signup::get( array( 'user_login' => $username, 'active' => false, 'number' => 1 ) )['total'],
	10,
	2
);

// Joining sends one email. BuddyPress adds a second, "Welcome!", once the address is confirmed; the welcome step says that.
add_action( 'bp_init', fn() => remove_action( 'bp_core_activated_user', 'bp_send_welcome_email', 10 ) );

// The welcome step follows the confirmation. The key in the email is the proof that the address is theirs, and it works once.
add_action(
	'bp_core_activated_user',
	function ( $user_id ) {
		if ( ! $user_id || is_user_logged_in() || ! bp_is_activation_page() || wp_doing_ajax() || is_admin() ) {
			return;
		}
		add_filter(
			'bp_members_action_activate_successed_redirect',
			function ( $url ) use ( $user_id ) {
				clean_user_cache( (int) $user_id ); // BuddyPress has just written the chosen password straight to the database.
				$user = get_userdata( (int) $user_id );
				if ( ! $user ) {
					return $url;
				}
				bopal_sign_in( $user );
				return add_query_arg( 'welcome', 1, bopal_account_url( $user->ID ) );
			}
		);
	}
);

// BuddyPress adds "Your account is now active!" on the next page; the welcome step says it already.
add_action(
	'bp_actions',
	function () {
		if ( bopal_is_welcome_step() ) {
			buddypress()->template_message = '';
		}
	},
	6
);

/**
 * Signs a member in who has just confirmed their email.
 *
 * @param WP_User $user Member.
 */
function bopal_sign_in( $user ) {
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, true, is_ssl() );
	do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WordPress's own action, as wp_signon() runs it.
}

// Members who open the Join page go to the community, not the site's home page.
add_filter( 'bp_loggedin_register_page_redirect_to', fn() => bopal_board_url() );
add_filter( 'bp_loggedin_activate_page_redirect_to', fn() => bopal_board_url() );
