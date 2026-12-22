<?php
/**
 * "Write a reply…" under a post (pinned to the bottom on phones) that opens the reply sheet (form-reply.php). Opens by
 * itself when replying to a reply without JavaScript, or when the reply had errors.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

if ( ! bbp_current_user_can_access_create_reply_form() ) {
	bbp_get_template_part( 'form', 'reply' ); // bbPress's notices: closed post, no permission.
	return;
}
?>
<details class="bopal-composer bopal-composer--reply" id="new-post"<?php echo bbp_get_form_reply_to() || bbp_has_errors() ? ' open' : ''; ?>>
	<summary>
		<?php echo bopal_board_avatar( get_current_user_id(), 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
		<span class="bopal-composer__prompt"><?php esc_html_e( 'Write a reply…', 'buddy-ol-pal' ); ?></span>
	</summary>
	<?php bbp_get_template_part( 'form', 'reply' ); ?>
</details>
