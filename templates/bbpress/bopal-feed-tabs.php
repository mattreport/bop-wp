<?php
/**
 * Latest, Unanswered and Following above a feed of posts.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_feeds = array(
	'latest'     => __( 'Latest', 'buddy-ol-pal' ),
	'unanswered' => __( 'Unanswered', 'buddy-ol-pal' ),
	'following'  => __( 'Following', 'buddy-ol-pal' ),
);
?>
<nav class="bopal-feed-tabs" aria-label="<?php esc_attr_e( 'Show posts', 'buddy-ol-pal' ); ?>">
	<?php foreach ( $bopal_feeds as $bopal_key => $bopal_label ) : ?>
		<a href="<?php echo esc_url( 'latest' === $bopal_key ? remove_query_arg( array( 'show', 'paged' ) ) : add_query_arg( 'show', $bopal_key, remove_query_arg( 'paged' ) ) ); ?>"<?php echo bopal_board_feed() === $bopal_key ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $bopal_label ); ?></a>
	<?php endforeach; ?>
</nav>
