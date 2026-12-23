<?php
/**
 * A space: its header (with the course, for course spaces), the composer and its posts. A category lists the
 * spaces in it instead.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_forum_id  = bbp_get_forum_id();
$bopal_course_id = bopal_space_course( $bopal_forum_id );
$bopal_course    = $bopal_course_id ? get_post( $bopal_course_id ) : null;
$bopal_count     = bbp_get_forum_topic_count( $bopal_forum_id, true, true );
?>
<div id="bbpress-forums" class="bbpress-wrapper bopal-board">

	<?php bbp_get_template_part( 'bopal', 'nav' ); ?>

	<div class="bopal-board__main">
		<?php if ( post_password_required( $bopal_forum_id ) ) : ?>
			<?php bbp_get_template_part( 'form', 'protected' ); ?>
		<?php else : ?>
			<header class="bopal-board__head<?php echo $bopal_course ? ' bopal-board__head--course' : ''; ?>">
				<?php if ( $bopal_course && has_post_thumbnail( $bopal_course ) ) : ?>
					<?php echo get_the_post_thumbnail( $bopal_course, 'medium', array( 'class' => 'bopal-board__thumb', 'alt' => '' ) ); ?>
				<?php endif; ?>
				<div>
					<p class="bopal-eyebrow"><?php echo esc_html( $bopal_course ? __( 'Course discussion', 'buddy-ol-pal' ) : ( bbp_is_forum_category() ? __( 'Spaces', 'buddy-ol-pal' ) : __( 'Space', 'buddy-ol-pal' ) ) ); ?></p>
					<h1><?php bbp_forum_title(); ?></h1>
					<?php // Course spaces skip the description: the course page has it, and "Go to the course" is one tap away. ?>
					<?php if ( ! $bopal_course && bbp_get_forum_content() ) : ?>
						<p class="bopal-board__desc"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( bbp_get_forum_content() ), 40 ) ); ?></p>
					<?php endif; ?>
					<p class="bopal-board__meta">
						<?php /* translators: %d: number of posts */ ?>
						<span><?php echo esc_html( sprintf( _n( '%d post', '%d posts', $bopal_count, 'buddy-ol-pal' ), $bopal_count ) ); ?></span>
						<?php if ( $bopal_course ) : ?>
							<a href="<?php echo esc_url( get_permalink( $bopal_course ) ); ?>"><?php esc_html_e( 'Go to the course', 'buddy-ol-pal' ); ?> <span class="bopal-arrow" aria-hidden="true">&rarr;</span></a>
						<?php endif; ?>
						<?php bbp_forum_subscription_link(); ?>
					</p>
				</div>
			</header>

			<?php if ( bbp_is_forum_category() ) : ?>
				<ul class="bopal-space-grid">
					<?php foreach ( get_posts( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => array( 'publish', 'private' ), 'post_parent' => $bopal_forum_id, 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ) as $bopal_child ) : ?>
						<?php
						$bopal_child_course = bopal_space_course( $bopal_child->ID );
						$bopal_n            = bbp_get_forum_topic_count( $bopal_child->ID, true, true );
						?>
						<li class="bopal-card bopal-space-card">
							<?php echo $bopal_child_course ? get_the_post_thumbnail( $bopal_child_course, 'medium', array( 'alt' => '' ) ) : ''; ?>
							<a href="<?php echo esc_url( bbp_get_forum_permalink( $bopal_child->ID ) ); ?>"><?php echo esc_html( $bopal_child->post_title ); ?></a>
							<?php /* translators: %d: number of posts */ ?>
							<small><?php echo esc_html( sprintf( _n( '%d post', '%d posts', $bopal_n, 'buddy-ol-pal' ), $bopal_n ) ); ?></small>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<?php bbp_get_template_part( 'bopal', 'composer' ); ?>

				<?php bbp_get_template_part( 'bopal', 'feed-tabs' ); ?>
				<?php if ( bbp_has_topics( bopal_board_feed_args() ) ) : ?>
					<?php bbp_get_template_part( 'loop', 'topics' ); ?>
					<?php bbp_get_template_part( 'pagination', 'topics' ); ?>
				<?php else : ?>
					<?php bbp_get_template_part( 'bopal', 'feed-empty' ); ?>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
