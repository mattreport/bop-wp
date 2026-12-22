<?php
/**
 * The Library: every members-only post and page (inc/library.php), filtered by type. Items of the paid
 * level show with a lock to everyone else.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filters only read.
$bopal_types = bopal_library_types();
$bopal_type  = sanitize_key( wp_unslash( $_GET['type'] ?? '' ) );
$bopal_type  = isset( $bopal_types[ $bopal_type ] ) ? $bopal_type : '';
$bopal_page  = max( 1, absint( $_GET['show_page'] ?? 1 ) );
// phpcs:enable
$bopal_items = bopal_library_query( array( 'bopal_type' => $bopal_type, 'paged' => $bopal_page ) );
?>
<div id="bbpress-forums" class="bbpress-wrapper bopal-board bopal-board--library">

	<?php bbp_get_template_part( 'bopal', 'nav' ); ?>

	<div class="bopal-board__main">
		<header class="bopal-board__head">
			<div>
				<h1><?php esc_html_e( 'Library', 'buddy-ol-pal' ); ?></h1>
				<p class="bopal-board__desc"><?php esc_html_e( 'Recordings, articles and downloads for members.', 'buddy-ol-pal' ); ?></p>
			</div>
		</header>

		<nav class="bopal-feed-tabs" aria-label="<?php esc_attr_e( 'Show', 'buddy-ol-pal' ); ?>">
			<a href="<?php echo esc_url( bopal_library_url() ); ?>"<?php echo $bopal_type ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'All', 'buddy-ol-pal' ); ?></a>
			<?php foreach ( $bopal_types as $bopal_key => $bopal_labels ) : ?>
				<a href="<?php echo esc_url( bopal_library_url( $bopal_key ) ); ?>"<?php echo $bopal_type === $bopal_key ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $bopal_labels[1] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php if ( $bopal_items->have_posts() ) : ?>
			<div class="bopal-library">
				<?php
				while ( $bopal_items->have_posts() ) {
					$bopal_items->the_post();
					bbp_get_template_part( 'bopal', 'library-item' );
				}
				wp_reset_postdata();
				?>
			</div>
			<?php if ( $bopal_items->max_num_pages > 1 ) : ?>
				<nav class="bopal-members__pages" aria-label="<?php esc_attr_e( 'More items', 'buddy-ol-pal' ); ?>">
					<?php
					echo wp_kses_post(
						paginate_links( array( 'base' => add_query_arg( 'show_page', '%#%', bopal_library_url( $bopal_type ) ), 'format' => '', 'current' => $bopal_page, 'total' => $bopal_items->max_num_pages ) )
					);
					?>
				</nav>
			<?php endif; ?>
			<?php if ( bopal_upgrade_url() && ! bopal_library_can( 'paid' ) ) : ?>
				<aside class="bopal-card bopal-library-upgrade">
					<?php /* translators: %s: name of the paid level */ ?>
					<p><strong><?php esc_html_e( 'Open the whole Library', 'buddy-ol-pal' ); ?></strong> <?php echo esc_html( sprintf( __( '%s members unlock every item.', 'buddy-ol-pal' ), bopal_setting( 'paid_label' ) ) . ' ' . bopal_setting( 'paid_price' ) ); ?></p>
					<?php /* translators: %s: name of the paid level */ ?>
					<a class="bopal-pill bopal-pill--primary" href="<?php echo esc_url( bopal_upgrade_url() ); ?>"><?php echo esc_html( sprintf( __( 'Get %s access', 'buddy-ol-pal' ), bopal_setting( 'paid_label' ) ) ); ?></a>
				</aside>
			<?php endif; ?>
		<?php else : ?>
			<p class="bopal-empty"><?php esc_html_e( 'Nothing here yet. New items show up on the community home too.', 'buddy-ol-pal' ); ?></p>
		<?php endif; ?>
	</div>
</div>
