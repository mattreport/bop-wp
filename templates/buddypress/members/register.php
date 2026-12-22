<?php
/**
 * Join: name, email and password, in one card (inc/signup.php). BuddyPress checks and saves the form, so its field names
 * and hooks are used, and other plugins' signup fields still appear. With a Join form chosen in the settings, that form
 * shows here instead.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_step   = bp_get_current_signup_step();
$bopal_name   = 'field_' . bp_xprofile_fullname_field_id();
$bopal_errors = (array) ( buddypress()->signup->errors ?? array() );
$bopal_error  = function ( $key ) use ( $bopal_errors ) {
	if ( ! empty( $bopal_errors[ $key ] ) ) {
		echo '<small class="bopal-field__error" id="error-' . esc_attr( $key ) . '">' . esc_html( wp_strip_all_tags( $bopal_errors[ $key ] ) ) . '</small>';
	}
};
// phpcs:disable WordPress.Security.NonceVerification.Missing -- shows what was typed; BuddyPress checked the nonce.
$bopal_typed = fn( $key ) => sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) );
// phpcs:enable
?>
<?php bp_nouveau_signup_hook( 'before', 'page' ); ?>
<div class="bopal-join" id="register-page">
	<?php if ( function_exists( 'bopal_join_form' ) && bopal_join_form() ) : ?>
		<?php bopal_render_join_form(); ?>
	<?php elseif ( 'completed-confirmation' === $bopal_step ) : ?>
		<div class="bopal-join__done">
			<h1><?php esc_html_e( 'Check your email', 'buddy-ol-pal' ); ?></h1>
			<?php /* translators: %s: email address */ ?>
			<p><?php echo wp_kses( sprintf( __( 'We sent a link to %s. Open it to confirm it’s you, and you’re in.', 'buddy-ol-pal' ), '<strong>' . esc_html( $bopal_typed( 'signup_email' ) ) . '</strong>' ), array( 'strong' => array() ) ); ?></p>
			<p class="bopal-join__small"><?php esc_html_e( 'Not there in a minute? Check your spam folder.', 'buddy-ol-pal' ); ?></p>
		</div>
	<?php elseif ( 'request-details' === $bopal_step && 'closed' !== bopal_setting( 'join' ) ) : ?>
		<?php /* translators: %s: community name */ ?>
		<h1><?php echo esc_html( sprintf( __( 'Join %s', 'buddy-ol-pal' ), bopal_name() ) ); ?></h1>
		<?php if ( bopal_setting( 'tagline' ) ) : ?>
			<p class="bopal-join__intro"><?php echo esc_html( bopal_setting( 'tagline' ) ); ?></p>
		<?php endif; ?>
		<?php bp_nouveau_template_notices(); ?>
		<?php $bopal_error( 'signup_username' ); ?>
		<form name="signup_form" id="signup-form" method="post" action="">
			<?php bp_nouveau_signup_hook( 'before', 'account_details' ); ?>
			<label class="bopal-field"><span><?php esc_html_e( 'Name', 'buddy-ol-pal' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $bopal_name ); ?>" value="<?php echo esc_attr( $bopal_typed( $bopal_name ) ); ?>" required autocomplete="name" maxlength="100">
				<?php $bopal_error( $bopal_name ); ?></label>
			<label class="bopal-field"><span><?php esc_html_e( 'Email', 'buddy-ol-pal' ); ?></span>
				<input type="email" name="signup_email" value="<?php echo esc_attr( $bopal_typed( 'signup_email' ) ); ?>" required autocomplete="email">
				<?php $bopal_error( 'signup_email' ); ?></label>
			<label class="bopal-field"><span><?php esc_html_e( 'Password', 'buddy-ol-pal' ); ?></span>
				<input type="password" name="signup_password" required minlength="8" autocomplete="new-password">
				<small><?php esc_html_e( 'At least 8 characters.', 'buddy-ol-pal' ); ?></small>
				<?php $bopal_error( 'signup_password' ); ?></label>
			<?php bp_nouveau_signup_hook( 'after', 'account_details' ); ?>
			<?php
			// Other profile fields the owner put on the signup form (Users → Profile Fields → Signup Fields).
			$bopal_ids = array( bp_xprofile_fullname_field_id() );
			if ( bp_nouveau_has_signup_xprofile_fields( true ) ) :
				while ( bp_profile_groups() ) :
					bp_the_profile_group();
					while ( bp_profile_fields() ) :
						bp_the_profile_field();
						if ( bp_xprofile_fullname_field_id() === (int) bp_get_the_profile_field_id() ) {
							continue;
						}
						$bopal_ids[] = (int) bp_get_the_profile_field_id();
						?>
						<div class="bopal-field bopal-field--extra"><fieldset><?php bp_xprofile_create_field_type( bp_get_the_profile_field_type() )->edit_field_html(); ?></fieldset></div>
						<?php
					endwhile;
				endwhile;
			endif;
			?>
			<input type="hidden" name="signup_profile_field_ids" value="<?php echo esc_attr( implode( ',', array_unique( $bopal_ids ) ) ); ?>">
			<input type="hidden" name="bopal_signup" value="1">
			<?php
			if ( bp_signup_requires_privacy_policy_acceptance() ) {
				bp_nouveau_signup_privacy_policy_acceptance_section();
			}
			wp_nonce_field( 'bp_new_signup' );
			bp_nouveau_signup_hook( 'before', 'submit' );
			?>
			<button type="submit" class="bopal-button" name="signup_submit" value="1"><?php esc_html_e( 'Create my account', 'buddy-ol-pal' ); ?></button>
		</form>
		<p class="bopal-join__foot"><?php esc_html_e( 'Already a member?', 'buddy-ol-pal' ); ?> <a href="<?php echo esc_url( bopal_login_url( bopal_board_url() ) ); ?>"><?php esc_html_e( 'Log in', 'buddy-ol-pal' ); ?></a></p>
	<?php elseif ( 'form' === bopal_setting( 'join' ) ) : ?>
		<?php // The chosen form is gone or Gravity Forms is off. The built-in form would let people in without what it asks for. ?>
		<div class="bopal-join__done">
			<h1><?php esc_html_e( 'Joining is paused', 'buddy-ol-pal' ); ?></h1>
			<p><?php esc_html_e( 'New members can’t sign up right now. Please try again later. Already have an account? Log in.', 'buddy-ol-pal' ); ?></p>
			<p><a class="bopal-button" href="<?php echo esc_url( bopal_login_url( bopal_board_url() ) ); ?>"><?php esc_html_e( 'Log in', 'buddy-ol-pal' ); ?></a></p>
		</div>
	<?php else : ?>
		<div class="bopal-join__done">
			<h1><?php esc_html_e( 'By invitation', 'buddy-ol-pal' ); ?></h1>
			<?php /* translators: %s: community name */ ?>
			<p><?php echo esc_html( sprintf( __( 'New members are added to %s by its team. Already have an account? Log in.', 'buddy-ol-pal' ), bopal_name() ) ); ?></p>
			<p><a class="bopal-button" href="<?php echo esc_url( bopal_login_url( bopal_board_url() ) ); ?>"><?php esc_html_e( 'Log in', 'buddy-ol-pal' ); ?></a></p>
		</div>
	<?php endif; ?>
</div>
<?php bp_nouveau_signup_hook( 'after', 'page' ); ?>
