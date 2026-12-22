<?php
/**
 * Notifications as an inbox: everything newest first, unread ones marked, each row naming who did what and where,
 * and opening the post. Replaces BuddyPress's table with checkboxes and bulk actions.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_args           = wp_parse_args( bp_ajax_querystring( 'notifications' ) );
$bopal_args['is_new'] = 'both'; // One list; the dot says what's new.

if ( bp_has_notifications( $bopal_args ) ) : ?>
	<ul class="bopal-inbox">
		<?php
		while ( bp_the_notifications() ) :
			bp_the_notification();
			$bopal_n    = buddypress()->notifications->query_loop->notification;
			$bopal_desc = (string) bp_get_the_notification_description();
			$bopal_link = preg_match( '/href="([^"]+)"/', $bopal_desc, $bopal_m ) ? html_entity_decode( $bopal_m[1] ) : '';
			$bopal_who  = 0;
			$bopal_what = wp_strip_all_tags( $bopal_desc );
			$bopal_post = 0;

			if ( 'activity' === $bopal_n->component_name && 'new_at_mention' === $bopal_n->component_action && class_exists( 'BP_Activity_Activity' ) ) {
				$bopal_activity = new BP_Activity_Activity( $bopal_n->item_id );
				$bopal_who      = (int) $bopal_activity->user_id;
				$bopal_post     = (int) $bopal_activity->secondary_item_id;
				$bopal_what     = __( 'mentioned you in', 'buddy-ol-pal' );
			} elseif ( 'forums' === $bopal_n->component_name && bbp_is_reply( $bopal_n->item_id ) ) {
				$bopal_post = (int) $bopal_n->item_id;
				$bopal_who  = (int) bbp_get_reply_author_id( $bopal_post );
				$bopal_to   = (int) get_post_meta( $bopal_post, '_bbp_reply_to', true );
				$bopal_what = $bopal_to && (int) bbp_get_reply_author_id( $bopal_to ) === (int) $bopal_n->user_id
					? __( 'replied to your comment in', 'buddy-ol-pal' )
					: ( (int) bbp_get_topic_author_id( bbp_get_reply_topic_id( $bopal_post ) ) === (int) $bopal_n->user_id ? __( 'replied to your post', 'buddy-ol-pal' ) : __( 'replied in', 'buddy-ol-pal' ) );
			} elseif ( 'messages' === $bopal_n->component_name && 'new_message' === $bopal_n->component_action ) {
				$bopal_who  = (int) $bopal_n->secondary_item_id;
				$bopal_what = __( 'sent you a message', 'buddy-ol-pal' );
			}
			$bopal_topic = $bopal_post ? ( bbp_is_reply( $bopal_post ) ? bbp_get_reply_topic_id( $bopal_post ) : $bopal_post ) : 0;
			$bopal_ago   = time() - strtotime( $bopal_n->date_notified . ' UTC' );
			/* translators: short times: %d minutes, hours, days */
			$bopal_short = $bopal_ago < HOUR_IN_SECONDS ? sprintf( __( '%dm', 'buddy-ol-pal' ), max( 1, $bopal_ago / MINUTE_IN_SECONDS ) ) : ( $bopal_ago < DAY_IN_SECONDS ? sprintf( __( '%dh', 'buddy-ol-pal' ), $bopal_ago / HOUR_IN_SECONDS ) : ( $bopal_ago < WEEK_IN_SECONDS ? sprintf( __( '%dd', 'buddy-ol-pal' ), $bopal_ago / DAY_IN_SECONDS ) : wp_date( 'M j', strtotime( $bopal_n->date_notified . ' UTC' ) ) ) );
			?>
			<li class="bopal-inbox__item<?php echo $bopal_n->is_new ? ' is-new' : ''; ?>">
				<a href="<?php echo esc_url( $bopal_link ? $bopal_link : bp_get_notifications_permalink() ); ?>">
					<?php echo $bopal_who ? bopal_board_avatar( $bopal_who, 40 ) : '<span class="bopal-avatar" style="--size:40px" aria-hidden="true">!</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
					<span class="bopal-inbox__text">
						<?php if ( $bopal_who ) : ?>
							<strong><?php echo esc_html( bp_core_get_user_displayname( $bopal_who ) ); ?></strong>
						<?php endif; ?>
						<?php echo esc_html( $bopal_what ); ?>
						<?php if ( $bopal_topic ) : ?>
							<strong><?php echo esc_html( bbp_get_topic_title( $bopal_topic ) ); ?></strong>
						<?php endif; ?>
						<time datetime="<?php echo esc_attr( gmdate( 'c', strtotime( $bopal_n->date_notified . ' UTC' ) ) ); ?>"><?php echo esc_html( $bopal_short ); ?></time>
					</span>
					<?php if ( $bopal_n->is_new ) : ?>
						<span class="bopal-inbox__dot"><span class="screen-reader-text"><?php esc_html_e( 'Unread', 'buddy-ol-pal' ); ?></span></span>
					<?php endif; ?>
				</a>
			</li>
		<?php endwhile; ?>
	</ul>
	<?php bp_nouveau_pagination( 'bottom' ); ?>
<?php else : ?>
	<div class="bopal-card bopal-empty-profile">
		<p><strong><?php esc_html_e( 'You’re all caught up', 'buddy-ol-pal' ); ?></strong> <?php esc_html_e( 'When someone mentions you or replies to your posts, it shows up here.', 'buddy-ol-pal' ); ?></p>
	</div>
<?php endif; ?>
