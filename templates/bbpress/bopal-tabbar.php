<?php
/**
 * Phones: the community's bottom tab bar. Home, the member's courses (or the members, without
 * LifterLMS), a new post, notifications and their profile.
 * A post shows its "Write a reply…" bar there instead.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

if ( bbp_is_single_topic() ) {
	return;
}
$bopal_inbox   = bopal_member_url( 'notifications' );
$bopal_unread  = bopal_board_unread_count();
$bopal_mine    = bp_is_my_profile();
$bopal_courses = class_exists( 'LifterLMS' ) ? bopal_my_courses_url() : '';
// The + opens this page's composer; pages without one (search, profiles, the course list) open it on the board home.
$bopal_compose = bopal_board_is_home() || ( bbp_is_single_forum() && ! bbp_is_forum_category() ) ? '#new-post' : add_query_arg( 'compose', 1, bopal_board_url() ) . '#new-post';

$bopal_tab = function ( $url, $label, $icon, $current, $badge = 0 ) {
	printf(
		'<a class="bopal-tabbar__tab" href="%1$s"%2$s><span class="bopal-tabbar__icon">%3$s%4$s</span>%5$s</a>',
		esc_url( $url ),
		$current ? ' aria-current="page"' : '',
		$icon, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG below.
		$badge ? '<span class="bopal-appbar__badge">' . (int) min( $badge, 99 ) . '</span>' : '',
		esc_html( $label )
	);
};
?>
<nav class="bopal-tabbar" aria-label="<?php esc_attr_e( 'Community', 'buddy-ol-pal' ); ?>">
	<?php $bopal_tab( bopal_board_url(), __( 'Home', 'buddy-ol-pal' ), '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 11 12 4l8 7v9h-5v-5H9v5H4z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>', 'courses' !== bopal_page() && ( bbp_is_forum_archive() || bbp_is_single_forum() ) ); ?>
	<?php if ( $bopal_courses ) : ?>
		<?php $bopal_tab( $bopal_courses, __( 'Courses', 'buddy-ol-pal' ), '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H11v16H5.5A1.5 1.5 0 0 1 4 18.5zM13 4h5.5A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5H13z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>', 'courses' === bopal_page() ); ?>
	<?php else : ?>
		<?php $bopal_tab( bp_get_members_directory_permalink(), __( 'Members', 'buddy-ol-pal' ), '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="9" cy="8.5" r="3.5" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M2.5 19.5a6.5 6.5 0 0 1 13 0M15.5 5.3a3.4 3.4 0 0 1 0 6.4M18 14.4c2 .8 3.2 2.6 3.5 5.1" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>', bp_is_members_directory() ); ?>
	<?php endif; ?>
	<a class="bopal-tabbar__new" href="<?php echo esc_url( $bopal_compose ); ?>" data-bopal-compose aria-label="<?php esc_attr_e( 'New post', 'buddy-ol-pal' ); ?>"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></a>
	<?php if ( $bopal_inbox ) : ?>
		<?php $bopal_tab( $bopal_inbox, __( 'Inbox', 'buddy-ol-pal' ), '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15zM10 20.5a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>', $bopal_mine && bp_is_current_component( 'notifications' ), $bopal_unread ); ?>
	<?php endif; ?>
	<?php $bopal_tab( bopal_profile_url( get_current_user_id() ), __( 'Profile', 'buddy-ol-pal' ), '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="8.5" r="4" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>', $bopal_mine && ! bp_is_current_component( 'notifications' ) ); ?>
</nav>
