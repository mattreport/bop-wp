<?php
/**
 * A member's Replies tab: their replies as cards that open each reply in its post.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

do_action( 'bbp_template_before_user_replies' );

if ( bbp_get_user_replies_created() ) {
	echo '<div class="bopal-feed">';
	while ( bbp_replies() ) {
		bbp_the_reply();
		bbp_get_template_part( 'bopal', 'reply-card' );
	}
	echo '</div>';
	bbp_get_template_part( 'pagination', 'replies' );
} else {
	echo '<p class="bopal-empty">' . esc_html__( 'No replies yet.', 'buddy-ol-pal' ) . '</p>';
}

do_action( 'bbp_template_after_user_replies' );
