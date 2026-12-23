<?php
/**
 * Every space the member can see, in groups: the community spaces, then the spaces of their courses. Each row shows
 * what's new since they last opened it and a star that pins it to their pills. Used by the All spaces page and the
 * top bar's space switcher on phones.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_all     = bopal_board_spaces();
$bopal_unread  = bopal_board_unread_spaces();
$bopal_current = bbp_is_single_topic() ? bbp_get_topic_forum_id() : ( bbp_is_single_forum() ? bbp_get_forum_id() : 0 );

$bopal_row   = function ( $forum, $icon, $meta ) use ( $bopal_unread, $bopal_current ) {
	$new = $bopal_unread[ $forum->ID ] ?? 0;
	printf(
		'<li class="bopal-spacelist__row"><a class="bopal-spacelist__link" href="%1$s"%2$s>%3$s<span class="bopal-spacelist__text"><span class="bopal-spacelist__name">%4$s</span><span class="bopal-spacelist__meta">%5$s</span></span>%6$s</a>%7$s</li>',
		esc_url( bbp_get_forum_permalink( $forum->ID ) ),
		$bopal_current === $forum->ID ? ' aria-current="page"' : '',
		$icon, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built below from escaped parts.
		esc_html( $forum->post_title ),
		$meta, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built below from escaped parts.
		/* translators: %d: number of new posts and replies */
		$new ? '<span class="bopal-spacelist__new" aria-label="' . esc_attr( sprintf( _n( '%d new', '%d new', $new, 'buddy-ol-pal' ), $new ) ) . '">' . (int) min( $new, 99 ) . '</span>' : '',
		bopal_board_pin_button( $forum->ID ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
	);
};
$bopal_posts = function ( $forum_id ) {
	$count = bbp_get_forum_topic_count( $forum_id, true, true );
	/* translators: %d: number of posts */
	return esc_html( sprintf( _n( '%d post', '%d posts', $count, 'buddy-ol-pal' ), $count ) );
};
?>
<div class="bopal-spacelist">
	<?php if ( $bopal_all['spaces'] ) : ?>
		<h2 class="bopal-spacelist__group"><?php esc_html_e( 'Community', 'buddy-ol-pal' ); ?></h2>
		<ul>
			<?php
			foreach ( $bopal_all['spaces'] as $bopal_forum ) {
				$bopal_row( $bopal_forum, bopal_space_icon( $bopal_forum ), $bopal_posts( $bopal_forum->ID ) );
			}
			?>
			<li class="bopal-spacelist__row"><a class="bopal-spacelist__link" href="<?php echo esc_url( bopal_library_url() ); ?>"<?php echo bopal_library_is_page() ? ' aria-current="page"' : ''; ?>><span class="bopal-space__icon" aria-hidden="true"><svg viewBox="0 0 20 20" width="18" height="18"><path d="M4 3.5h3v13H4zM8.5 3.5h3v13h-3zM13 4.2l2.8-.7 2.7 12.6-2.8.6z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg></span><span class="bopal-spacelist__text"><span class="bopal-spacelist__name"><?php esc_html_e( 'Library', 'buddy-ol-pal' ); ?></span><span class="bopal-spacelist__meta"><?php esc_html_e( 'Recordings, articles and downloads', 'buddy-ol-pal' ); ?></span></span></a></li>
							<li class="bopal-spacelist__row"><a class="bopal-spacelist__link" href="<?php echo esc_url( bp_get_members_directory_permalink() ); ?>"><span class="bopal-space__icon" aria-hidden="true"><svg viewBox="0 0 20 20" width="18" height="18"><circle cx="7.5" cy="7" r="3" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M2 17c.6-3 2.8-4.5 5.5-4.5S12.4 14 13 17M13 4.2a3 3 0 0 1 0 5.6M15 12.8c1.6.6 2.6 2 3 4.2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span class="bopal-spacelist__text"><span class="bopal-spacelist__name"><?php esc_html_e( 'Members', 'buddy-ol-pal' ); ?></span><span class="bopal-spacelist__meta"><?php esc_html_e( 'Find people and send a message', 'buddy-ol-pal' ); ?></span></span></a></li>
		</ul>
	<?php endif; ?>

	<?php if ( class_exists( 'LifterLMS' ) ) : ?>
		<h2 class="bopal-spacelist__group"><?php esc_html_e( 'Your course discussions', 'buddy-ol-pal' ); ?></h2>
		<?php if ( $bopal_all['courses'] ) : ?>
			<ul>
				<?php
				foreach ( $bopal_all['courses'] as $bopal_forum ) {
					$bopal_course   = bopal_space_course( $bopal_forum->ID );
					$bopal_progress = bopal_course_progress( $bopal_course );
					$bopal_meta     = $bopal_posts( $bopal_forum->ID );
					if ( null !== $bopal_progress ) {
						/* translators: %d: percent of the course complete */
						$bopal_meta .= ' · ' . esc_html( sprintf( __( '%d%% complete', 'buddy-ol-pal' ), $bopal_progress ) ) . '<span class="bopal-progress" style="--p:' . $bopal_progress . '%"><span></span></span>';
					}
					$bopal_row( $bopal_forum, bopal_space_icon( $bopal_forum ), $bopal_meta );
				}
				?>
			</ul>
		<?php endif; ?>
		<p class="bopal-spacelist__note">
			<?php echo esc_html( $bopal_all['courses'] ? __( 'Start another course and its discussion shows up here.', 'buddy-ol-pal' ) : __( 'Each course has its own discussion. Start a course and it shows up here.', 'buddy-ol-pal' ) ); ?>
			<?php if ( bopal_catalog_url() ) : ?>
				<a href="<?php echo esc_url( bopal_catalog_url() ); ?>"><?php esc_html_e( 'Browse courses', 'buddy-ol-pal' ); ?></a>
			<?php endif; ?>
		</p>
	<?php endif; ?>
</div>
