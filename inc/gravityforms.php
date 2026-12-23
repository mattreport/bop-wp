<?php
/**
 * Gravity Forms, when it's active: a Join form instead of the built-in one, with a paid level if there is one.
 *
 * - The form chosen in the settings shows on the Join page. "Create a Join form" (inc/settings.php) makes one: name, email,
 *   password, the plan, and free LifterLMS courses to start with. Its User Registration feed creates the account.
 * - Joining takes one email, as with the built-in form: its link opens the Activate page, where one button creates the
 *   account, signs the member in and opens the welcome step.
 * - Payment is Gravity Forms's own: the owner connects Stripe, PayPal or another payment add-on to the form. Every payment
 *   event recalculates the member's level from their entries. A one-time payment lasts one period (a month or a year); a
 *   subscription lasts until it expires or, when cancelled, to the end of the period already paid for. A full refund ends
 *   either one at once.
 * - Members who are logged in see the same form without the account fields, to upgrade.
 *
 * Fields are found by their Parameter Name (Advanced → Allow field to be populated dynamically): plan (choices free and
 * paid) and start (the course checkboxes). Links can preselect them: ?plan=paid.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/* ---------- The form ---------- */

/**
 * The Join form, while it is what people join with.
 *
 * @return array|null
 */
function bopal_join_form() {
	$id = 'form' === bopal_setting( 'join' ) ? (int) bopal_setting( 'form_id' ) : 0;
	if ( ! $id || ! class_exists( 'GF_User_Registration' ) ) {
		return null;
	}
	$form = GFAPI::get_form( $id );
	return $form && ! empty( $form['is_active'] ) && empty( $form['is_trash'] ) ? $form : null;
}

/**
 * Whether a form is the Join form.
 *
 * @param array|int $form Form or ID.
 */
function bopal_is_join_form( $form ) {
	$id = is_array( $form ) ? (int) ( $form['id'] ?? 0 ) : (int) $form;
	return $id && (int) bopal_setting( 'form_id' ) === $id;
}

/**
 * A Join form field by its Parameter Name (plan, start), or the first field of a type (email, name, password).
 *
 * @param array  $form Form.
 * @param string $key  Parameter name or field type.
 * @return GF_Field|null
 */
function bopal_join_field( $form, $key ) {
	foreach ( $form['fields'] as $field ) {
		if ( $key === $field->inputName || ( // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- Gravity Forms's.
			in_array( $key, array( 'email', 'name', 'password' ), true ) && $key === $field->type ) ) {
			return $field;
		}
	}
	return null;
}

/**
 * Whether the form can take a payment: it has a price and an active feed of a payment add-on.
 *
 * @param array $form Form.
 */
function bopal_join_can_pay( $form ) {
	if ( ! bopal_setting( 'paid' ) || ! GFAPI::get_fields_by_type( $form, array( 'product' ) ) ) {
		return false;
	}
	foreach ( GFAddOn::get_registered_addons( true ) as $addon ) {
		if ( $addon instanceof GFPaymentAddOn && $addon->get_active_feeds( $form['id'] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Whether a form has an active User Registration feed that creates accounts.
 *
 * @param array $form Form.
 */
function bopal_join_has_feed( $form ) {
	$feeds = GFAPI::get_feeds( null, $form['id'], 'gravityformsuserregistration' );
	return ! is_wp_error( $feeds ) && (bool) array_filter( (array) $feeds, fn( $feed ) => 'create' === rgars( $feed, 'meta/feedType' ) );
}

/**
 * Prints the Join form on the Join page (templates/buddypress/members/register.php).
 */
function bopal_render_join_form() {
	$member = is_user_logged_in();
	/* translators: %s: community name */
	echo '<h1>' . esc_html( sprintf( $member ? __( 'Your %s membership', 'buddy-ol-pal' ) : __( 'Join %s', 'buddy-ol-pal' ), bopal_name() ) ) . '</h1>';
	if ( ! $member && bopal_setting( 'tagline' ) ) {
		echo '<p class="bopal-join__intro">' . esc_html( bopal_setting( 'tagline' ) ) . '</p>';
	}
	echo '<div class="bopal-join__form">';
	gravity_form( (int) bopal_setting( 'form_id' ), false, false, false, null, false, 0, true );
	echo '</div>';
	if ( ! $member ) {
		printf( '<p class="bopal-join__foot">%1$s <a href="%2$s">%3$s</a></p>', esc_html__( 'Already a member?', 'buddy-ol-pal' ), esc_url( bopal_login_url( bopal_board_url() ) ), esc_html__( 'Log in', 'buddy-ol-pal' ) );
	}
}

// Members open the Join page to upgrade. BuddyPress would send them away, so its screen makes room for one that only shows
// the page. Someone whose payment just went through still gets to see that it did.
add_action(
	'bp_screens',
	function () {
		$sent = bopal_is_join_form( absint( $_POST['gform_submit'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Gravity Forms has handled the form; this only picks the page.
		$form = is_user_logged_in() && bp_is_register_page() && ( $sent || ! bopal_is_paid( get_current_user_id() ) ) ? bopal_join_form() : null;
		if ( $form && bopal_join_can_pay( $form ) ) {
			remove_action( 'bp_screens', 'bp_core_screen_signup' );
			nocache_headers();
			bp_update_is_directory( false, 'register' );
			buddypress()->signup->step = 'request-details';
			bp_core_load_template( array( 'register', 'registration/register', 'members/register' ) );
		}
	},
	1
);
add_filter(
	'bopal_upgrade_url',
	function ( $url ) {
		$form = '' === $url ? bopal_join_form() : null;
		return $form && bopal_join_can_pay( $form ) ? bopal_join_url( array( 'plan' => 'paid' ) ) : $url;
	}
);

/**
 * Fits the form to who is looking. Runs on display, validation and submission, and on the entry screens, so all agree on
 * the same fields and choices.
 *
 * @param array $form Form.
 * @return array
 */
function bopal_join_prepare_form( $form ) {
	if ( ! bopal_is_join_form( $form ) ) {
		return $form;
	}
	$courses = bopal_join_field( $form, 'start' );
	if ( $courses && 'checkbox' === $courses->type ) {
		$choices = array();
		$inputs  = array();
		$n       = 0;
		foreach ( function_exists( 'bopal_free_courses' ) ? bopal_free_courses() : array() as $course ) {
			++$n;
			if ( 0 === $n % 10 ) {
				++$n; // Gravity Forms skips input IDs ending in 0.
			}
			$choices[] = array( 'text' => $course->post_title, 'value' => $course->post_name );
			$inputs[]  = array( 'id' => $courses->id . '.' . $n, 'label' => $course->post_title );
		}
		$courses->choices = $choices;
		$courses->inputs  = $inputs;
	}
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $form;
	}
	$hide = array();
	if ( $courses && ! $courses->choices ) {
		$hide[] = $courses->id;
	}
	// Nobody can choose a plan they can't pay for.
	$plan = bopal_join_field( $form, 'plan' );
	if ( $plan && ! bopal_join_can_pay( $form ) ) {
		$hide[] = $plan->id;
		foreach ( GFAPI::get_fields_by_type( $form, array( 'product' ) ) as $field ) {
			$hide[] = $field->id;
		}
	}
	// Members already have an account; they come for the paid level.
	if ( is_user_logged_in() ) {
		foreach ( $form['fields'] as $field ) {
			if ( in_array( $field->type, array( 'name', 'email', 'password' ), true ) ) {
				$hide[] = $field->id;
			}
		}
		if ( __( 'Create my account', 'buddy-ol-pal' ) === rgars( $form, 'button/text' ) ) { // Not when the owner wrote their own.
			$form['button']['text'] = __( 'Continue', 'buddy-ol-pal' );
		}
	}
	$form['fields'] = array_values( array_filter( $form['fields'], fn( $field ) => ! in_array( $field->id, $hide, true ) ) );
	return $form;
}
foreach ( array( 'gform_pre_render', 'gform_pre_validation', 'gform_pre_submission_filter', 'gform_admin_pre_render' ) as $bopal_filter ) {
	add_filter( $bopal_filter, 'bopal_join_prepare_form' );
}

// Members don't get a second account.
add_filter( 'gform_gravityformsuserregistration_pre_process_feeds', fn( $feeds, $entry, $form ) => bopal_is_join_form( $form ) && is_user_logged_in() ? array() : $feeds, 10, 3 );

// Someone with an account who isn't logged in is asked to log in, instead of getting a duplicate-account error.
add_filter(
	'gform_field_validation',
	function ( $result, $value, $form, $field ) {
		if ( ! $result['is_valid'] || 'email' !== $field->type || is_user_logged_in() || ! bopal_is_join_form( $form ) ) {
			return $result;
		}
		if ( email_exists( is_array( $value ) ? (string) reset( $value ) : (string) $value ) ) {
			return array(
				'is_valid' => false,
				/* translators: %s: log-in address */
				'message'  => sprintf( __( 'You already have an account with this email. <a href="%s">Log in</a> instead.', 'buddy-ol-pal' ), esc_url( bopal_login_url( bopal_board_url() ) ) ),
			);
		}
		return $result;
	},
	10,
	4
);
add_filter(
	'gform_field_validation',
	function ( $result, $value, $form, $field ) {
		$password = is_array( $value ) ? (string) reset( $value ) : (string) $value;
		return $result['is_valid'] && 'password' === $field->type && bopal_is_join_form( $form ) && '' !== $password && strlen( $password ) < 8
			? array( 'is_valid' => false, 'message' => __( 'Use at least 8 characters.', 'buddy-ol-pal' ) )
			: $result;
	},
	10,
	4
);

// The username is made from the name (inc/accounts.php). The add-on keeps the email in its place while a signup waits.
add_filter(
	'gform_username',
	function ( $username, $feed, $form, $entry ) {
		$first = (string) rgars( $feed, 'meta/first_name' );
		if ( is_email( $username ) && '' !== $first ) {
			bopal_signup_name( $username, trim( rgar( $entry, $first ) . ' ' . rgar( $entry, (string) rgars( $feed, 'meta/last_name' ) ) ) );
		}
		return $username;
	},
	10,
	4
);

/* ---------- After joining: courses and level ---------- */

/**
 * Applies a Join entry to a member: starts the ticked courses and sets the level.
 *
 * @param int   $user_id User.
 * @param array $entry   Entry.
 * @param array $form    Form.
 */
function bopal_join_apply( $user_id, $entry, $form ) {
	$form    = GFAPI::get_form( $form['id'] );
	$courses = $form ? bopal_join_field( $form, 'start' ) : null;
	if ( $courses && function_exists( 'bopal_enroll_free' ) ) {
		foreach ( $entry as $key => $slug ) {
			$course = is_numeric( $key ) && str_starts_with( (string) $key, $courses->id . '.' ) && $slug ? get_page_by_path( $slug, OBJECT, 'course' ) : null;
			if ( $course ) {
				bopal_enroll_free( $user_id, $course->ID );
			}
		}
	}
	bopal_join_sync_plan( $user_id );
	/**
	 * Someone joined, or upgraded, with the Join form.
	 *
	 * @param int   $user_id User.
	 * @param array $entry   Gravity Forms entry.
	 */
	do_action( 'bopal_member_joined', $user_id, $entry );
}

// New accounts, once the add-on has made the user.
add_action(
	'gform_user_registered',
	function ( $user_id, $feed, $entry ) {
		if ( bopal_is_join_form( (int) $entry['form_id'] ) ) {
			bopal_join_apply( (int) $user_id, GFAPI::get_entry( $entry['id'] ), array( 'id' => (int) $entry['form_id'] ) );
		}
	},
	10,
	3
);
add_action(
	'gform_after_submission',
	function ( $entry, $form ) {
		if ( bopal_is_join_form( $form ) && is_user_logged_in() ) {
			bopal_join_apply( get_current_user_id(), $entry, $form );
		}
	},
	10,
	2
);

/* ---------- Payments ---------- */

/**
 * Whether an entry was paid by subscription rather than once.
 *
 * @param array $entry Entry.
 */
function bopal_join_is_subscription( $entry ) {
	return 2 === (int) rgar( $entry, 'transaction_type' );
}

/**
 * Whether an entry's payment still counts: a completed payment, a running subscription, or one that was cancelled with paid
 * time left. A failed renewal counts while the gateway retries (it cancels the subscription when it gives up), and so does
 * a partly refunded payment.
 *
 * @param array $entry Entry.
 */
function bopal_join_paid( $entry ) {
	$status = (string) rgar( $entry, 'payment_status' );
	return in_array( $status, array( 'Paid', 'Active' ), true )
		|| ( 'Failed' === $status && bopal_join_is_subscription( $entry ) )
		|| ( 'Cancelled' === $status && (int) gform_get_meta( $entry['id'], 'bopal_paid_until' ) > time() )
		|| ( 'Refunded' === $status && gform_get_meta( $entry['id'], 'bopal_partly_refunded' ) );
}

/**
 * The end of one paid period.
 *
 * @param int $start Timestamp.
 */
function bopal_join_period_end( $start ) {
	return (int) strtotime( 'month' === bopal_setting( 'paid_period' ) ? '+1 month' : '+1 year', $start );
}

/**
 * The member a Join entry belongs to.
 *
 * @param array $entry Entry.
 */
function bopal_join_entry_user( $entry ) {
	if ( ! empty( $entry['created_by'] ) ) {
		return (int) $entry['created_by'];
	}
	$form  = GFAPI::get_form( (int) $entry['form_id'] );
	$email = $form ? bopal_join_field( $form, 'email' ) : null;
	$user  = $email ? get_user_by( 'email', (string) rgar( $entry, (string) $email->id ) ) : null;
	return $user ? $user->ID : 0;
}

/**
 * Recalculates a member's level, and when it ends, from the payments on their Join entries. Each one-time payment adds a
 * period, from the payment or from the end of the period before it. A member without any payment on record, such as someone
 * given the level by hand, is left as they are.
 *
 * @param int $user_id User.
 */
function bopal_join_sync_plan( $user_id ) {
	$user = get_userdata( $user_id );
	$form = $user ? GFAPI::get_form( (int) bopal_setting( 'form_id' ) ) : null;
	if ( ! $form ) {
		return;
	}
	$filters = array( 'mode' => 'any', array( 'key' => 'created_by', 'value' => $user_id ) );
	$email   = bopal_join_field( $form, 'email' );
	if ( $email ) {
		$filters[] = array( 'key' => (string) $email->id, 'value' => $user->user_email );
	}
	$entries = GFAPI::get_entries( $form['id'], array( 'status' => 'active', 'field_filters' => $filters ), null, array( 'offset' => 0, 'page_size' => 200 ) );
	$entries = is_wp_error( $entries ) ? array() : array_filter( $entries, fn( $e ) => rgar( $e, 'payment_status' ) && bopal_join_entry_user( $e ) === (int) $user_id );
	if ( ! $entries ) {
		return;
	}
	$subscribed = false;
	$until      = 0;
	$paid_at    = array();
	foreach ( array_filter( $entries, 'bopal_join_paid' ) as $entry ) {
		$ends = 'Active' === $entry['payment_status'] ? 0 : (int) gform_get_meta( $entry['id'], 'bopal_paid_until' );
		if ( $ends ) {
			$until = max( $until, $ends ); // Cancelled, with paid time left.
		} elseif ( bopal_join_is_subscription( $entry ) ) {
			$subscribed = true;
		} else {
			$paid_at[] = strtotime( ( rgar( $entry, 'payment_date' ) ? $entry['payment_date'] : $entry['date_created'] ) . ' UTC' );
		}
	}
	sort( $paid_at );
	$once = 0;
	foreach ( $paid_at as $time ) {
		$once = bopal_join_period_end( max( $time, $once ) );
	}
	$until = max( $until, $once );
	bopal_set_plan( $user_id, $subscribed || $until > time() ? 'paid' : 'free', $subscribed ? 0 : $until );
}

// Gravity Forms marks an entry Refunded even when only part of the money went back; note which it was.
add_action(
	'gform_post_payment_refunded',
	function ( $entry, $action ) {
		if ( ! bopal_is_join_form( (int) $entry['form_id'] ) ) {
			return;
		}
		$amount = (float) rgar( $action, 'amount' );
		if ( $amount > 0 && $amount < (float) rgar( $entry, 'payment_amount' ) ) {
			gform_update_meta( $entry['id'], 'bopal_partly_refunded', 1 );
		} else {
			gform_delete_meta( $entry['id'], 'bopal_partly_refunded' );
			gform_delete_meta( $entry['id'], 'bopal_paid_until' );
		}
	},
	10,
	2
);

// A cancelled subscription keeps the period already paid for. $entry still has its status from before the cancellation, so
// one that was refunded in full gets nothing.
add_action(
	'gform_subscription_canceled',
	function ( $entry ) {
		if ( ! bopal_is_join_form( (int) $entry['form_id'] ) ) {
			return;
		}
		if ( ! bopal_join_paid( $entry ) ) {
			gform_delete_meta( $entry['id'], 'bopal_paid_until' );
			return;
		}
		global $wpdb;
		// Each renewal is logged here; the entry itself keeps the date the subscription started.
		$last = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(date_created) FROM {$wpdb->prefix}gf_addon_payment_transaction WHERE lead_id = %d AND transaction_type = 'payment' AND amount > 0", $entry['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		gform_update_meta( $entry['id'], 'bopal_paid_until', bopal_join_period_end( max( strtotime( $entry['payment_date'] . ' UTC' ), $last ? strtotime( $last . ' UTC' ) : 0 ) ) );
	}
);

// Every payment event (paid, refunded, subscription started, renewed, failed, cancelled, expired), once the entry has its
// new status.
add_action(
	'gform_post_payment_action',
	function ( $entry ) {
		$user_id = bopal_is_join_form( (int) $entry['form_id'] ) ? bopal_join_entry_user( $entry ) : 0;
		if ( $user_id ) {
			bopal_join_sync_plan( $user_id );
		}
	}
);

add_filter(
	'gform_confirmation',
	function ( $confirmation, $form, $entry ) {
		if ( ! bopal_is_join_form( $form ) || is_array( $confirmation ) ) { // An array is a redirect, such as to a payment page.
			return $confirmation;
		}
		if ( is_user_logged_in() ) {
			return '<div class="bopal-join__done"><h2>' . esc_html__( 'All set', 'buddy-ol-pal' ) . '</h2><p><a class="bopal-button" href="' . esc_url( bopal_board_url() ) . '">' . esc_html__( 'Back to the community', 'buddy-ol-pal' ) . '</a></p></div>';
		}
		$field = bopal_join_field( GFAPI::get_form( $form['id'] ), 'email' );
		$email = $field ? (string) rgar( $entry, (string) $field->id ) : '';
		if ( $email && email_exists( $email ) ) { // The feed doesn't ask for confirmation, so the account exists already.
			return '<div class="bopal-join__done"><h2>' . esc_html__( 'You’re in', 'buddy-ol-pal' ) . '</h2><p><a class="bopal-button" href="' . esc_url( bopal_login_url( bopal_board_url() ) ) . '">' . esc_html__( 'Log in to start', 'buddy-ol-pal' ) . '</a></p></div>';
		}
		return '<div class="bopal-join__done"><h2>' . esc_html__( 'Check your email', 'buddy-ol-pal' ) . '</h2><p>'
			/* translators: %s: email address */
			. sprintf( esc_html__( 'We sent a link to %s. Open it to confirm it’s you, and you’re in.', 'buddy-ol-pal' ), '<strong>' . esc_html( $email ) . '</strong>' )
			. '</p><p class="bopal-join__small">' . esc_html__( 'Not there in a minute? Check your spam folder.', 'buddy-ol-pal' ) . '</p></div>';
	},
	10,
	3
);

/* ---------- One-email signup ---------- */

/*
 * With email confirmation on in the User Registration feed, the add-on keeps a signup pending and emails a link. Here that
 * link opens BuddyPress's Activate page with its one "Confirm and sign in" button, as after the built-in form. Other forms'
 * signups are left alone.
 */

/**
 * The pending Join signup for an activation key, or a WP_Error from Gravity Forms (already_active, invalid_key).
 *
 * @param string $key Activation key.
 * @return GFSignup|WP_Error|null Null when it isn't a Join signup.
 */
function bopal_join_signup( $key ) {
	if ( '' === $key || ! function_exists( 'gf_user_registration' ) ) {
		return null;
	}
	require_once gf_user_registration()->get_base_path() . '/includes/signups.php';
	GFUserSignups::prep_signups_functionality();
	$signup = GFSignup::get( $key );
	if ( is_wp_error( $signup ) ) {
		// A used key carries its signup row.
		$row   = $signup->get_error_data();
		$meta  = is_object( $row ) && isset( $row->meta ) ? GFUserSignups::maybe_unserialize_signup_meta( $row->meta ) : array();
		$entry = ! empty( $meta['lead_id'] ) ? GFAPI::get_entry( (int) $meta['lead_id'] ) : null;
		return $entry && ! is_wp_error( $entry ) && bopal_is_join_form( (int) $entry['form_id'] ) ? $signup : null;
	}
	return bopal_is_join_form( $signup->form ) ? $signup : null;
}

/**
 * The key in the address of the Activate page, when it's from a Join form's email.
 */
function bopal_join_requested_key() {
	return sanitize_text_field( wp_unslash( $_REQUEST['bopal_confirm'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the key is the proof.
}

// The email, in place of the add-on's.
add_filter(
	'wpmu_signup_user_notification',
	function ( $user, $user_email, $key ) {
		$signup = false === $user ? null : bopal_join_signup( $key );
		if ( ! $signup || is_wp_error( $signup ) ) {
			return $user;
		}
		remove_filter( 'site_option_site_name', array( 'GFUserSignups', 'modify_site_name' ) );
		$url   = add_query_arg( 'bopal_confirm', rawurlencode( $key ), bp_get_activation_page() );
		$name  = bopal_name();
		$field = bopal_join_field( $signup->form, 'name' );
		$first = $field ? trim( (string) rgar( $signup->lead, $field->id . '.3' ) ) : '';
		$s     = bopal_setting();
		$ink   = bopal_contrast( $s['accent'], $s['dark'] ) >= bopal_contrast( $s['accent'], '#ffffff' ) ? $s['dark'] : '#ffffff';
		$body  = '<!doctype html><html><body style="margin:0;padding:0;background:#f6f8fa;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Helvetica,Arial,sans-serif;color:' . $s['dark'] . '">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f8fa;padding:32px 16px"><tr><td align="center">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border:1px solid #dde3ea;border-radius:14px"><tr><td style="padding:28px">'
			/* translators: %s: member first name */
			. '<p style="margin:0 0 8px;font-size:16px;line-height:1.55">' . esc_html( $first ? sprintf( __( 'Hi %s,', 'buddy-ol-pal' ), $first ) : __( 'Hi,', 'buddy-ol-pal' ) ) . '</p>'
			/* translators: %s: community name */
			. '<p style="margin:0 0 24px;font-size:16px;line-height:1.55;color:#3c4a5d">' . esc_html( sprintf( __( 'Confirm your email and your %s account is open.', 'buddy-ol-pal' ), $name ) ) . '</p>'
			. '<a href="' . esc_url( $url ) . '" style="display:inline-block;padding:14px 26px;border-radius:999px;background:' . $s['accent'] . ';color:' . $ink . ';font-size:16px;font-weight:700;text-decoration:none">' . esc_html__( 'Confirm my email', 'buddy-ol-pal' ) . '</a>'
			. '<p style="margin:24px 0 0;font-size:13px;line-height:1.5;color:#56657a">' . esc_html__( 'If you didn’t sign up, ignore this email and nothing happens.', 'buddy-ol-pal' ) . '<br>' . esc_html( $url ) . '</p>'
			. '</td></tr></table></td></tr></table></body></html>';
		/* translators: %s: community name */
		wp_mail( $user_email, sprintf( __( 'Confirm your email for %s', 'buddy-ol-pal' ), $name ), $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
		return false; // Sent; the add-on's own message stays unsent.
	},
	20,
	3
);

// The button on the Activate page: create the account, sign in, open the welcome step.
add_action(
	'template_redirect',
	function () {
		if ( ! bp_is_activation_page() || '' === bopal_join_requested_key() ) {
			return;
		}
		nocache_headers();
		$signup = bopal_join_signup( bopal_join_requested_key() );
		if ( is_wp_error( $signup ) ) { // Used before: the account exists.
			wp_safe_redirect( bopal_login_url( bopal_board_url() ) );
			exit;
		}
		if ( ! $signup || 'post' !== sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			return;
		}
		$result = GFUserSignups::activate_signup( bopal_join_requested_key() );
		$user   = is_wp_error( $result ) ? false : get_userdata( (int) $result['user_id'] );
		if ( ! $user ) {
			wp_safe_redirect( bopal_login_url( bopal_board_url() ) );
			exit;
		}
		bopal_sign_in( $user );
		wp_safe_redirect( add_query_arg( 'welcome', 1, bopal_account_url( $user->ID ) ) );
		exit;
	},
	0
);

// The add-on's own address for a key, such as one resent from its Pending Activations screen.
add_action(
	'wp',
	function () {
		$key = sanitize_text_field( wp_unslash( $_GET['gfur_activation'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only redirects.
		if ( bopal_join_signup( $key ) ) {
			wp_safe_redirect( add_query_arg( 'bopal_confirm', rawurlencode( $key ), bp_get_activation_page() ) );
			exit;
		}
	},
	1
);

/* ---------- Creating the form ---------- */

/**
 * Creates a Join form with its account feed. A payment add-on is connected by hand.
 *
 * @return int|WP_Error Form ID.
 */
function bopal_join_create_form() {
	if ( ! class_exists( 'GF_User_Registration' ) ) {
		return new WP_Error( 'bopal_join', __( 'The Join form needs Gravity Forms and its User Registration add-on, both active.', 'buddy-ol-pal' ) );
	}
	$label  = (string) bopal_setting( 'paid_label' );
	$fields = array();
	if ( bopal_setting( 'paid' ) ) {
		$price    = (string) bopal_setting( 'paid_price' );
		$fields[] = array(
			'id'                => 1,
			'type'              => 'radio',
			'label'             => __( 'Membership', 'buddy-ol-pal' ),
			'inputName'         => 'plan',
			'allowsPrepopulate' => true,
			'isRequired'        => true,
			'cssClass'          => 'bopal-join-plan',
			'choices'           => array(
				array( 'text' => __( 'Free member', 'buddy-ol-pal' ), 'value' => 'free', 'isSelected' => true ),
				array( 'text' => $label . ( '' !== $price ? ' · ' . $price : '' ), 'value' => 'paid' ),
			),
		);
		$fields[] = array(
			'id'               => 2,
			'type'             => 'product',
			'inputType'        => 'singleproduct',
			'label'            => $label,
			'basePrice'        => preg_match( '/\d+(?:[.,]\d{1,2})?/', $price, $found ) ? $found[0] : '0',
			'disableQuantity'  => true,
			'inputs'           => array(
				array( 'id' => '2.1', 'label' => 'Name' ),
				array( 'id' => '2.2', 'label' => 'Price' ),
				array( 'id' => '2.3', 'label' => 'Quantity' ),
			),
			'conditionalLogic' => array( 'actionType' => 'show', 'logicType' => 'all', 'rules' => array( array( 'fieldId' => '1', 'operator' => 'is', 'value' => 'paid' ) ) ),
		);
	}
	array_push(
		$fields,
		array(
			'id'         => 3,
			'type'       => 'name',
			'label'      => __( 'Name', 'buddy-ol-pal' ),
			'isRequired' => true,
			'nameFormat' => 'advanced',
			'inputs'     => array(
				array( 'id' => '3.2', 'label' => 'Prefix', 'isHidden' => true ),
				array( 'id' => '3.3', 'label' => __( 'First', 'buddy-ol-pal' ) ),
				array( 'id' => '3.4', 'label' => 'Middle', 'isHidden' => true ),
				array( 'id' => '3.6', 'label' => __( 'Last', 'buddy-ol-pal' ) ),
				array( 'id' => '3.8', 'label' => 'Suffix', 'isHidden' => true ),
			),
		),
		array(
			'id'                    => 4,
			'type'                  => 'email',
			'label'                 => __( 'Email', 'buddy-ol-pal' ),
			'isRequired'            => true,
			'autocompleteAttribute' => 'email',
			'description'           => __( 'We’ll send one email to confirm it’s you.', 'buddy-ol-pal' ),
		),
		array(
			'id'                        => 5,
			'type'                      => 'password',
			'label'                     => __( 'Password', 'buddy-ol-pal' ),
			'isRequired'                => true,
			'passwordVisibilityEnabled' => true,
			'description'               => __( 'At least 8 characters.', 'buddy-ol-pal' ),
			'inputs'                    => array(
				array( 'id' => '5', 'label' => __( 'Password', 'buddy-ol-pal' ) ),
				array( 'id' => '5.2', 'label' => __( 'Confirm Password', 'buddy-ol-pal' ), 'isHidden' => true ),
			),
		),
		array(
			'id'                => 6,
			'type'              => 'checkbox',
			'label'             => __( 'Start a free course (optional)', 'buddy-ol-pal' ),
			'inputName'         => 'start',
			'allowsPrepopulate' => true,
			'cssClass'          => 'bopal-join-courses',
			'choices'           => array( array( 'text' => __( 'Your free courses show here', 'buddy-ol-pal' ), 'value' => 'courses' ) ), // Filled in on display.
			'inputs'            => array( array( 'id' => '6.1', 'label' => __( 'Your free courses show here', 'buddy-ol-pal' ) ) ),
		)
	);
	$confirmation = wp_generate_uuid4();
	$id           = GFAPI::add_form(
		array(
			/* translators: %s: community name */
			'title'          => sprintf( __( 'Join %s', 'buddy-ol-pal' ), bopal_name() ),
			'description'    => '',
			'labelPlacement' => 'top_label',
			'button'         => array( 'type' => 'text', 'text' => __( 'Create my account', 'buddy-ol-pal' ) ),
			'fields'         => $fields,
			'confirmations'  => array( $confirmation => array( 'id' => $confirmation, 'name' => 'Default Confirmation', 'isDefault' => true, 'type' => 'message', 'message' => __( 'Check your email to finish.', 'buddy-ol-pal' ) ) ),
			'notifications'  => array(),
			'enableHoneypot' => true,
		)
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$feed = bopal_join_add_feed( GFAPI::get_form( $id ) );
	return is_wp_error( $feed ) ? $feed : (int) $id;
}

/**
 * Adds the User Registration feed that creates the member's account. Fields are found by type, so it works for any form,
 * including an imported one: Gravity Forms exports forms without their feeds.
 *
 * @param array $form Form.
 * @return int|WP_Error Feed ID.
 */
function bopal_join_add_feed( $form ) {
	$email    = bopal_join_field( $form, 'email' );
	$name     = bopal_join_field( $form, 'name' );
	$password = bopal_join_field( $form, 'password' );
	if ( ! $email ) {
		return new WP_Error( 'bopal_join_email', __( 'The Join form needs an Email field.', 'buddy-ol-pal' ) );
	}
	return GFAPI::add_feed(
		$form['id'],
		array(
			'feedName'                         => __( 'Create member account', 'buddy-ol-pal' ),
			'feedType'                         => 'create',
			'username'                         => (string) $email->id,
			'first_name'                       => $name ? $name->id . '.3' : '',
			'last_name'                        => $name ? $name->id . '.6' : '',
			'displayname'                      => $name ? 'firstlast' : 'username',
			'email'                            => (string) $email->id,
			'password'                         => $password ? (string) $password->id : 'email_link',
			'role'                             => get_role( 'student' ) ? 'student' : get_option( 'default_role', 'subscriber' ),
			'sendEmailEnable'                  => $password ? 0 : 1,
			'sendEmailValue'                   => 'default',
			'userActivationEnable'             => 1,
			'userActivationValue'              => 'email',
			'feed_condition_conditional_logic' => 0,
		),
		'gravityformsuserregistration'
	);
}
