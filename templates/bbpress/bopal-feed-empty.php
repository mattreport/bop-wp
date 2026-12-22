<?php
/**
 * What an empty feed says, for Latest, Unanswered and Following.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_empty = array(
	'latest'     => bbp_is_single_forum() ? __( 'No posts here yet. Start the conversation.', 'buddy-ol-pal' ) : __( 'No posts yet. Start the first one.', 'buddy-ol-pal' ),
	'unanswered' => __( 'Every post has a reply. Nice work, everyone.', 'buddy-ol-pal' ),
	'following'  => __( 'Posts you start, reply to or follow show up here.', 'buddy-ol-pal' ),
);
?>
<p class="bopal-empty"><?php echo esc_html( $bopal_empty[ bopal_board_feed() ] ); ?></p>
