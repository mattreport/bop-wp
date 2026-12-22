<?php
/**
 * Posts in a space or on the home feed: one card each.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

do_action( 'bbp_template_before_topics_loop' ); ?>
<div class="bopal-feed">
	<?php
	while ( bbp_topics() ) {
		bbp_the_topic();
		bbp_get_template_part( 'loop', 'single-topic' );
	}
	?>
</div>
<?php
do_action( 'bbp_template_after_topics_loop' );
