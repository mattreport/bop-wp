<?php
/**
 * The top bar for members. Wide screens: the community's name, courses, messages, notifications and the account menu.
 * Phones: the logo (or Back, on a post), where you are, then search, notifications and the account menu. Tapping where you
 * are opens every space.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_back  = '';
$bopal_title = __( 'Community', 'buddy-ol-pal' );
if ( 'courses' === bopal_page() ) {
	$bopal_title = __( 'Courses', 'buddy-ol-pal' );
} elseif ( bbp_is_single_topic() ) {
	$bopal_back  = bbp_get_forum_permalink( bbp_get_topic_forum_id() );
	$bopal_title = bbp_get_forum_title( bbp_get_topic_forum_id() );
} elseif ( bbp_is_single_forum() ) {
	$bopal_title = bbp_get_forum_title();
} elseif ( bopal_library_is_page() ) {
	$bopal_title = __( 'Library', 'buddy-ol-pal' );
} elseif ( bopal_board_is_spaces_page() ) {
	$bopal_title = __( 'All spaces', 'buddy-ol-pal' );
} elseif ( bbp_is_search() ) {
	$bopal_title = __( 'Search', 'buddy-ol-pal' );
} elseif ( bp_is_members_directory() ) {
	$bopal_title = __( 'Members', 'buddy-ol-pal' );
} elseif ( bp_displayed_user_id() && ! bp_is_my_profile() ) {
	$bopal_title = bp_core_get_user_displayname( bp_displayed_user_id() );
} elseif ( bp_is_my_profile() ) {
	$bopal_title = __( 'Your profile', 'buddy-ol-pal' );
	if ( bp_is_current_component( 'notifications' ) ) {
		$bopal_title = __( 'Notifications', 'buddy-ol-pal' );
	} elseif ( bp_is_current_component( 'messages' ) ) {
		$bopal_title = __( 'Messages', 'buddy-ol-pal' );
	} elseif ( bp_is_user_profile_edit() ) {
		$bopal_title = bopal_is_welcome_step() ? __( 'Welcome', 'buddy-ol-pal' ) : __( 'Edit profile', 'buddy-ol-pal' );
	}
}

$bopal_icon = function ( $url, $label, $svg, $unread = 0, $extra = '' ) {
	printf(
		'<a class="bopal-appbar__icon%1$s" href="%2$s" aria-label="%3$s">%4$s%5$s</a>',
		esc_attr( $extra ),
		esc_url( $url ),
		/* translators: 1: Notifications or Messages, 2: number of unread ones */
		esc_attr( $unread ? sprintf( __( '%1$s, %2$d unread', 'buddy-ol-pal' ), $label, $unread ) : $label ),
		$svg, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG below.
		$unread ? '<span class="bopal-appbar__badge">' . (int) min( $unread, 99 ) . '</span>' : ''
	);
};
?>
<div class="bopal-appbar">
	<div class="bopal-appbar__inner">
	<?php if ( $bopal_back ) : ?>
		<?php /* translators: %s: space name */ ?>
		<a class="bopal-appbar__icon bopal-appbar__back" href="<?php echo esc_url( $bopal_back ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Back to %s', 'buddy-ol-pal' ), $bopal_title ) ); ?>"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="m15 5-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
	<?php endif; ?>
	<a class="bopal-appbar__home<?php echo $bopal_back ? ' has-back' : ''; ?>" href="<?php echo esc_url( bopal_board_url() ); ?>"><?php echo bopal_logo( 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?><span class="bopal-appbar__name"><?php echo esc_html( bopal_name() ); ?></span></a>
	<?php // Phones: the title opens the space switcher (a sheet with every space); without JavaScript it's the All spaces page. ?>
	<a class="bopal-appbar__title" href="<?php echo esc_url( bopal_board_spaces_url() ); ?>" data-bopal-spaces aria-haspopup="dialog"><span><?php echo esc_html( $bopal_title ); ?></span><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="m7 10 5 5 5-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
	<?php
	/**
	 * Links in the top bar on wide screens.
	 */
	do_action( 'bopal_appbar_links' );
	if ( bbp_allow_search() ) {
		$bopal_icon( bbp_get_search_url(), __( 'Search the community', 'buddy-ol-pal' ), '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="m15.5 15.5 5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>', 0, ' bopal-appbar__search' );
	}
	if ( bopal_member_url( 'messages' ) ) {
		$bopal_icon( bopal_member_url( 'messages' ), __( 'Messages', 'buddy-ol-pal' ), '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 5.5h16v11H10l-4.5 3.5v-3.5H4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>', bopal_board_unread_messages(), ' bopal-appbar__messages' );
	}
	if ( bopal_member_url( 'notifications' ) ) {
		$bopal_icon( bopal_member_url( 'notifications' ), __( 'Notifications', 'buddy-ol-pal' ), '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15zM10 20.5a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>', bopal_board_unread_count() );
	}
	echo bopal_account_markup( 'class="bopal-account bopal-appbar__account"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
	?>
	</div>
</div>
<dialog class="bopal-switcher" aria-labelledby="bopal-switcher-title">
	<div class="bopal-switcher__bar">
		<h2 id="bopal-switcher-title"><?php esc_html_e( 'Spaces', 'buddy-ol-pal' ); ?></h2>
		<form method="dialog"><button type="submit" class="bopal-switcher__close" aria-label="<?php esc_attr_e( 'Close', 'buddy-ol-pal' ); ?>"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></button></form>
	</div>
	<a class="bopal-switcher__home" href="<?php echo esc_url( bopal_board_url() ); ?>"<?php echo bopal_board_is_home() ? ' aria-current="page"' : ''; ?>><span class="bopal-space__icon bopal-space__icon--home" aria-hidden="true"><svg viewBox="0 0 20 20" width="16" height="16"><path d="M3 9.5 10 3l7 6.5V17h-4.5v-4.5h-5V17H3z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span><?php esc_html_e( 'Home feed', 'buddy-ol-pal' ); ?></a>
	<?php bbp_get_template_part( 'bopal', 'spaces-list' ); ?>
</dialog>
