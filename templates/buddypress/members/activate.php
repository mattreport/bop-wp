<?php
/**
 * Where the link in the welcome email leads: one button that confirms the address (inc/signup.php signs the member in). A
 * button, because mail scanners open links on their own.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_key  = (string) bp_get_current_activation_key();
$bopal_name = 'key';
if ( function_exists( 'bopal_join_requested_key' ) && bopal_join_requested_key() ) { // From a Join form's email.
	$bopal_key  = bopal_join_requested_key();
	$bopal_name = 'bopal_confirm';
}
?>
<?php bp_nouveau_activation_hook( 'before', 'page' ); ?>
<div class="bopal-join" id="activate-page">
	<?php bp_nouveau_template_notices(); ?>
	<?php bp_nouveau_activation_hook( 'before', 'content' ); ?>
	<?php if ( $bopal_key ) : ?>
		<h1><?php esc_html_e( 'You’re almost in', 'buddy-ol-pal' ); ?></h1>
		<?php /* translators: %s: community name */ ?>
		<p class="bopal-join__intro"><?php echo esc_html( sprintf( __( 'Confirm your email to open your %s account.', 'buddy-ol-pal' ), bopal_name() ) ); ?></p>
		<form action="" method="post" id="activation-form">
			<input type="hidden" name="<?php echo esc_attr( $bopal_name ); ?>" value="<?php echo esc_attr( $bopal_key ); ?>">
			<button type="submit" class="bopal-button"><?php esc_html_e( 'Confirm and sign in', 'buddy-ol-pal' ); ?></button>
		</form>
	<?php else : ?>
		<h1><?php esc_html_e( 'Confirm your email', 'buddy-ol-pal' ); ?></h1>
		<p class="bopal-join__intro"><?php esc_html_e( 'Open the link in the email we sent you. If you confirmed already, log in.', 'buddy-ol-pal' ); ?></p>
		<p><a class="bopal-button" href="<?php echo esc_url( bopal_login_url( bopal_board_url() ) ); ?>"><?php esc_html_e( 'Log in', 'buddy-ol-pal' ); ?></a></p>
	<?php endif; ?>
	<?php bp_nouveau_activation_hook( 'after', 'content' ); ?>
</div>
<?php bp_nouveau_activation_hook( 'after', 'page' ); ?>
