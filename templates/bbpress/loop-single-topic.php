<?php
/**
 * A post card: author, space, title, the start of the post, replies and last activity. The whole card opens the post.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_topic_id = bbp_get_topic_id();
$bopal_forum_id = bbp_get_topic_forum_id();
$bopal_replies  = bbp_get_topic_reply_count( $bopal_topic_id, true );
$bopal_last     = bbp_get_topic_last_reply_id( $bopal_topic_id );
?>
<article id="bbp-topic-<?php echo (int) $bopal_topic_id; ?>" class="bopal-card bopal-post<?php echo bbp_is_topic_sticky( $bopal_topic_id ) ? ' is-pinned' : ''; ?>">
	<header class="bopal-byline">
		<?php echo bopal_board_avatar( bbp_get_topic_author_id(), 36 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
		<p class="bopal-byline__who">
			<?php echo bopal_board_name( bbp_get_topic_author_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
			<span class="bopal-byline__when">
				<?php echo bopal_board_ago( $bopal_topic_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
				<?php if ( ! bbp_is_single_forum() ) : ?>
					· <a class="bopal-post__space" href="<?php echo esc_url( bbp_get_forum_permalink( $bopal_forum_id ) ); ?>"><?php echo esc_html( bbp_get_forum_title( $bopal_forum_id ) ); ?></a>
				<?php endif; ?>
			</span>
		</p>
		<?php if ( bbp_is_topic_sticky( $bopal_topic_id ) ) : ?>
			<span class="bopal-chip bopal-chip--pin"><?php esc_html_e( 'Pinned', 'buddy-ol-pal' ); ?></span>
		<?php endif; ?>
	</header>
	<h3 class="bopal-post__title"><a href="<?php bbp_topic_permalink(); ?>"><?php bbp_topic_title(); ?></a></h3>
	<p class="bopal-post__excerpt"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( bbp_get_topic_content() ), 34 ) ); ?></p>
	<footer class="bopal-post__foot">
		<?php echo bopal_board_like_button( $bopal_topic_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
		<span class="bopal-post__replies">
			<svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M4 4h12v9H8l-4 3z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
			<?php /* translators: %d: number of replies */ ?>
			<?php echo esc_html( $bopal_replies ? sprintf( _n( '%d reply', '%d replies', $bopal_replies, 'buddy-ol-pal' ), $bopal_replies ) : __( 'Be the first to reply', 'buddy-ol-pal' ) ); ?>
		</span>
		<?php if ( $bopal_replies && $bopal_last && $bopal_last !== $bopal_topic_id ) : ?>
			<span class="bopal-post__last">
				<?php echo bopal_board_avatar( bbp_get_reply_author_id( $bopal_last ), 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
				<?php /* translators: %s: time since the last reply */ ?>
				<?php echo esc_html( sprintf( __( 'Last reply %s ago', 'buddy-ol-pal' ), human_time_diff( (int) get_post_time( 'U', true, $bopal_last ) ) ) ); ?>
			</span>
		<?php endif; ?>
		<?php do_action( 'bopal_topic_chips', $bopal_topic_id ); ?>
	</footer>
</article>
