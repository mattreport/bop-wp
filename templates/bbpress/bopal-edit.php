<?php
/**
 * Editing a post or reply: the composer's sheet as a page, in the board layout. Cancel goes back, Save posts the form.
 * Field names and hooks are bbPress's own (form-topic.php and form-reply.php hand over to this), so bbPress saves it.
 * Moderators also choose whether a post is pinned to the top of its space.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_topic = bbp_is_topic_edit();
$bopal_id    = $bopal_topic ? bbp_get_topic_id() : bbp_get_reply_id();
$bopal_back  = $bopal_topic ? bbp_get_topic_permalink( $bopal_id ) : bbp_get_reply_url( $bopal_id );
$bopal_type  = $bopal_topic ? 'topic' : 'reply';
?>
<div class="bopal-board bopal-board--edit">
	<?php bbp_get_template_part( 'bopal', 'nav' ); ?>
	<div class="bopal-board__main">
		<form class="bopal-sheet bopal-sheet--page" id="bopal-edit-form" name="new-post" method="post">
			<?php do_action( "bbp_theme_before_{$bopal_type}_form" ); ?>
			<div class="bopal-sheet__bar">
				<a class="bopal-sheet__cancel" href="<?php echo esc_url( $bopal_back ); ?>"><?php esc_html_e( 'Cancel', 'buddy-ol-pal' ); ?></a>
				<div class="bopal-sheet__where"><span><?php echo esc_html( $bopal_topic ? __( 'Edit post', 'buddy-ol-pal' ) : __( 'Edit reply', 'buddy-ol-pal' ) ); ?></span></div>
				<button type="submit" class="bopal-sheet__post" id="bbp_<?php echo esc_attr( $bopal_type ); ?>_submit" name="bbp_<?php echo esc_attr( $bopal_type ); ?>_submit"><?php esc_html_e( 'Save', 'buddy-ol-pal' ); ?></button>
			</div>
			<?php do_action( 'bbp_template_notices' ); ?>

			<?php if ( $bopal_topic ) : ?>
				<label class="screen-reader-text" for="bbp_topic_title"><?php esc_html_e( 'Title', 'buddy-ol-pal' ); ?></label>
				<input type="text" class="bopal-sheet__title" id="bbp_topic_title" name="bbp_topic_title" value="<?php bbp_form_topic_title(); ?>" maxlength="<?php echo (int) bbp_get_title_max_length(); ?>" placeholder="<?php esc_attr_e( 'Title', 'buddy-ol-pal' ); ?>" required>
				<?php do_action( 'bbp_theme_before_topic_form_content' ); ?>
				<label class="screen-reader-text" for="bbp_topic_content"><?php esc_html_e( 'Post', 'buddy-ol-pal' ); ?></label>
				<textarea class="bopal-sheet__text bp-suggestions" id="bbp_topic_content" name="bbp_topic_content" rows="10" required><?php bbp_form_topic_content(); ?></textarea>
				<?php do_action( 'bbp_theme_after_topic_form_content' ); ?>
			<?php else : ?>
				<?php do_action( 'bbp_theme_before_reply_form_content' ); ?>
				<label class="screen-reader-text" for="bbp_reply_content"><?php esc_html_e( 'Reply', 'buddy-ol-pal' ); ?></label>
				<textarea class="bopal-sheet__text bp-suggestions" id="bbp_reply_content" name="bbp_reply_content" rows="8" required><?php bbp_form_reply_content(); ?></textarea>
				<?php do_action( 'bbp_theme_after_reply_form_content' ); ?>
			<?php endif; ?>
			<?php bbp_get_template_part( 'bopal', 'sheet-tools' ); ?>

			<div class="bopal-sheet__settings">
				<?php if ( $bopal_topic ) : ?>
					<?php // bbPress needs the space on every save; moving a post is changing it here. ?>
					<label class="bopal-sheet__setting"><span><?php esc_html_e( 'Space', 'buddy-ol-pal' ); ?></span>
						<?php bbp_dropdown( array( 'selected' => bbp_get_form_topic_forum(), 'select_id' => 'bbp_forum_id' ) ); ?></label>
					<?php if ( current_user_can( 'moderate', $bopal_id ) ) : ?>
						<label class="bopal-sheet__setting"><span><?php esc_html_e( 'Pin', 'buddy-ol-pal' ); ?></span>
							<?php bbp_form_topic_type_dropdown( array( 'topic_id' => $bopal_id ) ); ?></label>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( bbp_is_subscriptions_active() ) : // Without the box, bbPress would stop the author's reply emails. ?>
					<p class="bopal-sheet__option">
						<input type="checkbox" id="bbp_topic_subscription" name="bbp_topic_subscription" value="bbp_subscribe"<?php bbp_form_topic_subscribed(); ?>>
						<label for="bbp_topic_subscription"><?php esc_html_e( 'Email me when someone replies', 'buddy-ol-pal' ); ?></label>
					</p>
				<?php endif; ?>
			</div>

			<?php $bopal_topic ? bbp_topic_form_fields() : bbp_reply_form_fields(); ?>
			<?php do_action( "bbp_theme_after_{$bopal_type}_form" ); ?>
		</form>
	</div>
</div>
