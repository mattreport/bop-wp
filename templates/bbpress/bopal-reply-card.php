<?php
/**
 * A reply as a card ("Re: post title" and the start of the reply) that opens the reply in its post. Used by search
 * results and a member's Replies tab.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_reply_id = bbp_get_reply_id();
?>
<article class="bopal-card bopal-post bopal-post--reply">
	<header class="bopal-byline">
		<?php echo bopal_board_avatar( bbp_get_reply_author_id( $bopal_reply_id ), 36 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
		<p class="bopal-byline__who">
			<?php echo bopal_board_name( bbp_get_reply_author_id( $bopal_reply_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
			<span class="bopal-byline__when"><?php echo bopal_board_ago( $bopal_reply_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?> · <?php esc_html_e( 'replied', 'buddy-ol-pal' ); ?></span>
		</p>
	</header>
	<h3 class="bopal-post__title"><a href="<?php echo esc_url( bbp_get_reply_url( $bopal_reply_id ) ); ?>"><?php echo esc_html( bbp_get_topic_title( bbp_get_reply_topic_id( $bopal_reply_id ) ) ); ?></a></h3>
	<p class="bopal-post__excerpt"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( bbp_get_reply_content( $bopal_reply_id ) ), 34 ) ); ?></p>
</article>
