<?php
/**
 * Edit profile: the member's one account screen. Photo, the public profile (name, headline, location, website, about),
 * email and password, and email alerts, saved together by inc/profiles.php; the photo saves on its own as soon as it's
 * cropped. BuddyPress's own settings pages lead here.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_id     = bp_displayed_user_id();
$bopal_user   = get_userdata( $bopal_id );
$bopal_value  = function ( $name ) use ( $bopal_id ) {
	$field = xprofile_get_field_id_from_name( $name );
	return $field ? html_entity_decode( stripslashes( (string) BP_XProfile_ProfileData::get_value_byid( $field, $bopal_id ) ), ENT_QUOTES ) : '';
};
$bopal_alerts = bopal_account_alerts();
$bopal_photo  = bp_members_get_user_url( $bopal_id, bp_members_get_path_chunks( array( bp_get_profile_slug(), 'change-avatar' ) ) );
$bopal_next   = bopal_is_welcome_step() ? bopal_welcome_next( $bopal_id ) : null;
?>
<div class="bopal-account-screen<?php echo $bopal_next ? ' bopal-account-screen--welcome' : ''; ?>">
	<?php if ( $bopal_next ) : ?>
		<?php // A new member lands here after confirming their email: a photo and a headline, both optional. ?>
		<header class="bopal-welcome">
			<?php /* translators: %s: member first name */ ?>
			<h2 class="screen-heading"><?php echo esc_html( sprintf( __( 'Welcome, %s', 'buddy-ol-pal' ), $bopal_user->first_name ? $bopal_user->first_name : $bopal_user->display_name ) ); ?></h2>
			<?php if ( ! empty( $bopal_next['note'] ) ) : ?>
				<p class="bopal-welcome__course"><?php echo esc_html( $bopal_next['note'] ); ?></p>
			<?php endif; ?>
			<p><?php esc_html_e( 'Add a photo and a line about you so members know who they’re talking to. Both are optional.', 'buddy-ol-pal' ); ?></p>
		</header>
	<?php else : ?>
		<h2 class="screen-heading"><?php esc_html_e( 'Edit profile', 'buddy-ol-pal' ); ?></h2>
	<?php endif; ?>
	<?php bp_nouveau_template_notices(); ?>

	<section class="bopal-account-card bopal-account-photo" aria-labelledby="bopal-photo-title">
		<h3 id="bopal-photo-title"><?php esc_html_e( 'Photo', 'buddy-ol-pal' ); ?></h3>
		<div class="bopal-account-photo__now">
			<?php echo bopal_board_avatar( $bopal_id, 72 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
			<p><?php esc_html_e( 'Shows next to everything you post. Drop an image below or tap to choose one, then crop it.', 'buddy-ol-pal' ); ?></p>
		</div>
		<?php if ( ! (int) bp_get_option( 'bp-disable-avatar-uploads' ) ) : ?>
			<?php // Without JavaScript this is BuddyPress's plain upload form on the Photo screen; the uploader replaces it. ?>
			<form action="<?php echo esc_url( $bopal_photo ); ?>" method="post" id="avatar-upload-form" class="standard-form" enctype="multipart/form-data">
				<?php wp_nonce_field( 'bp_avatar_upload' ); ?>
				<p id="avatar-upload">
					<label for="file" class="bp-screen-reader-text"><?php esc_html_e( 'Select an image', 'buddy-ol-pal' ); ?></label>
					<input type="file" name="file" id="file" />
					<input type="submit" name="upload" id="upload" value="<?php esc_attr_e( 'Upload', 'buddy-ol-pal' ); ?>" />
					<input type="hidden" name="action" id="action" value="bp_avatar_upload" />
				</p>
			</form>
			<?php bp_avatar_get_templates(); ?>
			<?php if ( bp_get_user_has_avatar( $bopal_id ) ) : ?>
				<p class="bopal-account-photo__remove"><a href="<?php bp_avatar_delete_link(); ?>"><?php esc_html_e( 'Remove photo', 'buddy-ol-pal' ); ?></a></p>
			<?php endif; ?>
		<?php endif; ?>
	</section>

	<?php if ( $bopal_next ) : ?>
		<form class="bopal-account-form bopal-welcome__form" method="post" action="">
			<?php wp_nonce_field( 'bopal_account', 'bopal_account_nonce' ); ?>
			<input type="hidden" name="bopal_account" value="1">
			<input type="hidden" name="bopal_welcome" value="1">
			<section class="bopal-account-card" aria-labelledby="bopal-headline-title">
				<h3 id="bopal-headline-title"><?php esc_html_e( 'Headline', 'buddy-ol-pal' ); ?></h3>
				<p class="bopal-account-card__note"><?php esc_html_e( 'Shows under your name on posts.', 'buddy-ol-pal' ); ?></p>
				<label class="bopal-field"><span class="screen-reader-text"><?php esc_html_e( 'Headline', 'buddy-ol-pal' ); ?></span>
					<input type="text" name="bopal_headline" value="<?php echo esc_attr( $bopal_value( 'Headline' ) ); ?>" maxlength="80" placeholder="<?php esc_attr_e( 'Potter and teacher, Portland', 'buddy-ol-pal' ); ?>"></label>
			</section>
			<div class="bopal-account-save">
				<button type="submit" class="bopal-account-save__button"><?php echo esc_html( $bopal_next['label'] ); ?></button>
				<a class="bopal-welcome__skip" href="<?php echo esc_url( $bopal_next['url'] ); ?>"><?php esc_html_e( 'Skip for now', 'buddy-ol-pal' ); ?></a>
			</div>
		</form>
	</div>
		<?php
		return;
	endif;
	?>

	<form class="bopal-account-form" method="post" action="">
		<?php wp_nonce_field( 'bopal_account', 'bopal_account_nonce' ); ?>
		<input type="hidden" name="bopal_account" value="1">

		<section class="bopal-account-card" aria-labelledby="bopal-about-title">
			<h3 id="bopal-about-title"><?php esc_html_e( 'About you', 'buddy-ol-pal' ); ?></h3>
			<p class="bopal-account-card__note"><?php esc_html_e( 'Members see this on your profile.', 'buddy-ol-pal' ); ?></p>
			<label class="bopal-field"><span><?php esc_html_e( 'Name', 'buddy-ol-pal' ); ?></span>
				<input type="text" name="bopal_name" value="<?php echo esc_attr( $bopal_user->display_name ); ?>" required autocomplete="name"></label>
			<label class="bopal-field"><span><?php esc_html_e( 'Headline', 'buddy-ol-pal' ); ?></span>
				<input type="text" name="bopal_headline" value="<?php echo esc_attr( $bopal_value( 'Headline' ) ); ?>" maxlength="80" placeholder="<?php esc_attr_e( 'Potter and teacher, Portland', 'buddy-ol-pal' ); ?>"></label>
			<div class="bopal-field-row">
				<label class="bopal-field"><span><?php esc_html_e( 'Location', 'buddy-ol-pal' ); ?></span>
					<input type="text" name="bopal_location" value="<?php echo esc_attr( $bopal_value( 'Location' ) ); ?>" autocomplete="address-level2"></label>
				<label class="bopal-field"><span><?php esc_html_e( 'Website', 'buddy-ol-pal' ); ?></span>
					<input type="url" name="bopal_website" value="<?php echo esc_attr( $bopal_value( 'Website' ) ); ?>" inputmode="url" autocomplete="url" placeholder="https://"></label>
			</div>
			<label class="bopal-field"><span><?php esc_html_e( 'About', 'buddy-ol-pal' ); ?></span>
				<textarea name="bopal_about" rows="4" placeholder="<?php esc_attr_e( 'What you do, and what you’re working on.', 'buddy-ol-pal' ); ?>"><?php echo esc_textarea( $bopal_value( 'About' ) ); ?></textarea></label>
		</section>

		<section class="bopal-account-card" aria-labelledby="bopal-login-title">
			<h3 id="bopal-login-title"><?php esc_html_e( 'Email and password', 'buddy-ol-pal' ); ?></h3>
			<p class="bopal-account-card__note"><?php esc_html_e( 'Only you see these. You log in with your email.', 'buddy-ol-pal' ); ?></p>
			<label class="bopal-field"><span><?php esc_html_e( 'Email', 'buddy-ol-pal' ); ?></span>
				<input type="email" name="bopal_email" value="<?php echo esc_attr( $bopal_user->user_email ); ?>" required autocomplete="email"></label>
			<label class="bopal-field"><span><?php esc_html_e( 'New password', 'buddy-ol-pal' ); ?></span>
				<input type="password" name="bopal_new_password" minlength="8" autocomplete="new-password" placeholder="<?php esc_attr_e( 'Leave empty to keep your password', 'buddy-ol-pal' ); ?>"></label>
			<?php // Asked for only when the email or password changes (assets/community.js shows it). ?>
			<label class="bopal-field bopal-field--current"><span><?php esc_html_e( 'Current password', 'buddy-ol-pal' ); ?></span>
				<input type="password" name="bopal_current_password" autocomplete="current-password">
				<small><?php esc_html_e( 'Needed to change your email or password.', 'buddy-ol-pal' ); ?></small></label>
		</section>

		<?php if ( $bopal_alerts ) : ?>
			<section class="bopal-account-card" aria-labelledby="bopal-alerts-title">
				<h3 id="bopal-alerts-title"><?php esc_html_e( 'Email me when', 'buddy-ol-pal' ); ?></h3>
				<?php foreach ( $bopal_alerts as $bopal_key => $bopal_label ) : ?>
					<label class="bopal-switch">
						<span><?php echo esc_html( $bopal_label ); ?></span>
						<input type="checkbox" role="switch" name="bopal_alerts[]" value="<?php echo esc_attr( $bopal_key ); ?>"<?php checked( 'no' !== bp_get_user_meta( $bopal_id, $bopal_key, true ) ); ?>>
					</label>
				<?php endforeach; ?>
				<p class="bopal-account-card__note"><?php esc_html_e( 'Replies to posts you follow are set on each post with Follow.', 'buddy-ol-pal' ); ?></p>
			</section>
		<?php endif; ?>

		<div class="bopal-account-save">
			<button type="submit" class="bopal-account-save__button"><?php esc_html_e( 'Save changes', 'buddy-ol-pal' ); ?></button>
		</div>
	</form>

	<section class="bopal-account-more" aria-label="<?php esc_attr_e( 'More', 'buddy-ol-pal' ); ?>">
		<?php do_action( 'bopal_account_links' ); ?>
		<?php if ( bp_is_active( 'settings' ) ) : ?>
			<?php if ( bp_core_can_edit_settings() && ! empty( buddypress()->members->nav->get( bp_get_settings_slug() . '/data' ) ) ) : ?>
				<a href="<?php echo esc_url( bp_members_get_user_url( $bopal_id, bp_members_get_path_chunks( array( bp_get_settings_slug(), 'data' ) ) ) ); ?>"><?php esc_html_e( 'Download your data', 'buddy-ol-pal' ); ?></a>
			<?php endif; ?>
			<?php if ( ! bp_disable_account_deletion() ) : ?>
				<a class="bopal-account-more__danger" href="<?php echo esc_url( bp_members_get_user_url( $bopal_id, bp_members_get_path_chunks( array( bp_get_settings_slug(), 'delete-account' ) ) ) ); ?>"><?php esc_html_e( 'Delete account', 'buddy-ol-pal' ); ?></a>
			<?php endif; ?>
		<?php endif; ?>
		<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Sign out', 'buddy-ol-pal' ); ?></a>
	</section>
</div>
