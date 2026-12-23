<?php
/**
 * A post: the opening post, its replies, and the reply box.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_topic_id = bbp_get_topic_id();
$bopal_forum_id = bbp_get_topic_forum_id();
$bopal_replies  = bbp_get_topic_reply_count( $bopal_topic_id, true );
?>
<div id="bbpress-forums" class="bbpress-wrapper bopal-board">

	<?php bbp_get_template_part( 'bopal', 'nav' ); ?>

	<div class="bopal-board__main">
		<a class="bopal-back" href="<?php echo esc_url( bbp_get_forum_permalink( $bopal_forum_id ) ); ?>"><span class="bopal-arrow" aria-hidden="true">&larr;</span> <?php echo esc_html( bbp_get_forum_title( $bopal_forum_id ) ); ?></a>

		<?php if ( post_password_required( $bopal_topic_id ) ) : ?>
			<?php bbp_get_template_part( 'form', 'protected' ); ?>
		<?php else : ?>
			<article id="post-<?php echo (int) $bopal_topic_id; ?>" class="bopal-card bopal-thread">
				<header class="bopal-byline">
					<?php echo bopal_board_avatar( bbp_get_topic_author_id(), 44 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
					<div>
						<p class="bopal-byline__who"><?php echo bopal_board_name( bbp_get_topic_author_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></p>
						<p class="bopal-byline__when"><?php echo bopal_board_ago( $bopal_topic_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></p>
					</div>
				</header>
				<h1 class="bopal-thread__title"><?php bbp_topic_title(); ?></h1>
				<div class="bopal-chips"><?php do_action( 'bopal_topic_chips', $bopal_topic_id ); ?></div>
				<div class="bopal-thread__content"><?php bbp_topic_content(); ?></div>
				<?php bbp_topic_tag_list( 0, array( 'before' => '<p class="bopal-chips bopal-chips--tags">', 'sep' => ' ', 'after' => '</p>' ) ); ?>
				<footer class="bopal-thread__foot bopal-actions">
					<?php echo bopal_board_like_button( $bopal_topic_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
					<?php if ( bbp_current_user_can_access_create_reply_form() ) : ?>
						<a class="bopal-actions__reply" href="#new-post" data-bopal-reply><?php esc_html_e( 'Reply', 'buddy-ol-pal' ); ?></a>
					<?php endif; ?>
					<?php bbp_topic_subscription_link(); ?>
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bbPress builds and escapes these links.
					echo bopal_board_more_menu( bbp_get_topic_favorite_link() . bbp_get_topic_admin_links( array( 'before' => '', 'after' => '', 'sep' => '' ) ) );
					?>
				</footer>
			</article>

			<h2 class="bopal-feed__title">
				<?php /* translators: %d: number of replies */ ?>
				<?php echo esc_html( $bopal_replies ? sprintf( _n( '%d reply', '%d replies', $bopal_replies, 'buddy-ol-pal' ), $bopal_replies ) : __( 'No replies yet', 'buddy-ol-pal' ) ); ?>
			</h2>

			<?php if ( bbp_has_replies() ) : ?>
				<?php bbp_get_template_part( 'loop', 'replies' ); ?>
				<?php bbp_get_template_part( 'pagination', 'replies' ); ?>
			<?php endif; ?>

			<?php bbp_get_template_part( 'bopal', 'reply-composer' ); ?>
		<?php endif; ?>

		<?php bbp_get_template_part( 'alert', 'topic-lock' ); ?>
	</div>
</div>
