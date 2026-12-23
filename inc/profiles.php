<?php
/**
 * Member profiles, on BuddyPress: members-only profile pages in the board's layout, @mentions in posts and replies with
 * notifications, private messages, and one screen for everything a member can change about their account.
 *
 * - A profile has a header (photo, name, badge, headline, location, post and reply counts) and tabs: About, Posts (with
 *   Replies, Saved and Following) and, for the member themselves, Notifications and Messages. BuddyPress's activity
 *   stream stays off the profile: the board is the feed.
 * - Typing @ in a post or reply suggests members; a mention notifies them, and the notification opens the post.
 *
 * Markup: templates/buddypress; styles: assets/community.css.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

// Profiles open on About; BuddyPress would open on the activity stream.
defined( 'BP_DEFAULT_COMPONENT' ) || define( 'BP_DEFAULT_COMPONENT', 'profile' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- BuddyPress's own setting.

/**
 * Whether BuddyPress's profile fields are on. An owner can switch the component off.
 */
function bopal_profiles_active() {
	return bp_is_active( 'xprofile' );
}

/**
 * A member's profile address.
 *
 * @param int $user_id User.
 */
function bopal_profile_url( $user_id ) {
	return $user_id ? bp_members_get_user_url( $user_id ) : '';
}

/**
 * A profile field's value as plain text.
 *
 * @param int    $user_id User.
 * @param string $name    Field name (Headline, Location, Website, About).
 */
function bopal_profile_field( $user_id, $name ) {
	return bopal_profiles_active() ? trim( wp_strip_all_tags( (string) xprofile_get_field_data( $name, $user_id, 'comma' ) ) ) : '';
}

/* ---------- Setup ---------- */

add_action(
	'bp_init',
	function () {
		if ( bopal_profiles_active() && ! get_option( 'bopal_profile_fields' ) ) {
			update_option( 'bopal_profile_fields', 1 );
			bopal_add_profile_fields();
		}
	},
	20
);

/* ---------- Members only ---------- */

add_action(
	'template_redirect',
	function () {
		if ( ! is_buddypress() || bopal_is_join_page() ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( bopal_login_url( bopal_current_page_url() ) );
			exit;
		}
		nocache_headers();
		// BuddyPress's site-wide activity stream repeats the board's posts in another look; the board is the feed.
		if ( bp_is_activity_directory() ) {
			wp_safe_redirect( bopal_board_url() );
			exit;
		}
	},
	1
);

/* ---------- Layout ---------- */

// Our templates replace BuddyPress's, and a theme's buddypress/ folder is skipped, as with bbPress (inc/board.php). A theme
// can override ours from buddy-ol-pal/buddypress.
add_action(
	'bp_register_theme_packages',
	function () {
		bp_deregister_template_stack( 'get_stylesheet_directory', 10 );
		bp_deregister_template_stack( 'get_template_directory', 12 );
		bp_register_template_stack( fn() => get_stylesheet_directory() . '/buddy-ol-pal', 1 );
		bp_register_template_stack( fn() => get_template_directory() . '/buddy-ol-pal', 2 );
		bp_register_template_stack( fn() => BOPAL_DIR . '/templates', 3 );
	},
	20
);
add_filter( 'bp_use_theme_compat_with_current_theme', '__return_true' ); // Also with a theme that has BuddyPress pages of its own.

// Tabs: About first; Posts and Replies from the board; no activity stream (the board is the feed).
add_action(
	'bp_setup_nav',
	function () {
		if ( ! bp_displayed_user_id() ) {
			return;
		}
		$nav = buddypress()->members->nav;
		if ( bp_is_active( 'activity' ) ) {
			bp_core_remove_nav_item( bp_get_activity_slug(), 'members' );
		}
		if ( bopal_profiles_active() ) {
			$nav->edit_nav( array( 'name' => __( 'About', 'buddy-ol-pal' ), 'position' => 1 ), bp_get_profile_slug() );
			// Editing your profile: Profile, Details, Photo.
			$nav->edit_nav( array( 'name' => __( 'Profile', 'buddy-ol-pal' ) ), 'public', bp_get_profile_slug() );
			$nav->edit_nav( array( 'name' => __( 'Details', 'buddy-ol-pal' ) ), 'edit', bp_get_profile_slug() );
			$nav->edit_nav( array( 'name' => __( 'Photo', 'buddy-ol-pal' ) ), 'change-avatar', bp_get_profile_slug() );
		}
		if ( $nav->get( 'forums' ) ) {
			$nav->edit_nav( array( 'name' => __( 'Posts', 'buddy-ol-pal' ), 'position' => 2 ), 'forums' );
			$nav->edit_nav( array( 'name' => __( 'Posts', 'buddy-ol-pal' ) ), bbp_get_topic_archive_slug(), 'forums' );
			$nav->edit_nav( array( 'name' => __( 'Replies', 'buddy-ol-pal' ) ), bbp_get_reply_archive_slug(), 'forums' );
			$nav->edit_nav( array( 'name' => __( 'Saved', 'buddy-ol-pal' ) ), bbp_get_user_favorites_slug(), 'forums' );
			$nav->edit_nav( array( 'name' => __( 'Following', 'buddy-ol-pal' ) ), bbp_get_user_subscriptions_slug(), 'forums' );
			$nav->delete_nav( bbp_get_user_engagements_slug(), 'forums' );
		}
	},
	100
);

// The profile header is a brand gradient, so there is no cover photo to upload.
add_filter( 'bp_is_members_cover_image_active', '__return_false' );

// Accounts made elsewhere (wp-admin, a form, a course) have no Name field saved yet; start it from their display name.
add_filter( 'bp_get_the_profile_field_edit_value', fn( $value, $type, $field_id ) => '' === (string) $value && bp_xprofile_fullname_field_id() === (int) $field_id ? bp_core_get_user_displayname( bp_displayed_user_id() ) : $value, 10, 3 );

// About is a plain text box; BuddyPress's full editor toolbar crowds a phone screen.
add_filter( 'bp_xprofile_is_richtext_enabled_for_field', '__return_false' );

// Profile tabs scroll sideways on phones (assets/community.css); BuddyPress's "More" menu would hide them instead.
add_filter( 'bp_nouveau_single_item_supports_priority_nav', fn( $supports, $item ) => 'member' === $item ? false : $supports, 10, 2 );

// New message: the recipient box suggests members by name once it holds "@", so it starts with one; members don't
// know each other's usernames.
add_filter(
	'gettext_buddypress',
	fn( $translation, $text ) => match ( $text ) {
		'Send @Username' => __( 'To', 'buddy-ol-pal' ),
		'Click on the message title to preview it in the Active conversation box below.' => __( 'Pick a message to preview it below.', 'buddy-ol-pal' ),
		default => $translation,
	},
	10,
	2
);
// The message editor writes in a sans font, like the rest of the community.
add_filter(
	'tiny_mce_before_init',
	function ( $settings, $editor ) {
		if ( 'message_content' === $editor && '' !== bopal_page() ) {
			$settings['content_style'] = 'body#tinymce.wp-editor{margin:12px;font:16px/1.55 system-ui,-apple-system,sans-serif}'; // TinyMCE's frame has its own page, without our fonts.
		}
		return $settings;
	},
	20,
	2
);
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( wp_script_is( 'bp-nouveau-messages', 'enqueued' ) ) {
			wp_add_inline_script( 'bp-nouveau-messages', "document.addEventListener('focusin',function(e){var i=e.target;if(i.id==='send-to-input'&&!i.value){i.value='@';}});" );
		}
	},
	30
);

/* ---------- One account screen: Edit profile ---------- */

/**
 * The member's Edit profile screen (templates/buddypress/members/single/profile/edit.php), or ''.
 *
 * @param int $user_id User; the current member by default.
 */
function bopal_account_url( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return $user_id && bopal_profiles_active() ? bp_members_get_user_url( $user_id, bp_members_get_path_chunks( array( bp_get_profile_slug(), 'edit', 'group', '1' ) ) ) : ''; // BuddyPress's own address for it.
}

/**
 * The email alerts the screen offers: BuddyPress user meta key => label, for the components that are on.
 *
 * @return array<string,string>
 */
function bopal_account_alerts() {
	$alerts = array();
	if ( bp_is_active( 'activity' ) ) {
		$alerts['notification_activity_new_mention'] = __( 'Someone mentions me', 'buddy-ol-pal' );
	}
	if ( bp_is_active( 'messages' ) ) {
		$alerts['notification_messages_new_message'] = __( 'Someone sends me a message', 'buddy-ol-pal' );
	}
	return $alerts;
}

/**
 * Whether this is the welcome step: the member's own Edit profile with ?welcome=1, where a new member lands after
 * confirming their email (inc/signup.php). It asks only for a photo and a headline.
 */
function bopal_is_welcome_step() {
	return bp_is_user_profile_edit() && bp_is_my_profile() && ! empty( $_GET['welcome'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a view switch.
}

/**
 * Where the welcome step's button leads: the community, unless an integration knows better.
 *
 * @param int $user_id Member.
 * @return array{url:string, label:string, note?:string}
 */
function bopal_welcome_next( $user_id ) {
	/**
	 * Filters where the welcome step leads.
	 *
	 * @param array $next    url, label, and optionally note, a sentence for the top of the screen.
	 * @param int   $user_id Member.
	 */
	return (array) apply_filters( 'bopal_welcome_next', array( 'url' => bopal_board_url(), 'label' => __( 'Go to the community', 'buddy-ol-pal' ) ), $user_id );
}

add_filter( 'body_class', fn( $classes ) => bopal_is_welcome_step() ? array_merge( $classes, array( 'bopal-welcome-step' ) ) : $classes );

// Saves the screen: the profile always, then email and password only with the current password.
add_action(
	'bp_actions',
	function () {
		if ( empty( $_POST['bopal_account'] ) || ! bp_is_user_profile_edit() || ! bp_is_my_profile() ) {
			return;
		}
		check_admin_referer( 'bopal_account', 'bopal_account_nonce' );
		$user   = wp_get_current_user();
		$post   = wp_unslash( $_POST );
		$errors = array();

		// The welcome step sends only the headline (the photo saves itself), then goes on to the course or community.
		if ( ! empty( $post['bopal_welcome'] ) ) {
			$id = xprofile_get_field_id_from_name( 'Headline' );
			if ( $id ) {
				xprofile_set_field_data( $id, $user->ID, wp_slash( sanitize_text_field( $post['bopal_headline'] ?? '' ) ) );
			}
			wp_safe_redirect( bopal_welcome_next( $user->ID )['url'] );
			exit;
		}

		$name = sanitize_text_field( $post['bopal_name'] ?? '' );
		if ( '' === $name ) {
			$errors[] = __( 'Add your name.', 'buddy-ol-pal' );
		} elseif ( $name !== $user->display_name ) {
			$parts = preg_split( '/\s+/', $name, 2 );
			wp_update_user( array( 'ID' => $user->ID, 'display_name' => $name, 'first_name' => $parts[0], 'last_name' => $parts[1] ?? '' ) );
			xprofile_set_field_data( bp_xprofile_fullname_field_id(), $user->ID, wp_slash( $name ) );
		}
		$website = trim( sanitize_text_field( $post['bopal_website'] ?? '' ) );
		if ( '' !== $website && ! preg_match( '#^https?://#i', $website ) ) {
			$website = 'https://' . $website;
		}
		$fields = array(
			'Headline' => sanitize_text_field( $post['bopal_headline'] ?? '' ),
			'Location' => sanitize_text_field( $post['bopal_location'] ?? '' ),
			'Website'  => esc_url_raw( $website ),
			'About'    => sanitize_textarea_field( $post['bopal_about'] ?? '' ),
		);
		foreach ( $fields as $field => $value ) {
			$id = xprofile_get_field_id_from_name( $field );
			// BuddyPress takes slashed values, as from a form post, and strips the slashes when it shows them.
			if ( $id && ! xprofile_set_field_data( $id, $user->ID, wp_slash( $value ) ) && '' !== $value ) {
				/* translators: %s: profile field name */
				$errors[] = sprintf( __( 'Check your %s.', 'buddy-ol-pal' ), strtolower( $field ) );
			}
		}

		$alerts = array_map( 'sanitize_key', (array) ( $post['bopal_alerts'] ?? array() ) );
		foreach ( array_keys( bopal_account_alerts() ) as $key ) {
			bp_update_user_meta( $user->ID, $key, in_array( $key, $alerts, true ) ? 'yes' : 'no' );
		}

		$email    = sanitize_email( $post['bopal_email'] ?? '' );
		$password = (string) ( $post['bopal_new_password'] ?? '' );
		$changes  = array();
		if ( $email && strtolower( $email ) !== strtolower( $user->user_email ) ) {
			if ( ! is_email( $email ) ) {
				$errors[] = __( 'That email address doesn’t look right.', 'buddy-ol-pal' );
			} elseif ( email_exists( $email ) ) {
				$errors[] = __( 'Another account already uses that email.', 'buddy-ol-pal' );
			} else {
				$changes['user_email'] = $email;
			}
		}
		if ( '' !== $password ) {
			if ( strlen( $password ) < 8 ) {
				$errors[] = __( 'Use at least 8 characters for your new password.', 'buddy-ol-pal' );
			} else {
				$changes['user_pass'] = $password;
			}
		}
		if ( $changes ) {
			if ( ! wp_check_password( (string) ( $post['bopal_current_password'] ?? '' ), $user->user_pass, $user->ID ) ) {
				$errors[] = __( 'Your current password didn’t match, so your email and password stay the same.', 'buddy-ol-pal' );
			} else {
				// WordPress emails the old address about the change and keeps the member logged in.
				wp_update_user( array( 'ID' => $user->ID ) + $changes );
			}
		}

		bp_core_add_message( $errors ? implode( ' ', $errors ) : __( 'Saved.', 'buddy-ol-pal' ), $errors ? 'error' : 'success' );
		bp_core_redirect( bopal_account_url() );
	},
	5
);

// The photo uploader (with its crop) runs on Edit profile too, not only on BuddyPress's Photo screen.
add_filter( 'bp_avatar_is_front_edit', fn( $is ) => $is || ( bp_is_user_profile_edit() && bp_is_my_profile() && ! bp_core_get_root_option( 'bp-disable-avatar-uploads' ) ) );

// BuddyPress's General, Email and Profile Visibility settings lead here too. Its data download and account deletion stay,
// linked from the bottom of the screen.
add_action(
	'template_redirect',
	function () {
		if ( is_user_logged_in() && bopal_profiles_active() && bp_is_my_profile() && bp_is_settings_component() && in_array( bp_current_action(), array( '', 'general', 'notifications', 'profile' ), true ) ) {
			wp_safe_redirect( bopal_account_url() );
			exit;
		}
	},
	2
);

// bbPress's own profile pages (/community/users/{name}/) are a second, unstyled profile; open the member's real one.
add_action(
	'template_redirect',
	function () {
		if ( is_buddypress() || ! bbp_is_single_user() ) {
			return;
		}
		$user = bbp_get_displayed_user_id();
		$tab  = array(
			bbp_get_topic_archive_slug()      => bbp_is_single_user_topics(),
			bbp_get_reply_archive_slug()      => bbp_is_single_user_replies(),
			bbp_get_user_favorites_slug()     => bbp_is_favorites(),
			bbp_get_user_subscriptions_slug() => bbp_is_subscriptions(),
		);
		$tab  = array_search( true, $tab, true );
		if ( bbp_is_single_user_edit() ) {
			$url = bopal_account_url( $user );
		} else {
			$url = bp_members_get_user_url( $user, $tab ? bp_members_get_path_chunks( array( 'forums', $tab ) ) : array() );
		}
		wp_safe_redirect( $url );
		exit;
	},
	2
);

// A photo just cropped: reload so the new photo shows everywhere on the page.
add_action(
	'wp_footer',
	function () {
		if ( bp_is_user_profile_edit() && bp_is_my_profile() ) {
			echo "<script>window.jQuery&&jQuery(document).ajaxSuccess(function(e,x,o){if(/action=bp_avatar_(set|delete)/.test(String(o.data))){location.reload();}});</script>\n";
		}
	},
	100
);

/* ---------- Avatars ---------- */

// Callers that ask for a blank fallback (the initials avatars) get one; BuddyPress would show its silhouette.
add_filter( 'bp_core_avatar_gravatar_default', fn( $fallback, $params ) => 'blank' === ( $params['default'] ?? '' ) ? 'blank' : $fallback, 10, 2 );

// Messages and @ suggestions load photos by AJAX as bare addresses. No photo means "not found", and the script draws the
// initials (assets/community.js).
add_filter( 'bp_core_avatar_gravatar_default', fn( $fallback, $params ) => 'blank' !== $fallback && empty( $params['html'] ) && wp_doing_ajax() && is_user_logged_in() ? '404' : $fallback, 11, 2 );

/* ---------- @mentions ---------- */

// Member suggestions while typing @ in the board's post and reply boxes.
add_filter( 'bp_activity_maybe_load_mentions_scripts', fn( $load, $enabled ) => $load || ( $enabled && is_bbpress() && is_user_logged_in() ), 10, 2 );

// A mention notification opens the post or reply it was made in, not the activity stream.
add_filter(
	'bp_activity_single_at_mentions_notification',
	function ( $notification, $link, $total, $activity_id ) {
		$activity = new BP_Activity_Activity( $activity_id );
		$to       = in_array( $activity->type, array( 'bbp_topic_create', 'bbp_reply_create' ), true ) && $activity->primary_link ? $activity->primary_link : '';
		if ( ! $to ) {
			return $notification;
		}
		return is_array( $notification ) ? array_merge( $notification, array( 'link' => $to ) ) : str_replace( 'href="' . esc_url( $link ) . '"', 'href="' . esc_url( $to ) . '"', $notification );
	},
	10,
	4
);

// Opening the post marks its notifications read, however the member got there. bbPress does that for replies only from the
// notification's own link, and BuddyPress for mentions only on its activity page.
add_action(
	'template_redirect',
	function () {
		if ( ! is_user_logged_in() || ! bp_is_active( 'notifications' ) || ! bbp_is_single_topic() ) {
			return;
		}
		$user = get_current_user_id();
		bp_notifications_mark_notifications_by_type( $user, bbp_get_component_name(), 'bbp_new_reply_' . bbp_get_topic_id() );
		if ( ! bp_is_active( 'activity' ) ) {
			return;
		}
		$topic = bbp_get_topic_permalink( bbp_get_topic_id() );
		foreach ( BP_Notifications_Notification::get( array( 'user_id' => $user, 'component_name' => 'activity', 'component_action' => 'new_at_mention', 'is_new' => 1 ) ) as $n ) {
			$activity = new BP_Activity_Activity( $n->item_id );
			if ( $activity->primary_link && str_starts_with( $activity->primary_link, $topic ) ) {
				bp_notifications_mark_notifications_by_item_id( $user, $n->item_id, 'activity', 'new_at_mention' );
			}
		}
	}
);
