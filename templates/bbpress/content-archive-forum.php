<?php
/**
 * Community home: spaces, the composer, the latest posts from every space, and a side column (bopal-rail.php).
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

if ( bopal_library_is_page() ) {
	bbp_get_template_part( 'bopal', 'library' );
	return;
}

$bopal_user  = wp_get_current_user();
$bopal_first = $bopal_user->first_name ? $bopal_user->first_name : (string) strtok( trim( $bopal_user->display_name ), ' ' );
$bopal_new   = ! bbp_get_user_topic_count_raw( $bopal_user->ID ) && ! bbp_get_user_reply_count_raw( $bopal_user->ID );
$bopal_intro = get_page_by_path( 'introductions', OBJECT, bbp_get_forum_post_type() );
?>
<div id="bbpress-forums" class="bbpress-wrapper bopal-board bopal-board--home">

	<?php bbp_get_template_part( 'bopal', 'nav' ); ?>

	<div class="bopal-board__main">
		<?php if ( bopal_board_is_spaces_page() ) : ?>
			<header class="bopal-board__head bopal-board__head--spaces">
				<div>
					<h1><?php esc_html_e( 'All spaces', 'buddy-ol-pal' ); ?></h1>
					<p class="bopal-board__desc"><?php esc_html_e( 'Star a space to keep it in your row at the top.', 'buddy-ol-pal' ); ?></p>
				</div>
			</header>
			<?php bbp_get_template_part( 'bopal', 'spaces-list' ); ?>
		<?php else : ?>

		<?php // Phones show the welcome only until a member has posted; the top bar already says where they are. ?>
		<header class="bopal-board__head<?php echo $bopal_new ? '' : ' bopal-board__head--returning'; ?>">
			<div>
				<p class="bopal-eyebrow"><?php echo esc_html( bopal_name() ); ?></p>
				<?php /* translators: %s: member first name */ ?>
				<h1><?php echo esc_html( sprintf( $bopal_new ? __( 'Welcome, %s', 'buddy-ol-pal' ) : __( 'Welcome back, %s', 'buddy-ol-pal' ), $bopal_first ) ); ?></h1>
				<?php if ( bopal_setting( 'tagline' ) ) : ?>
					<p class="bopal-board__desc"><?php echo esc_html( bopal_setting( 'tagline' ) ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<?php if ( $bopal_new ) : ?>
			<?php // Until a member posts: two first steps, as Circle does. ?>
			<section class="bopal-card bopal-start" aria-labelledby="bopal-start-title">
				<h2 id="bopal-start-title"><?php esc_html_e( 'Get started', 'buddy-ol-pal' ); ?></h2>
				<ol>
					<?php if ( bopal_account_url() ) : ?>
						<li><a href="<?php echo esc_url( bopal_account_url() ); ?>"><strong><?php esc_html_e( 'Complete your profile', 'buddy-ol-pal' ); ?></strong><span><?php esc_html_e( 'Add a photo and a line about what you do.', 'buddy-ol-pal' ); ?></span></a></li>
					<?php endif; ?>
					<?php if ( $bopal_intro ) : ?>
						<li><a href="<?php echo esc_url( bbp_get_forum_permalink( $bopal_intro->ID ) ); ?>"><strong><?php esc_html_e( 'Introduce yourself', 'buddy-ol-pal' ); ?></strong><span><?php esc_html_e( 'Say hello and what you’re working on.', 'buddy-ol-pal' ); ?></span></a></li>
					<?php endif; ?>
				</ol>
			</section>
		<?php endif; ?>

		<?php bbp_get_template_part( 'bopal', 'composer' ); ?>

		<?php // The latest Library item, for two weeks. ?>
		<?php $bopal_fresh = bopal_library_query( array( 'posts_per_page' => 1, 'date_query' => array( array( 'after' => '2 weeks ago' ) ) ) ); ?>
		<?php if ( $bopal_fresh->have_posts() ) : ?>
			<section class="bopal-library-new" aria-labelledby="bopal-library-new">
				<div class="bopal-library-new__head">
					<h2 id="bopal-library-new" class="bopal-feed__title"><?php esc_html_e( 'New in the Library', 'buddy-ol-pal' ); ?></h2>
					<a href="<?php echo esc_url( bopal_library_url() ); ?>"><?php esc_html_e( 'See all', 'buddy-ol-pal' ); ?></a>
				</div>
				<?php
				$bopal_fresh->the_post();
				bbp_get_template_part( 'bopal', 'library-item' );
				wp_reset_postdata();
				?>
			</section>
		<?php endif; ?>

		<?php bbp_get_template_part( 'bopal', 'feed-tabs' ); ?>
		<?php if ( bbp_has_topics( bopal_board_feed_args( array( 'show_stickies' => false, 'posts_per_page' => 15 ) ) ) ) : ?>
			<?php bbp_get_template_part( 'loop', 'topics' ); ?>
			<?php bbp_get_template_part( 'pagination', 'topics' ); ?>
		<?php else : ?>
			<?php bbp_get_template_part( 'bopal', 'feed-empty' ); ?>
		<?php endif; ?>
		<?php endif; ?>
	</div>

	<?php if ( ! bopal_board_is_spaces_page() ) : ?>
		<aside class="bopal-board__rail"><?php bbp_get_template_part( 'bopal', 'rail' ); ?></aside>
	<?php endif; ?>
</div>
