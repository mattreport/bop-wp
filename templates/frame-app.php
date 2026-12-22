<?php
/**
 * A community page with the community's own top bar, in place of the theme's header and footer (inc/frame.php).
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="bopal-skip" href="#bopal-main"><?php esc_html_e( 'Skip to content', 'buddy-ol-pal' ); ?></a>
<?php bbp_get_template_part( 'bopal', bopal_has_bars() ? 'appbar' : 'guestbar' ); ?>
<main id="bopal-main" class="bopal-board-main">
	<?php bopal_frame_content(); ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
