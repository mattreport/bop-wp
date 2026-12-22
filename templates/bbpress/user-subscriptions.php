<?php
/**
 * A member's Following tab: the spaces they follow, then the posts they follow, as board cards. Only the member sees it.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

if ( ! bbp_is_subscriptions_active() || ! bbp_current_user_can_manage_engagements( 'subscription' ) ) {
	return;
}

do_action( 'bbp_template_before_user_subscriptions' );

$bopal_spaces = array_filter( bbp_get_user_subscribed_forum_ids( bbp_get_displayed_user_id() ), fn( $id ) => bbp_get_forum_post_type() === get_post_type( $id ) );
if ( $bopal_spaces ) : ?>
	<section class="bopal-following-spaces" aria-labelledby="bopal-following-spaces">
		<h3 id="bopal-following-spaces" class="bopal-feed__title"><?php esc_html_e( 'Spaces', 'buddy-ol-pal' ); ?></h3>
		<ul class="bopal-chips">
			<?php foreach ( $bopal_spaces as $bopal_space ) : ?>
				<li><a class="bopal-pill" href="<?php echo esc_url( bbp_get_forum_permalink( $bopal_space ) ); ?>"># <?php echo esc_html( bbp_get_forum_title( $bopal_space ) ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>

<h3 class="bopal-feed__title"><?php esc_html_e( 'Posts', 'buddy-ol-pal' ); ?></h3>
<?php
if ( bbp_get_user_topic_subscriptions() ) {
	bbp_get_template_part( 'loop', 'topics' );
	bbp_get_template_part( 'pagination', 'topics' );
} else {
	echo '<p class="bopal-empty">' . esc_html__( 'Tap Follow on a post to get an email when someone replies. Followed posts show up here.', 'buddy-ol-pal' ) . '</p>';
}

do_action( 'bbp_template_after_user_subscriptions' );
