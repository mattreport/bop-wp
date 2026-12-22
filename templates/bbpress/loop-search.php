<?php
/**
 * Search results: posts as post cards, replies as reply cards.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

do_action( 'bbp_template_before_search_results_loop' ); ?>
<div class="bopal-feed">
	<?php
	while ( bbp_search_results() ) {
		bbp_the_search_result();
		if ( bbp_get_topic_post_type() === get_post_type() ) {
			bbp_get_template_part( 'loop', 'single-topic' );
		} elseif ( bbp_get_reply_post_type() === get_post_type() ) {
			bbp_get_template_part( 'bopal', 'reply-card' );
		}
	}
	?>
</div>
<?php
do_action( 'bbp_template_after_search_results_loop' );
