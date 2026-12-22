<?php
/**
 * Replies under a post; replies to a reply sit under it when bbPress threads replies.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

do_action( 'bbp_template_before_replies_loop' ); ?>
<ol class="bopal-replies">
	<?php
	if ( bbp_thread_replies() ) {
		bbp_list_replies( array( 'style' => 'ol' ) );
	} else {
		while ( bbp_replies() ) {
			bbp_the_reply();
			echo '<li>';
			bbp_get_template_part( 'loop', 'single-reply' );
			echo '</li>';
		}
	}
	?>
</ol>
<?php
do_action( 'bbp_template_after_replies_loop' );
