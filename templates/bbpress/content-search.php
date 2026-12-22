<?php
/**
 * Community search: the search box and matching posts and replies, newest first.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_terms = bbp_get_search_terms();
bbp_set_query_name( bbp_get_search_rewrite_id() );
set_query_var( 'bopal_search_page', true ); // The side navigation and search box read it.
?>
<div id="bbpress-forums" class="bbpress-wrapper bopal-board">

	<?php bbp_get_template_part( 'bopal', 'nav' ); ?>

	<div class="bopal-board__main">
		<header class="bopal-board__head bopal-board__head--search">
			<div>
				<p class="bopal-eyebrow"><?php esc_html_e( 'Search', 'buddy-ol-pal' ); ?></p>
				<h1><?php echo esc_html( $bopal_terms ? sprintf( /* translators: %s: search terms */ __( 'Results for “%s”', 'buddy-ol-pal' ), $bopal_terms ) : __( 'Search the community', 'buddy-ol-pal' ) ); ?></h1>
			</div>
		</header>
		<?php bbp_get_template_part( 'bopal', 'search-form' ); ?>

		<?php if ( $bopal_terms && bbp_has_search_results() ) : ?>
			<?php /* translators: %d: number of results */ ?>
			<h2 class="bopal-feed__title"><?php echo esc_html( sprintf( _n( '%d result', '%d results', bbpress()->search_query->found_posts, 'buddy-ol-pal' ), bbpress()->search_query->found_posts ) ); ?></h2>
			<?php bbp_get_template_part( 'loop', 'search' ); ?>
			<?php bbp_get_template_part( 'pagination', 'search' ); ?>
		<?php elseif ( $bopal_terms ) : ?>
			<p class="bopal-empty"><?php esc_html_e( 'Nothing matches that yet. Try fewer words, or start a post and ask.', 'buddy-ol-pal' ); ?></p>
		<?php endif; ?>
	</div>
</div>
