<?php
/**
 * The side column of the community home: the member's course discussions (with LifterLMS), the newest members, and the
 * house rules from the settings.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'LifterLMS' ) ) {
	bbp_get_template_part( 'bopal', 'rail-courses' );
}

$bopal_rules = array_filter( array_map( 'trim', explode( "\n", (string) bopal_setting( 'rules' ) ) ) );
?>
<?php if ( bp_has_members( array( 'type' => 'newest', 'per_page' => 5, 'max' => 5 ) ) ) : ?>
	<section class="bopal-card">
		<h2><?php esc_html_e( 'Newest members', 'buddy-ol-pal' ); ?></h2>
		<ul class="bopal-rail-people">
			<?php
			while ( bp_members() ) :
				bp_the_member();
				$bopal_id       = (int) bp_get_member_user_id();
				$bopal_headline = bopal_profile_field( $bopal_id, 'Headline' );
				?>
				<li><?php echo bopal_board_avatar( $bopal_id, 32 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
					<span><a href="<?php echo esc_url( bopal_profile_url( $bopal_id ) ); ?>"><?php echo esc_html( bp_core_get_user_displayname( $bopal_id ) ); ?></a>
					<?php if ( $bopal_headline ) : ?>
						<small><?php echo esc_html( $bopal_headline ); ?></small>
					<?php endif; ?></span></li>
			<?php endwhile; ?>
		</ul>
		<p><a href="<?php echo esc_url( bp_get_members_directory_permalink() ); ?>"><?php esc_html_e( 'All members', 'buddy-ol-pal' ); ?></a></p>
	</section>
<?php endif; ?>
<?php if ( $bopal_rules ) : ?>
	<section class="bopal-card bopal-card--quiet">
		<h2><?php esc_html_e( 'House rules', 'buddy-ol-pal' ); ?></h2>
		<ol class="bopal-rules">
			<?php foreach ( $bopal_rules as $bopal_rule ) : ?>
				<li><?php echo esc_html( $bopal_rule ); ?></li>
			<?php endforeach; ?>
		</ol>
	</section>
<?php endif; ?>
