<?php
/**
 * The new-post sheet: Cancel, the space, Post; then a title and the post. Full screen on phones (assets/community.css),
 * inline under "Start a post…" on wider screens. Editing a post uses bopal-edit.php.
 *
 * Field names and hooks are bbPress's, so bbPress saves the post and other plugins' fields still appear.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

if ( bbp_is_topic_edit() ) {
	bbp_get_template_part( 'bopal', 'edit' );
	return;
}
if ( ! bbp_current_user_can_access_create_topic_form() ) {
	require bbpress()->themes_dir . 'default/bbpress/form-topic.php';
	return;
}
$bopal_in_space = bbp_is_single_forum();
?>
<form class="bopal-sheet" data-bopal-discard="<?php esc_attr_e( 'Discard this post?', 'buddy-ol-pal' ); ?>" id="bopal-topic-form" name="new-post" method="post" data-bopal-draft="topic-<?php echo (int) ( $bopal_in_space ? bbp_get_forum_id() : 0 ); ?>">
	<?php do_action( 'bbp_theme_before_topic_form' ); ?>
	<div class="bopal-sheet__bar">
		<button type="button" class="bopal-sheet__cancel" data-bopal-close><?php esc_html_e( 'Cancel', 'buddy-ol-pal' ); ?></button>
		<div class="bopal-sheet__where">
			<?php if ( $bopal_in_space ) : ?>
				<span><?php bbp_forum_title(); ?></span>
			<?php else : ?>
				<label class="screen-reader-text" for="bbp_forum_id"><?php esc_html_e( 'Space', 'buddy-ol-pal' ); ?></label>
				<?php bbp_dropdown( array( 'show_none' => __( 'Choose a space…', 'buddy-ol-pal' ), 'selected' => bbp_get_form_topic_forum(), 'select_id' => 'bbp_forum_id' ) ); ?>
			<?php endif; ?>
		</div>
		<button type="submit" class="bopal-sheet__post" id="bbp_topic_submit" name="bbp_topic_submit"><?php esc_html_e( 'Post', 'buddy-ol-pal' ); ?></button>
	</div>
	<?php do_action( 'bbp_template_notices' ); ?>
	<?php do_action( 'bopal_composer_notice' ); ?>
	<label class="screen-reader-text" for="bbp_topic_title"><?php esc_html_e( 'Title', 'buddy-ol-pal' ); ?></label>
	<input type="text" class="bopal-sheet__title" id="bbp_topic_title" name="bbp_topic_title" value="<?php bbp_form_topic_title(); ?>" maxlength="<?php echo (int) bbp_get_title_max_length(); ?>" placeholder="<?php esc_attr_e( 'Title', 'buddy-ol-pal' ); ?>" autocomplete="off" required>
	<?php do_action( 'bbp_theme_before_topic_form_content' ); ?>
	<label class="screen-reader-text" for="bbp_topic_content"><?php esc_html_e( 'Post', 'buddy-ol-pal' ); ?></label>
	<textarea class="bopal-sheet__text bp-suggestions" id="bbp_topic_content" name="bbp_topic_content" rows="6" placeholder="<?php esc_attr_e( 'What do you want to talk about?', 'buddy-ol-pal' ); ?>" required><?php bbp_form_topic_content(); ?></textarea>
	<?php do_action( 'bbp_theme_after_topic_form_content' ); ?>
	<?php bbp_get_template_part( 'bopal', 'sheet-tools' ); ?>
	<?php if ( bbp_is_subscriptions_active() ) : ?>
		<p class="bopal-sheet__option">
			<input type="checkbox" id="bbp_topic_subscription" name="bbp_topic_subscription" value="bbp_subscribe"<?php bbp_form_topic_subscribed(); ?>>
			<label for="bbp_topic_subscription"><?php esc_html_e( 'Email me when someone replies', 'buddy-ol-pal' ); ?></label>
		</p>
	<?php endif; ?>
	<?php bbp_topic_form_fields(); ?>
	<?php do_action( 'bbp_theme_before_topic_form_submit_button' ); ?>
	<?php do_action( 'bbp_theme_after_topic_form' ); ?>
</form>
