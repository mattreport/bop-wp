<?php
/**
 * One reply: avatar, name, when (a link to the reply), the reply, then 👍, Reply and a "…" menu. The replies loop
 * wraps it in a list item; with threaded replies, replies to it follow in a nested list.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_reply_id = bbp_get_reply_id();
?>
<div id="post-<?php echo (int) $bopal_reply_id; ?>" <?php bbp_reply_class( $bopal_reply_id, array( 'bopal-reply' ) ); ?>>
	<?php echo bopal_board_avatar( bbp_get_reply_author_id(), 36 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
	<div class="bopal-reply__body">
		<p class="bopal-byline__who">
			<?php echo bopal_board_name( bbp_get_reply_author_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
			<a class="bopal-byline__when" href="<?php bbp_reply_url(); ?>"><?php echo bopal_board_ago( $bopal_reply_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></a>
		</p>
		<div class="bopal-reply__content"><?php bbp_reply_content(); ?></div>
		<div class="bopal-actions">
			<?php echo bopal_board_like_button( $bopal_reply_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
			<?php bbp_reply_to_link( array( 'id' => $bopal_reply_id, 'reply_text' => __( 'Reply', 'buddy-ol-pal' ) ) ); ?>
			<?php echo bopal_board_more_menu( bbp_get_reply_admin_links( array( 'id' => $bopal_reply_id, 'before' => '', 'after' => '', 'sep' => '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bbPress builds and escapes these links. ?>
		</div>
	</div>
</div>
