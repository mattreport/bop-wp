<?php
/**
 * The reply sheet: Cancel, Reply, Post; who you're replying to; the reply. Full screen on phones, inline under
 * "Write a reply…" on wider screens. Editing a reply uses bopal-edit.php; closed posts keep bbPress's own notices.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

if ( bbp_is_reply_edit() ) {
	bbp_get_template_part( 'bopal', 'edit' );
	return;
}
if ( ! bbp_current_user_can_access_create_reply_form() ) {
	require bbpress()->themes_dir . 'default/bbpress/form-reply.php';
	return;
}
$bopal_to = (int) bbp_get_form_reply_to();
?>
<form class="bopal-sheet" data-bopal-discard="<?php esc_attr_e( 'Discard this reply?', 'buddy-ol-pal' ); ?>" data-bopal-replying="<?php esc_attr_e( 'Replying to', 'buddy-ol-pal' ); ?>" id="bopal-reply-form" name="new-post" method="post" data-bopal-draft="reply-<?php echo (int) bbp_get_topic_id(); ?>">
	<?php do_action( 'bbp_theme_before_reply_form' ); ?>
	<div class="bopal-sheet__bar">
		<button type="button" class="bopal-sheet__cancel" data-bopal-close><?php esc_html_e( 'Cancel', 'buddy-ol-pal' ); ?></button>
		<div class="bopal-sheet__where"><span><?php esc_html_e( 'Reply', 'buddy-ol-pal' ); ?></span></div>
		<button type="submit" class="bopal-sheet__post" id="bbp_reply_submit" name="bbp_reply_submit"><?php esc_html_e( 'Post', 'buddy-ol-pal' ); ?></button>
	</div>
	<?php do_action( 'bbp_template_notices' ); ?>
	<p class="bopal-sheet__quote" data-bopal-quote<?php echo $bopal_to ? '' : ' hidden'; ?>>
		<span data-bopal-quote-text>
			<?php if ( $bopal_to ) : ?>
				<?php /* translators: 1: member name, 2: start of their reply */ ?>
				<?php echo wp_kses( sprintf( __( 'Replying to %1$s: “%2$s”', 'buddy-ol-pal' ), '<strong>' . esc_html( bbp_get_reply_author_display_name( $bopal_to ) ) . '</strong>', esc_html( wp_trim_words( wp_strip_all_tags( bbp_get_reply_content( $bopal_to ) ), 16 ) ) ), array( 'strong' => array() ) ); ?>
			<?php endif; ?>
		</span>
		<button type="button" class="bopal-sheet__unquote" data-bopal-unquote aria-label="<?php esc_attr_e( 'Reply to the post instead', 'buddy-ol-pal' ); ?>">&times;</button>
	</p>
	<?php do_action( 'bbp_theme_before_reply_form_content' ); ?>
	<label class="screen-reader-text" for="bbp_reply_content"><?php esc_html_e( 'Reply', 'buddy-ol-pal' ); ?></label>
	<textarea class="bopal-sheet__text bp-suggestions" id="bbp_reply_content" name="bbp_reply_content" rows="5" placeholder="<?php esc_attr_e( 'Write a reply…', 'buddy-ol-pal' ); ?>" required><?php bbp_form_reply_content(); ?></textarea>
	<?php do_action( 'bbp_theme_after_reply_form_content' ); ?>
	<?php bbp_get_template_part( 'bopal', 'sheet-tools' ); ?>
	<?php if ( bbp_is_subscriptions_active() ) : ?>
		<p class="bopal-sheet__option">
			<input type="checkbox" id="bbp_topic_subscription" name="bbp_topic_subscription" value="bbp_subscribe"<?php bbp_form_topic_subscribed(); ?>>
			<label for="bbp_topic_subscription"><?php esc_html_e( 'Email me new replies', 'buddy-ol-pal' ); ?></label>
		</p>
	<?php endif; ?>
	<?php bbp_reply_form_fields(); ?>
	<?php do_action( 'bbp_theme_before_reply_form_submit_button' ); ?>
	<?php do_action( 'bbp_theme_after_reply_form' ); ?>
</form>
