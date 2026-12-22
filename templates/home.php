<?php
/**
 * The site's home page for visitors, when the community is the home page: what this place is, and the way in. Members are
 * sent to the community itself (inc/frame.php).
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_join    = bopal_join_url();
$bopal_tagline = (string) bopal_setting( 'tagline' );
?>
<div class="bopal-hello">
	<?php echo bopal_logo( 72 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
	<h1><?php echo esc_html( bopal_name() ); ?></h1>
	<?php if ( '' !== $bopal_tagline ) : ?>
		<p class="bopal-hello__tagline"><?php echo esc_html( $bopal_tagline ); ?></p>
	<?php endif; ?>
	<p class="bopal-hello__actions">
		<?php if ( $bopal_join ) : ?>
			<a class="bopal-button" href="<?php echo esc_url( $bopal_join ); ?>"><?php esc_html_e( 'Join the community', 'buddy-ol-pal' ); ?></a>
		<?php endif; ?>
		<a class="bopal-button<?php echo $bopal_join ? ' bopal-button--quiet' : ''; ?>" href="<?php echo esc_url( bopal_login_url( bopal_board_url() ) ); ?>"><?php esc_html_e( 'Log in', 'buddy-ol-pal' ); ?></a>
	</p>
</div>
