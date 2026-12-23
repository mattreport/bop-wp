<?php
/**
 * Community in wp-admin, once setup is finished: the settings, saved with WordPress's Settings API, and the state of the
 * plugins the community runs on. The setup guide (inc/setup.php) prints the same fields.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	function () {
		register_setting(
			'bopal',
			'bopal_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => function ( $input ) {
					list( $settings, $errors ) = bopal_clean_settings( is_array( $input ) ? $input : array() );
					foreach ( array_unique( $errors ) as $i => $message ) {
						add_settings_error( 'bopal_settings', 'bopal_' . $i, $message );
					}
					return $settings;
				},
			)
		);
	}
);

/* ---------- Fields ---------- */

/**
 * Prints a checkbox that also sends its "off".
 *
 * @param string $key   Setting.
 * @param string $label Label.
 */
function bopal_checkbox( $key, $label ) {
	printf(
		'<input type="hidden" name="bopal_settings[%1$s]" value="0"><label><input type="checkbox" name="bopal_settings[%1$s]" value="1"%2$s> %3$s</label>',
		esc_attr( $key ),
		checked( (bool) bopal_setting( $key ), true, false ),
		esc_html( $label )
	);
}

/**
 * The name, tagline, logo, colors and page frame, with a small preview.
 */
function bopal_look_fields() {
	$s    = bopal_setting();
	$logo = (int) $s['logo'];
	?>
	<div class="bopal-look">
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="bopal-name"><?php esc_html_e( 'Community name', 'buddy-ol-pal' ); ?></label></th>
			<td><input type="text" class="regular-text" id="bopal-name" name="bopal_settings[name]" value="<?php echo esc_attr( '' !== $s['name'] ? $s['name'] : bopal_name() ); ?>" maxlength="60"></td>
		</tr>
		<tr>
			<th scope="row"><label for="bopal-tagline"><?php esc_html_e( 'In one sentence', 'buddy-ol-pal' ); ?></label></th>
			<td><input type="text" class="regular-text" id="bopal-tagline" name="bopal_settings[tagline]" value="<?php echo esc_attr( $s['tagline'] ); ?>" placeholder="<?php esc_attr_e( 'A place for potters to share work and get unstuck.', 'buddy-ol-pal' ); ?>">
				<p class="description"><?php esc_html_e( 'Shows on the Join page and the community home.', 'buddy-ol-pal' ); ?></p></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Logo', 'buddy-ol-pal' ); ?></th>
			<td class="bopal-logo-field">
				<input type="hidden" name="bopal_settings[logo]" value="<?php echo (int) $logo; ?>" data-bopal-logo>
				<span data-bopal-logo-preview><?php echo $logo ? wp_get_attachment_image( $logo, 'thumbnail' ) : ''; ?></span>
				<button type="button" class="button" data-bopal-logo-choose><?php esc_html_e( 'Choose an image', 'buddy-ol-pal' ); ?></button>
				<button type="button" class="button button-link" data-bopal-logo-remove<?php echo $logo ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'buddy-ol-pal' ); ?></button>
				<p class="description"><?php esc_html_e( 'Square works best. Without one, your site icon or the first letter of the name shows.', 'buddy-ol-pal' ); ?></p>
			</td>
		</tr>
		<?php foreach ( array( 'accent' => __( 'Buttons', 'buddy-ol-pal' ), 'link' => __( 'Links', 'buddy-ol-pal' ), 'dark' => __( 'Text and the open space', 'buddy-ol-pal' ) ) as $key => $label ) : ?>
			<tr>
				<th scope="row"><label for="bopal-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
				<td><input type="text" id="bopal-<?php echo esc_attr( $key ); ?>" name="bopal_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[ $key ] ); ?>" data-bopal-color="<?php echo esc_attr( $key ); ?>" data-default-color="<?php echo esc_attr( bopal_defaults()[ $key ] ); ?>"></td>
			</tr>
		<?php endforeach; ?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Around the community', 'buddy-ol-pal' ); ?></th>
			<td><fieldset>
				<legend class="screen-reader-text"><?php esc_html_e( 'Around the community', 'buddy-ol-pal' ); ?></legend>
				<label><input type="radio" name="bopal_settings[frame]" value="app" <?php checked( $s['frame'], 'app' ); ?>> <?php esc_html_e( 'Its own top bar, like an app. Looks the same with every theme.', 'buddy-ol-pal' ); ?></label><br>
				<label><input type="radio" name="bopal_settings[frame]" value="theme" <?php checked( $s['frame'], 'theme' ); ?>> <?php esc_html_e( 'Your theme’s header and footer.', 'buddy-ol-pal' ); ?></label>
			</fieldset></td>
		</tr>
	</table>
	<div class="bopal-preview" aria-hidden="true" style="--dark:<?php echo esc_attr( $s['dark'] ); ?>;--link:<?php echo esc_attr( $s['link'] ); ?>;--accent:<?php echo esc_attr( $s['accent'] ); ?>">
		<div class="bopal-preview__bar"><span></span><b data-bopal-preview-name><?php echo esc_html( bopal_name() ); ?></b></div>
		<div class="bopal-preview__body">
			<div class="bopal-preview__nav"><i class="is-on"><?php esc_html_e( 'Home', 'buddy-ol-pal' ); ?></i><i># <?php esc_html_e( 'General', 'buddy-ol-pal' ); ?></i><i># <?php esc_html_e( 'Wins', 'buddy-ol-pal' ); ?></i></div>
			<div class="bopal-preview__post"><b><?php esc_html_e( 'First bowl off the wheel', 'buddy-ol-pal' ); ?></b><p><?php esc_html_e( 'It wobbles, and I love it.', 'buddy-ol-pal' ); ?></p><u><?php esc_html_e( 'See the photos', 'buddy-ol-pal' ); ?></u><em><?php esc_html_e( 'Reply', 'buddy-ol-pal' ); ?></em></div>
		</div>
	</div>
	</div>
	<?php
}

/**
 * Who can join, and whether the community is the site's home page.
 *
 * @param bool $setup In the setup guide: "anyone" is chosen to begin with, and a Join form is made on the spot.
 */
function bopal_join_fields( $setup = false ) {
	$s     = bopal_setting();
	$join  = $setup && 'closed' === $s['join'] ? 'open' : $s['join'];
	$form  = class_exists( 'GF_User_Registration' );
	$forms = class_exists( 'GFAPI' ) ? wp_list_pluck( GFAPI::get_forms(), 'title', 'id' ) : array();
	?>
	<ul class="bopal-choices" data-bopal-join>
		<li><label><input type="radio" name="bopal_settings[join]" value="open" <?php checked( $join, 'open' ); ?>>
			<span><strong><?php esc_html_e( 'Anyone', 'buddy-ol-pal' ); ?></strong><span><?php esc_html_e( 'A Join page asks for a name, an email and a password.', 'buddy-ol-pal' ); ?></span></span></label></li>
		<li<?php echo $form ? '' : ' class="is-off"'; ?>><label><input type="radio" name="bopal_settings[join]" value="form" <?php checked( $join, 'form' ); ?> <?php disabled( ! $form ); ?>>
			<span><strong><?php esc_html_e( 'Anyone, with a Gravity Forms form', 'buddy-ol-pal' ); ?></strong><span>
			<?php echo esc_html( $form ? __( 'Your own questions on the Join page, and payments if you sell a paid level.', 'buddy-ol-pal' ) : __( 'Needs Gravity Forms and its User Registration add-on, both active.', 'buddy-ol-pal' ) ); ?></span>
			<?php if ( $form && ( $forms || ! $setup ) ) : ?>
				<select name="bopal_settings[form_id]" aria-label="<?php esc_attr_e( 'Join form', 'buddy-ol-pal' ); ?>">
					<option value="0"><?php echo esc_html( $setup ? __( 'Make one for me', 'buddy-ol-pal' ) : __( 'Choose a form…', 'buddy-ol-pal' ) ); ?></option>
					<?php foreach ( $forms as $id => $title ) : ?>
						<option value="<?php echo (int) $id; ?>" <?php selected( (int) $s['form_id'], (int) $id ); ?>><?php echo esc_html( $title ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?></span></label></li>
		<li><label><input type="radio" name="bopal_settings[join]" value="closed" <?php checked( $join, 'closed' ); ?>>
			<span><strong><?php esc_html_e( 'Only people I add', 'buddy-ol-pal' ); ?></strong><span><?php esc_html_e( 'Add them under Users → Add User. WordPress emails them a link to set their password.', 'buddy-ol-pal' ); ?></span></span></label></li>
	</ul>
	<p><?php bopal_checkbox( 'home', __( 'Make the community this site’s home page', 'buddy-ol-pal' ) ); ?><br>
		<span class="description"><?php esc_html_e( 'Members go straight to the feed. Everyone else sees the name, the sentence about it, and Join and Log in buttons.', 'buddy-ol-pal' ); ?></span></p>
	<?php
}

/**
 * The paid level.
 */
function bopal_paid_fields() {
	$s           = bopal_setting();
	$memberships = post_type_exists( 'llms_membership' ) ? get_posts( array( 'post_type' => 'llms_membership', 'post_status' => array( 'publish', 'private' ), 'posts_per_page' => 100, 'orderby' => 'title', 'order' => 'ASC' ) ) : array();
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Paid level', 'buddy-ol-pal' ); ?></th>
			<td><?php bopal_checkbox( 'paid', __( 'Offer a paid level next to plain membership', 'buddy-ol-pal' ) ); ?>
				<p class="description"><?php esc_html_e( 'Those members get a badge and open Library items you mark for them. You can also give someone the level on their screen under Users.', 'buddy-ol-pal' ); ?></p></td>
		</tr>
		<tr data-bopal-paid>
			<th scope="row"><label for="bopal-paid-label"><?php esc_html_e( 'Its name', 'buddy-ol-pal' ); ?></label></th>
			<td><input type="text" id="bopal-paid-label" name="bopal_settings[paid_label]" value="<?php echo esc_attr( $s['paid_label'] ); ?>" maxlength="30"></td>
		</tr>
		<tr data-bopal-paid>
			<th scope="row"><label for="bopal-paid-price"><?php esc_html_e( 'Price, in words', 'buddy-ol-pal' ); ?></label></th>
			<td><input type="text" id="bopal-paid-price" name="bopal_settings[paid_price]" value="<?php echo esc_attr( $s['paid_price'] ); ?>" placeholder="<?php esc_attr_e( '$79 a year', 'buddy-ol-pal' ); ?>">
				<p class="description"><?php esc_html_e( 'Shown on locked Library items. The amount charged is set in the Join form or the LifterLMS membership.', 'buddy-ol-pal' ); ?></p></td>
		</tr>
		<?php if ( class_exists( 'GFForms' ) ) : ?>
			<tr data-bopal-paid>
				<th scope="row"><label for="bopal-paid-period"><?php esc_html_e( 'One payment lasts', 'buddy-ol-pal' ); ?></label></th>
				<td><select id="bopal-paid-period" name="bopal_settings[paid_period]">
					<option value="month" <?php selected( $s['paid_period'], 'month' ); ?>><?php esc_html_e( 'A month', 'buddy-ol-pal' ); ?></option>
					<option value="year" <?php selected( $s['paid_period'], 'year' ); ?>><?php esc_html_e( 'A year', 'buddy-ol-pal' ); ?></option>
				</select>
				<p class="description"><?php esc_html_e( 'For payments through the Join form.', 'buddy-ol-pal' ); ?></p></td>
			</tr>
		<?php endif; ?>
		<?php if ( class_exists( 'LifterLMS' ) ) : ?>
			<tr data-bopal-paid>
				<th scope="row"><?php esc_html_e( 'LifterLMS memberships that include it', 'buddy-ol-pal' ); ?></th>
				<td><input type="hidden" name="bopal_settings[paid_memberships][]" value="0">
					<?php foreach ( $memberships as $membership ) : ?>
						<label><input type="checkbox" name="bopal_settings[paid_memberships][]" value="<?php echo (int) $membership->ID; ?>" <?php checked( in_array( $membership->ID, (array) $s['paid_memberships'], true ) ); ?>> <?php echo esc_html( $membership->post_title ); ?></label><br>
					<?php endforeach; ?>
					<?php if ( ! $memberships ) : ?>
						<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=llms_membership' ) ); ?>"><?php esc_html_e( 'Create a membership', 'buddy-ol-pal' ); ?></a>
					<?php endif; ?></td>
			</tr>
		<?php endif; ?>
	</table>
	<?php
}

/* ---------- The Join form ---------- */

/**
 * What the chosen Join form can and can't do yet, and buttons to fix it.
 */
function bopal_join_form_status() {
	if ( ! function_exists( 'bopal_join_field' ) || ! class_exists( 'GF_User_Registration' ) ) {
		return;
	}
	$form   = GFAPI::get_form( (int) bopal_setting( 'form_id' ) );
	$button = function ( $what, $label ) {
		printf( '<a class="button" href="%1$s">%2$s</a> ', esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'bopal_join_form', 'do' => $what ), admin_url( 'admin-post.php' ) ), 'bopal_join_form' ) ), esc_html( $label ) );
	};
	echo '<div class="bopal-card"><h2>' . esc_html__( 'The Join form', 'buddy-ol-pal' ) . '</h2>';
	if ( $form ) {
		$rows = array(
			array( bopal_join_has_feed( $form ), __( 'It creates accounts.', 'buddy-ol-pal' ), __( 'It doesn’t create accounts yet: it has no User Registration feed.', 'buddy-ol-pal' ) ),
		);
		if ( bopal_setting( 'paid' ) ) {
			$rows[] = array( bopal_join_field( $form, 'plan' ) && bopal_join_can_pay( $form ), __( 'It takes payments for the paid level.', 'buddy-ol-pal' ), __( 'It can’t take payments yet, so nobody is offered the paid level. It needs a plan question, a price, and a feed from a Gravity Forms payment add-on such as Stripe. Forms made here while the paid level is on have the first two.', 'buddy-ol-pal' ) );
		}
		echo '<ul class="bopal-checks">';
		foreach ( $rows as list( $ok, $yes, $no ) ) {
			printf( '<li><span class="dashicons dashicons-%1$s" aria-hidden="true"></span> %2$s</li>', $ok ? 'yes-alt' : 'warning', esc_html( $ok ? $yes : $no ) );
		}
		echo '</ul><p>';
		printf( '<a class="button" href="%1$s">%2$s</a> ', esc_url( admin_url( 'admin.php?page=gf_edit_forms&id=' . $form['id'] ) ), esc_html__( 'Edit the form', 'buddy-ol-pal' ) );
		if ( ! bopal_join_has_feed( $form ) ) {
			$button( 'feed', __( 'Add the account feed', 'buddy-ol-pal' ) );
		}
		echo '</p>';
	}
	echo '<p>';
	$button( 'create', $form ? __( 'Make a new Join form', 'buddy-ol-pal' ) : __( 'Make a Join form', 'buddy-ol-pal' ) );
	echo '</p></div>';
}

add_action(
	'admin_post_bopal_join_form',
	function () {
		check_admin_referer( 'bopal_join_form' );
		if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'bopal_join_create_form' ) || ! GFCommon::current_user_can_any( 'gravityforms_edit_forms' ) ) {
			wp_die( esc_html__( 'You aren’t allowed to do that.', 'buddy-ol-pal' ), 403 );
		}
		if ( 'feed' === sanitize_key( wp_unslash( $_GET['do'] ?? '' ) ) ) {
			$form   = GFAPI::get_form( (int) bopal_setting( 'form_id' ) );
			$result = $form && ! bopal_join_has_feed( $form ) ? bopal_join_add_feed( $form ) : 0;
			$text   = __( 'The form creates accounts now.', 'buddy-ol-pal' );
		} else {
			$result = bopal_join_create_form();
			$text   = __( 'Your Join form is ready and in use.', 'buddy-ol-pal' );
			if ( ! is_wp_error( $result ) ) {
				bopal_save_settings( array( 'form_id' => $result, 'join' => 'form' ) + bopal_setting() );
			}
		}
		bopal_admin_message( is_wp_error( $result ) ? $result->get_error_message() : $text, is_wp_error( $result ) ? 'error' : 'success', 'joining' );
	}
);

/**
 * Goes back to the settings with a message.
 *
 * @param string $text Message.
 * @param string $type success or error.
 * @param string $tab  Tab to go back to.
 */
function bopal_admin_message( $text, $type = 'success', $tab = 'overview' ) {
	add_settings_error( 'bopal_settings', 'bopal', $text, $type );
	set_transient( 'settings_errors', get_settings_errors(), 30 );
	wp_safe_redirect( bopal_admin_url( array( 'tab' => $tab, 'settings-updated' => 'true' ) ) );
	exit;
}

// Signing up depends on email, and many new sites can't send any.
add_action(
	'admin_post_bopal_test_email',
	function () {
		check_admin_referer( 'bopal_test_email' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You aren’t allowed to do that.', 'buddy-ol-pal' ), 403 );
		}
		$to = wp_get_current_user()->user_email;
		/* translators: %s: community name */
		$sent = wp_mail( $to, sprintf( __( 'Test email from %s', 'buddy-ol-pal' ), bopal_name() ), __( 'It works: new members will get their confirmation emails.', 'buddy-ol-pal' ) );
		bopal_admin_message(
			$sent
				/* translators: %s: email address */
				? sprintf( __( 'WordPress sent a test email to %s. If it doesn’t arrive, or lands in spam, connect an email service with a mail plugin before you invite people.', 'buddy-ol-pal' ), $to )
				: __( 'WordPress couldn’t send the email, so nobody can finish signing up. Connect an email service with a mail plugin first.', 'buddy-ol-pal' ),
			$sent ? 'success' : 'error'
		);
	}
);

/* ---------- The screen ---------- */

/**
 * The tabs: key => title. Each one with settings is its own form; saving it leaves the other tabs' settings alone.
 *
 * @return array<string, string>
 */
function bopal_settings_tabs() {
	return array(
		'overview' => __( 'Overview', 'buddy-ol-pal' ),
		'look'     => __( 'Name and look', 'buddy-ol-pal' ),
		'joining'  => __( 'Joining', 'buddy-ol-pal' ),
		'paid'     => __( 'Paid level', 'buddy-ol-pal' ),
		'addons'   => __( 'Add-ons', 'buddy-ol-pal' ),
	);
}

/**
 * Prints the settings, or the way to get the community running again.
 */
function bopal_settings_page() {
	echo '<div class="wrap bopal-admin">';
	echo '<h1>' . esc_html( bopal_name() ) . '</h1>';
	if ( bopal_is_live() ) {
		$tabs = bopal_settings_tabs();
		$tab  = sanitize_key( wp_unslash( $_GET['tab'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which tab to show.
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'overview';
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Community settings', 'buddy-ol-pal' ) . '">';
		foreach ( $tabs as $key => $title ) {
			printf( '<a class="nav-tab%1$s" href="%2$s"%3$s>%4$s</a>', $key === $tab ? ' nav-tab-active' : '', esc_url( bopal_admin_url( 'overview' === $key ? array() : array( 'tab' => $key ) ) ), $key === $tab ? ' aria-current="page"' : '', esc_html( $title ) );
		}
		echo '</nav>';
		settings_errors(); // Ours, and the "Settings saved" that WordPress adds.
		if ( 'form' === bopal_setting( 'join' ) && ! ( function_exists( 'bopal_join_form' ) && bopal_join_form() ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Nobody can join right now: the Join form is missing or switched off, or Gravity Forms and its User Registration add-on aren’t both active. Bring it back, or choose another way to join.', 'buddy-ol-pal' ) . ' <a href="' . esc_url( bopal_admin_url( array( 'tab' => 'joining' ) ) ) . '">' . esc_html__( 'Joining', 'buddy-ol-pal' ) . '</a></p></div>';
		}
		call_user_func( 'bopal_settings_' . $tab );
	} else {
		settings_errors();
		bopal_settings_off();
	}
	echo '<p class="bopal-credit">' . wp_kses(
		/* translators: %s: address of the WP Minute */
		sprintf( __( 'A plugin by Matt Medeiros. Check out <a href="%s" target="_blank" rel="noopener">the WP Minute</a> to listen to his podcast.', 'buddy-ol-pal' ), 'https://thewpminute.com/' ),
		array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) )
	) . '</p></div>';
}

/**
 * In place of the tabs while a required plugin is off: the plugins, and one button.
 */
function bopal_settings_off() {
	echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Your community is switched off until these plugins are active. Nothing is lost.', 'buddy-ol-pal' ) . '</p></div>';
	echo '<form class="bopal-setup__card" data-bopal-install method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bopal_setup"><input type="hidden" name="step" value="plugins">';
	wp_nonce_field( 'bopal_setup' );
	bopal_plugin_rows();
	bopal_setup_buttons( __( 'Turn the community back on', 'buddy-ol-pal' ) );
	echo '</form>';
}

/**
 * Overview: the way in, and where to manage things.
 */
function bopal_settings_overview() {
	$done = ! empty( $_GET['done'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a greeting.
	$mail = wp_nonce_url( admin_url( 'admin-post.php?action=bopal_test_email' ), 'bopal_test_email' );
	?>
	<div class="bopal-card bopal-hello<?php echo $done ? ' is-new' : ''; ?>">
		<?php if ( $done ) : ?>
			<h2><?php esc_html_e( 'Your community is open', 'buddy-ol-pal' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Write the first post, so nobody walks into an empty room.', 'buddy-ol-pal' ); ?></li>
				<?php if ( 'closed' === bopal_setting( 'join' ) ) : ?>
					<li><a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add your first members.', 'buddy-ol-pal' ); ?></a></li>
				<?php else : ?>
					<li><?php esc_html_e( 'Send yourself a test email: joining depends on it.', 'buddy-ol-pal' ); ?></li>
					<li><?php esc_html_e( 'Share your Join page:', 'buddy-ol-pal' ); ?> <a href="<?php echo esc_url( bopal_join_url() ); ?>"><?php echo esc_html( bopal_join_url() ); ?></a></li>
				<?php endif; ?>
			</ol>
		<?php endif; ?>
		<p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( bopal_board_url() ); ?>"><?php esc_html_e( 'Open the community', 'buddy-ol-pal' ); ?></a>
			<a class="button button-hero" href="<?php echo esc_url( $mail ); ?>"><?php esc_html_e( 'Send me a test email', 'buddy-ol-pal' ); ?></a>
		</p>
	</div>
	<div class="bopal-card"><h2><?php esc_html_e( 'Manage', 'buddy-ol-pal' ); ?></h2>
		<ul>
			<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . bbp_get_forum_post_type() ) ); ?>"><?php esc_html_e( 'Spaces', 'buddy-ol-pal' ); ?></a> <?php esc_html_e( '(bbPress calls them forums)', 'buddy-ol-pal' ); ?></li>
			<li><a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . bbp_get_forum_post_type() ) ); ?>"><?php esc_html_e( 'Add a space', 'buddy-ol-pal' ); ?></a></li>
			<li><a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>"><?php esc_html_e( 'Members', 'buddy-ol-pal' ); ?></a></li>
			<?php if ( bp_is_active( 'xprofile' ) ) : ?>
				<li><a href="<?php echo esc_url( admin_url( 'users.php?page=bp-profile-setup' ) ); ?>"><?php esc_html_e( 'Profile fields', 'buddy-ol-pal' ); ?></a></li>
			<?php endif; ?>
			<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . bp_get_email_post_type() ) ); ?>"><?php esc_html_e( 'Emails', 'buddy-ol-pal' ); ?></a></li>
		</ul>
		<p class="description"><?php esc_html_e( 'To add to the Library, open a post or page and choose Members under “Who can see this?”.', 'buddy-ol-pal' ); ?></p>
	</div>
	<form class="bopal-card" method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'bopal' ); ?>
		<h2><?php esc_html_e( 'If you delete this plugin', 'buddy-ol-pal' ); ?></h2>
		<p><?php esc_html_e( 'Its settings are always deleted. It normally keeps which Library items are for members, who has the paid level, likes and course links, so installing it again picks up where you left off.', 'buddy-ol-pal' ); ?></p>
		<p><?php bopal_checkbox( 'erase', __( 'Delete those too', 'buddy-ol-pal' ) ); ?><br>
			<span class="description"><?php esc_html_e( 'This can’t be undone. Spaces, posts, profiles and messages stay in bbPress and BuddyPress either way.', 'buddy-ol-pal' ); ?></span></p>
		<?php submit_button( __( 'Save changes', 'buddy-ol-pal' ), 'secondary' ); ?>
	</form>
	<?php
}

/**
 * Name and look, and the house rules.
 */
function bopal_settings_look() {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'bopal' ); ?>
		<div class="bopal-card"><h2><?php esc_html_e( 'Name and look', 'buddy-ol-pal' ); ?></h2><?php bopal_look_fields(); ?></div>
		<div class="bopal-card"><h2><label for="bopal-rules"><?php esc_html_e( 'House rules', 'buddy-ol-pal' ); ?></label></h2>
			<p class="description"><?php esc_html_e( 'One per line, next to the feed. Leave empty to hide them.', 'buddy-ol-pal' ); ?></p>
			<textarea id="bopal-rules" name="bopal_settings[rules]" rows="4" class="large-text"><?php echo esc_textarea( bopal_setting( 'rules' ) ); ?></textarea></div>
		<?php submit_button( __( 'Save changes', 'buddy-ol-pal' ) ); ?>
	</form>
	<?php
}

/**
 * Joining, and the state of the Join form.
 */
function bopal_settings_joining() {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'bopal' ); ?>
		<div class="bopal-card"><h2><?php esc_html_e( 'Who can join?', 'buddy-ol-pal' ); ?></h2><?php bopal_join_fields(); ?></div>
		<?php submit_button( __( 'Save changes', 'buddy-ol-pal' ) ); ?>
	</form>
	<?php
	bopal_join_form_status();
}

/**
 * The paid level.
 */
function bopal_settings_paid() {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'bopal' ); ?>
		<div class="bopal-card"><h2><?php esc_html_e( 'Paid level', 'buddy-ol-pal' ); ?></h2><?php bopal_paid_fields(); ?></div>
		<?php submit_button( __( 'Save changes', 'buddy-ol-pal' ) ); ?>
	</form>
	<?php
}

/**
 * The optional plugins.
 */
function bopal_settings_addons() {
	?>
	<form class="bopal-card" data-bopal-install method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h2><?php esc_html_e( 'Add-ons', 'buddy-ol-pal' ); ?></h2>
		<input type="hidden" name="action" value="bopal_setup"><input type="hidden" name="step" value="plugins">
		<?php wp_nonce_field( 'bopal_setup' ); ?>
		<?php if ( bopal_plugin_rows( true ) ) : ?>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Install the ticked ones', 'buddy-ol-pal' ); ?></button></p>
		<?php endif; ?>
	</form>
	<?php
}
