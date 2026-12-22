<?php
/**
 * A member's Saved tab: posts they saved with Save in a post's menu, as board cards.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

do_action( 'bbp_template_before_user_favorites' );

if ( bbp_get_user_favorites() ) {
	bbp_get_template_part( 'loop', 'topics' );
	bbp_get_template_part( 'pagination', 'topics' );
} elseif ( bbp_is_user_home() ) {
	echo '<p class="bopal-empty">' . esc_html__( 'Nothing saved yet. Tap ••• on a post and choose Save to keep it here.', 'buddy-ol-pal' ) . '</p>';
} else {
	echo '<p class="bopal-empty">' . esc_html__( 'No saved posts.', 'buddy-ol-pal' ) . '</p>';
}

do_action( 'bbp_template_after_user_favorites' );
