<?php
/**
 * Community side navigation: Home, the general spaces, then the spaces of the member's courses. On phones it becomes
 * a row of pills with only the member's own spaces and an All spaces pill.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_spaces  = bopal_board_spaces();
$bopal_current = bbp_is_single_topic() ? bbp_get_topic_forum_id() : ( bbp_is_single_forum() ? bbp_get_forum_id() : 0 );
$bopal_unread  = bopal_board_unread_spaces();

$bopal_space_link = function ( $forum ) use ( $bopal_current, $bopal_unread ) {
	$count = bbp_get_forum_topic_count( $forum->ID, true, true );
	$new   = $bopal_unread[ $forum->ID ] ?? 0;
	printf(
		'<li><a class="bopal-space" href="%1$s"%2$s>%3$s<span class="bopal-space__name">%4$s</span>%5$s%6$s</a></li>',
		esc_url( bbp_get_forum_permalink( $forum->ID ) ),
		$bopal_current === $forum->ID ? ' aria-current="page"' : '',
		bopal_space_icon( $forum ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
		esc_html( $forum->post_title ),
		/* translators: %d: number of new posts and replies */
		$new ? '<span class="bopal-space__new"><span class="screen-reader-text">' . esc_html( sprintf( _n( '%d new', '%d new', $new, 'buddy-ol-pal' ), $new ) ) . '</span></span>' : '',
		$count ? '<span class="bopal-space__count">' . (int) $count . '</span>' : ''
	);
};
?>
<nav class="bopal-board__nav" aria-label="<?php esc_attr_e( 'Community spaces', 'buddy-ol-pal' ); ?>">
	<?php get_query_var( 'bopal_search_page' ) || bbp_get_template_part( 'bopal', 'search-form' ); ?>
	<ul class="bopal-spaces">
		<?php if ( bbp_allow_search() ) : // Phones: search is a chip that opens the search page. ?>
			<li class="bopal-spaces__search"><a class="bopal-space" href="<?php echo esc_url( bbp_get_search_url() ); ?>"<?php echo get_query_var( 'bopal_search_page' ) ? ' aria-current="page"' : ''; ?>><span class="bopal-space__icon" aria-hidden="true"><svg viewBox="0 0 20 20" width="15" height="15"><circle cx="8.5" cy="8.5" r="5.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m13 13 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><span class="bopal-space__name"><?php esc_html_e( 'Search', 'buddy-ol-pal' ); ?></span></a></li>
		<?php endif; ?>
		<li><a class="bopal-space" href="<?php echo esc_url( bopal_board_url() ); ?>"<?php echo bopal_board_is_home() ? ' aria-current="page"' : ''; ?>><span class="bopal-space__icon bopal-space__icon--home" aria-hidden="true"><svg viewBox="0 0 20 20" width="16" height="16"><path d="M3 9.5 10 3l7 6.5V17h-4.5v-4.5h-5V17H3z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span><span class="bopal-space__name"><?php esc_html_e( 'Home', 'buddy-ol-pal' ); ?></span></a></li>
		<li><a class="bopal-space" href="<?php echo esc_url( bopal_library_url() ); ?>"<?php echo bopal_library_is_page() ? ' aria-current="page"' : ''; ?>><span class="bopal-space__icon bopal-space__icon--home" aria-hidden="true"><svg viewBox="0 0 20 20" width="16" height="16"><path d="M4 3.5h3v13H4zM8.5 3.5h3v13h-3zM13 4.2l2.8-.7 2.7 12.6-2.8.6z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg></span><span class="bopal-space__name"><?php esc_html_e( 'Library', 'buddy-ol-pal' ); ?></span></a></li>
		<?php // Phones reach it from the space switcher. ?>
			<li class="bopal-spaces__members"><a class="bopal-space" href="<?php echo esc_url( bp_get_members_directory_permalink() ); ?>"<?php echo bp_is_members_directory() ? ' aria-current="page"' : ''; ?>><span class="bopal-space__icon" aria-hidden="true"><svg viewBox="0 0 20 20" width="16" height="16"><circle cx="7.5" cy="7" r="3" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M2 17c.6-3 2.8-4.5 5.5-4.5S12.4 14 13 17M13 4.2a3 3 0 0 1 0 5.6M15 12.8c1.6.6 2.6 2 3 4.2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span class="bopal-space__name"><?php esc_html_e( 'Members', 'buddy-ol-pal' ); ?></span></a></li>
	</ul>
	<?php // Phones: the member's own spaces (pinned, recent, then the rest up to five), and a way to all of them. ?>
	<ul class="bopal-spaces bopal-spaces--mine">
		<?php
		foreach ( bopal_board_my_spaces() as $bopal_forum ) {
			$bopal_space_link( $bopal_forum );
		}
		?>
		<li><a class="bopal-space bopal-space--all" href="<?php echo esc_url( bopal_board_spaces_url() ); ?>"<?php echo bopal_board_is_spaces_page() ? ' aria-current="page"' : ''; ?>><span class="bopal-space__name"><?php esc_html_e( 'All spaces', 'buddy-ol-pal' ); ?></span><span class="bopal-arrow" aria-hidden="true">→</span></a></li>
	</ul>
	<?php if ( $bopal_spaces['spaces'] ) : ?>
		<p class="bopal-spaces__label"><?php esc_html_e( 'Spaces', 'buddy-ol-pal' ); ?></p>
		<ul class="bopal-spaces bopal-spaces--all">
			<?php
			foreach ( $bopal_spaces['spaces'] as $bopal_forum ) {
				$bopal_space_link( $bopal_forum );
			}
			?>
		</ul>
	<?php endif; ?>
	<?php if ( $bopal_spaces['courses'] ) : ?>
		<p class="bopal-spaces__label"><a href="<?php echo esc_url( bbp_get_forum_permalink( bopal_board_courses_category() ) ); ?>"><?php esc_html_e( 'Course discussions', 'buddy-ol-pal' ); ?></a></p>
		<ul class="bopal-spaces bopal-spaces--all">
			<?php
			foreach ( $bopal_spaces['courses'] as $bopal_forum ) {
				$bopal_space_link( $bopal_forum );
			}
			?>
		</ul>
	<?php endif; ?>
</nav>
<?php // Phones: bring the current space's chip into view when it's off-screen, again once the web font has changed the chip widths. ?>
<script>(function(n){var a=n&&n.querySelector('.bopal-spaces [aria-current]');function f(){if(!a||n.scrollWidth<=n.clientWidth){return;}var r=a.getBoundingClientRect(),b=n.getBoundingClientRect();if(r.left<b.left||r.right>b.right){n.scrollLeft+=r.left-b.left-16;}}f();if(document.fonts){document.fonts.ready.then(f);}})(document.currentScript.previousElementSibling);</script>
