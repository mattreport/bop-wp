<?php
/**
 * The Courses page of the community (inc/lifterlms.php): the member's courses with their progress, then the courses they
 * can start.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_mine    = array_filter( bopal_member_courses(), fn( $id ) => 'publish' === get_post_status( $id ) );
$bopal_others  = get_posts( array( 'post_type' => 'course', 'post_status' => 'publish', 'posts_per_page' => 50, 'post__not_in' => $bopal_mine, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
$bopal_student = llms_get_student();
$bopal_image   = fn( $id ) => '<div class="bopal-course__image" aria-hidden="true">' . get_the_post_thumbnail( $id, 'medium_large', array( 'alt' => '' ) ) . '</div>';
?>
<div class="bopal-board bopal-board--courses">

	<?php bbp_get_template_part( 'bopal', 'nav' ); ?>

	<div class="bopal-board__main">
		<header class="bopal-board__head">
			<div>
				<h1><?php esc_html_e( 'Courses', 'buddy-ol-pal' ); ?></h1>
				<p class="bopal-board__desc"><?php esc_html_e( 'Pick up where you left off, or start something new.', 'buddy-ol-pal' ); ?></p>
			</div>
		</header>

		<?php if ( $bopal_mine ) : ?>
			<h2 class="bopal-feed__title"><?php esc_html_e( 'Your courses', 'buddy-ol-pal' ); ?></h2>
			<ul class="bopal-courses">
				<?php
				foreach ( $bopal_mine as $bopal_id ) :
					$bopal_lessons  = array_map( 'intval', llms_get_post( $bopal_id )->get_lessons( 'ids' ) );
					$bopal_total    = count( $bopal_lessons );
					$bopal_done     = count( array_filter( $bopal_lessons, fn( $id ) => $bopal_student->is_complete( $id, 'lesson' ) ) );
					$bopal_next     = $bopal_total > $bopal_done ? (int) $bopal_student->get_next_lesson( $bopal_id ) : 0;
					$bopal_space    = bopal_course_forum_id( $bopal_id );
					if ( ! $bopal_done ) {
						$bopal_label = __( 'Start the course', 'buddy-ol-pal' );
					} elseif ( $bopal_next ) {
						/* translators: %d: lesson number */
						$bopal_label = sprintf( __( 'Continue: lesson %d', 'buddy-ol-pal' ), (int) array_search( $bopal_next, $bopal_lessons, true ) + 1 );
					} else {
						$bopal_label = __( 'Review the course', 'buddy-ol-pal' );
					}
					?>
					<li class="bopal-card bopal-course">
						<?php echo $bopal_image( $bopal_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by WordPress. ?>
						<div class="bopal-course__text">
							<h3><a href="<?php echo esc_url( get_permalink( $bopal_id ) ); ?>"><?php echo esc_html( get_the_title( $bopal_id ) ); ?></a></h3>
							<span class="bopal-progress" style="--p:<?php echo (int) ( $bopal_total ? round( 100 * $bopal_done / $bopal_total ) : 0 ); ?>%"><span></span></span>
							<?php /* translators: 1: lessons completed, 2: lessons in the course */ ?>
							<p><?php echo esc_html( $bopal_total && $bopal_total === $bopal_done ? __( 'Complete', 'buddy-ol-pal' ) : sprintf( __( '%1$d of %2$d lessons', 'buddy-ol-pal' ), $bopal_done, $bopal_total ) ); ?></p>
							<p class="bopal-course__go">
								<a class="bopal-pill bopal-pill--primary" href="<?php echo esc_url( get_permalink( $bopal_next ? $bopal_next : $bopal_id ) ); ?>"><?php echo esc_html( $bopal_label ); ?></a>
								<?php if ( $bopal_space ) : ?>
									<a href="<?php echo esc_url( bbp_get_forum_permalink( $bopal_space ) ); ?>"><?php esc_html_e( 'Discussion', 'buddy-ol-pal' ); ?></a>
								<?php endif; ?>
							</p>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $bopal_others ) : ?>
			<h2 class="bopal-feed__title"><?php echo esc_html( $bopal_mine ? __( 'More courses', 'buddy-ol-pal' ) : __( 'Start a course', 'buddy-ol-pal' ) ); ?></h2>
			<ul class="bopal-courses">
				<?php foreach ( $bopal_others as $bopal_course ) : ?>
					<?php $bopal_total = count( llms_get_post( $bopal_course )->get_lessons( 'ids' ) ); ?>
					<li class="bopal-card bopal-course">
						<?php echo $bopal_image( $bopal_course->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by WordPress. ?>
						<div class="bopal-course__text">
							<h3><a href="<?php echo esc_url( get_permalink( $bopal_course ) ); ?>"><?php echo esc_html( $bopal_course->post_title ); ?></a></h3>
							<?php /* translators: %d: number of lessons */ ?>
							<p><?php echo esc_html( sprintf( _n( '%d lesson', '%d lessons', $bopal_total, 'buddy-ol-pal' ), $bopal_total ) . ( bopal_course_is_free( $bopal_course->ID ) ? ' · ' . __( 'Free', 'buddy-ol-pal' ) : '' ) ); ?></p>
							<p class="bopal-course__go"><a class="bopal-pill" href="<?php echo esc_url( get_permalink( $bopal_course ) ); ?>"><?php esc_html_e( 'See the course', 'buddy-ol-pal' ); ?></a></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php elseif ( ! $bopal_mine ) : ?>
			<p class="bopal-empty"><?php esc_html_e( 'No courses yet. They show up here as soon as they’re published.', 'buddy-ol-pal' ); ?></p>
		<?php endif; ?>
	</div>
</div>
