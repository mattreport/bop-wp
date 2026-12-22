<?php
/**
 * The member's course discussions with their progress, on the community home. Loaded only with LifterLMS.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_student = llms_get_student();
$bopal_courses = $bopal_student ? array_filter( $bopal_student->get_courses( array( 'status' => 'enrolled', 'limit' => 10 ) )['results'], 'bopal_course_forum_id' ) : array();
?>
<section class="bopal-card">
	<h2><?php esc_html_e( 'Your course discussions', 'buddy-ol-pal' ); ?></h2>
	<?php if ( $bopal_courses ) : ?>
		<ul class="bopal-rail-list">
			<?php
			foreach ( $bopal_courses as $bopal_course ) :
				$bopal_forum    = bopal_course_forum_id( $bopal_course );
				$bopal_progress = (int) $bopal_student->get_progress( $bopal_course, 'course' );
				$bopal_posts    = bbp_get_forum_topic_count( $bopal_forum, true, true );
				?>
				<li>
					<a href="<?php echo esc_url( bbp_get_forum_permalink( $bopal_forum ) ); ?>"><?php echo esc_html( get_the_title( $bopal_course ) ); ?></a>
					<span class="bopal-progress" style="--p:<?php echo (int) $bopal_progress; ?>%"><span></span></span>
					<?php /* translators: 1: percent complete, 2: number of posts */ ?>
					<small><?php echo esc_html( sprintf( _n( '%1$d%% complete · %2$d post', '%1$d%% complete · %2$d posts', $bopal_posts, 'buddy-ol-pal' ), $bopal_progress, $bopal_posts ) ); ?></small>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p><?php esc_html_e( 'Each course has its own space. Start a course and its discussion shows up here.', 'buddy-ol-pal' ); ?></p>
		<?php if ( bopal_catalog_url() ) : ?>
			<p><a href="<?php echo esc_url( bopal_catalog_url() ); ?>"><?php esc_html_e( 'Browse courses', 'buddy-ol-pal' ); ?></a></p>
		<?php endif; ?>
	<?php endif; ?>
</section>
