<?php
/**
 * "Start a post…" that opens the new-post sheet (form-topic.php). Opens by itself when the form has errors, when
 * the + in the tab bar sent the member here (?compose=1), or when an integration fills it in.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

if ( ! bbp_current_user_can_access_create_topic_form() ) {
	return;
}
$bopal_open = bbp_has_errors() || ! empty( $_GET['compose'] ) || apply_filters( 'bopal_composer_open', false ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- opens a form.
?>
<details class="bopal-composer" id="new-post"<?php echo $bopal_open ? ' open' : ''; ?>>
	<summary>
		<?php echo bopal_board_avatar( get_current_user_id(), 36 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
		<span class="bopal-composer__prompt">
			<?php
			echo esc_html(
				bbp_is_single_forum()
					/* translators: %s: space name */
					? sprintf( __( 'Start a post in %s…', 'buddy-ol-pal' ), bbp_get_forum_title() )
					: __( 'Start a post…', 'buddy-ol-pal' )
			);
			?>
		</span>
	</summary>
	<?php bbp_get_template_part( 'form', 'topic' ); ?>
</details>
