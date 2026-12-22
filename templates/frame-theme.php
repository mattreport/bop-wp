<?php
/**
 * A community page between the active theme's header and footer (inc/frame.php). Works with block themes and classic ones.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_block = wp_is_block_theme();
if ( $bopal_block ) {
	// Before wp_head(), so the styles of the blocks in them are printed there.
	$bopal_header = do_blocks( '<!-- wp:template-part {"slug":"header","area":"header","tagName":"header"} /-->' );
	$bopal_footer = do_blocks( '<!-- wp:template-part {"slug":"footer","area":"footer","tagName":"footer"} /-->' );
	?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php
	echo $bopal_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
} else {
	get_header();
}
echo '<div class="bopal-wrap">'; // One box, so a theme that lays out its content in columns doesn't take the bar and the page apart.
if ( bopal_has_bars() ) {
	bbp_get_template_part( 'bopal', 'appbar' );
}
?>
<main id="bopal-main" class="bopal-board-main">
	<?php bopal_frame_content(); ?>
</main>
</div>
<?php
if ( ! $bopal_block ) {
	get_footer();
	return;
}
echo $bopal_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
?>
</div>
<?php wp_footer(); ?>
</body>
</html>
