<?php
/**
 * A member's Posts tab: their posts as board cards.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

do_action( 'bbp_template_before_user_topics_created' );

if ( bbp_get_user_topics_started() ) {
	bbp_get_template_part( 'loop', 'topics' );
	bbp_get_template_part( 'pagination', 'topics' );
} else {
	echo '<p class="bopal-empty">' . esc_html__( 'No posts yet.', 'buddy-ol-pal' ) . '</p>';
}

do_action( 'bbp_template_after_user_topics_created' );
