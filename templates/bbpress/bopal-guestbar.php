<?php
/**
 * The top bar for people who aren't logged in, on the Join page and the home page: the community's name and Log in.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="bopal-guestbar">
	<a class="bopal-guestbar__name" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo bopal_logo( 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?><span><?php echo esc_html( bopal_name() ); ?></span></a>
	<?php if ( ! is_user_logged_in() ) : ?>
		<a class="bopal-guestbar__login" href="<?php echo esc_url( bopal_login_url( bopal_board_url() ) ); ?>"><?php esc_html_e( 'Log in', 'buddy-ol-pal' ); ?></a>
	<?php endif; ?>
</div>
