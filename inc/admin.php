<?php
/**
 * In wp-admin: the Community menu (the setup guide, then the settings), notices, and the paid level on a user's screen.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/**
 * An address of the plugin's screen.
 *
 * @param array $args Query arguments, such as array( 'step' => 'look' ).
 */
function bopal_admin_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'admin.php?page=buddy-ol-pal' ) );
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Community', 'buddy-ol-pal' ), __( 'Community', 'buddy-ol-pal' ), 'manage_options', 'buddy-ol-pal', get_option( 'bopal_ready' ) ? 'bopal_settings_page' : 'bopal_setup_page', 'dashicons-groups' );
		// The same screen, for owners who look under Settings first. An address as the slug makes it a plain link.
		add_options_page( __( 'Buddy Ol’ Pal', 'buddy-ol-pal' ), __( 'Buddy Ol’ Pal', 'buddy-ol-pal' ), 'manage_options', 'admin.php?page=buddy-ol-pal' );
	}
);

/**
 * Whether this is the plugin's own screen.
 */
function bopal_is_admin_page() {
	return 'buddy-ol-pal' === sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen.
}

// Right after activation: the setup guide.
add_action(
	'admin_init',
	function () {
		if ( ! get_option( 'bopal_open_setup' ) || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_option( 'bopal_open_setup' );
		if ( ! bopal_is_admin_page() && ! get_option( 'bopal_ready' ) ) {
			wp_safe_redirect( bopal_admin_url() );
			exit;
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( BOPAL_FILE ),
	fn( $links ) => array_merge( array( '<a href="' . esc_url( bopal_admin_url() ) . '">' . esc_html( get_option( 'bopal_ready' ) ? __( 'Settings', 'buddy-ol-pal' ) : __( 'Set up', 'buddy-ol-pal' ) ) . '</a>' ), $links )
);

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) || bopal_is_admin_page() ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! get_option( 'bopal_ready' ) ) {
			if ( $screen && in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
				printf( '<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>', esc_html__( 'Buddy Ol’ Pal is active. Your community isn’t set up yet.', 'buddy-ol-pal' ), esc_url( bopal_admin_url() ), esc_html__( 'Open the setup guide', 'buddy-ol-pal' ) );
			}
		} elseif ( ! bopal_requirements_met() ) {
			printf( '<div class="notice notice-error"><p>%1$s <a href="%2$s">%3$s</a></p></div>', esc_html__( 'Your community is switched off, because bbPress or BuddyPress isn’t active or is out of date. Nothing is lost.', 'buddy-ol-pal' ), esc_url( bopal_admin_url() ), esc_html__( 'Turn it back on', 'buddy-ol-pal' ) );
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	function () {
		if ( ! bopal_is_admin_page() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'bopal-admin', BOPAL_URL . 'assets/admin.css', array(), bopal_asset_version( 'admin.css' ) );
		wp_enqueue_script( 'bopal-admin', BOPAL_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker', 'wp-a11y' ), bopal_asset_version( 'admin.js' ), true );
		wp_localize_script(
			'bopal-admin',
			'bopalAdmin',
			array(
				'ajax'       => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'bopal_install' ),
				'next'       => bopal_admin_url( get_option( 'bopal_ready' ) ? ( bopal_is_live() ? array( 'tab' => 'addons' ) : array() ) : array( 'step' => 'look' ) ),
				'working'    => __( 'Installing…', 'buddy-ol-pal' ),
				'activating' => __( 'Activating…', 'buddy-ol-pal' ),
				'done'       => __( 'Active', 'buddy-ol-pal' ),
				'failed'     => __( 'That didn’t work. Check your connection and try again.', 'buddy-ol-pal' ),
				'choose'     => __( 'Choose a logo', 'buddy-ol-pal' ),
			)
		);
	}
);

/* ---------- The paid level on a user's screen ---------- */

/**
 * Prints the level fields.
 *
 * @param WP_User $user User being edited.
 */
function bopal_user_level_fields( $user ) {
	if ( ! bopal_setting( 'paid' ) || ! current_user_can( 'promote_users' ) ) {
		return;
	}
	$until = (int) get_user_meta( $user->ID, 'bopal_plan_until', true );
	$plan  = 'paid' === get_user_meta( $user->ID, 'bopal_plan', true ) && ( ! $until || $until > time() ) ? 'paid' : 'free';
	wp_nonce_field( 'bopal_level', 'bopal_level_nonce' );
	?>
	<h2><?php esc_html_e( 'Community', 'buddy-ol-pal' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="bopal_plan"><?php esc_html_e( 'Level', 'buddy-ol-pal' ); ?></label></th>
			<td>
				<select name="bopal_plan" id="bopal_plan">
					<option value="free"><?php esc_html_e( 'Member', 'buddy-ol-pal' ); ?></option>
					<option value="paid" <?php selected( $plan, 'paid' ); ?>><?php echo esc_html( bopal_setting( 'paid_label' ) ); ?></option>
				</select>
				<?php if ( 'free' === $plan && bopal_is_live() && bopal_is_paid( $user->ID ) ) : ?>
					<?php /* translators: %s: name of the paid level */ ?>
					<p class="description"><?php echo esc_html( sprintf( __( 'Has %s through a LifterLMS membership.', 'buddy-ol-pal' ), bopal_setting( 'paid_label' ) ) ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="bopal_plan_until"><?php esc_html_e( 'Level ends on', 'buddy-ol-pal' ); ?></label></th>
			<td><input type="date" name="bopal_plan_until" id="bopal_plan_until" value="<?php echo esc_attr( 'paid' === $plan && $until ? wp_date( 'Y-m-d', $until ) : '' ); ?>">
				<p class="description"><?php esc_html_e( 'Leave empty for no end.', 'buddy-ol-pal' ); ?></p></td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'bopal_user_level_fields' );
add_action( 'edit_user_profile', 'bopal_user_level_fields' );

/**
 * Saves the level fields.
 *
 * @param int $user_id User.
 */
function bopal_save_user_level( $user_id ) {
	if ( ! isset( $_POST['bopal_plan'] ) || ! current_user_can( 'promote_users' ) || ! current_user_can( 'edit_user', $user_id ) || ! check_admin_referer( 'bopal_level', 'bopal_level_nonce' ) ) {
		return;
	}
	$date = sanitize_text_field( wp_unslash( $_POST['bopal_plan_until'] ?? '' ) );
	$day  = preg_match( '/^\d{4}-\d\d-\d\d$/', $date ) ? date_create_immutable( $date . ' 23:59:59', wp_timezone() ) : false;
	bopal_set_plan( $user_id, 'paid' === $_POST['bopal_plan'] ? 'paid' : 'free', $day ? $day->getTimestamp() : 0 );
}
add_action( 'personal_options_update', 'bopal_save_user_level' );
add_action( 'edit_user_profile_update', 'bopal_save_user_level' );
