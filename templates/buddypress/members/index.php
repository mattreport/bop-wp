<?php
/**
 * Members: everyone in the community as cards (photo, name, headline, location), with search by name and a sort. Each
 * card opens the profile and has a Message button. Rendered on the server; BuddyPress's own directory loads by AJAX.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- search and sort only read.
$bopal_q     = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
$bopal_sorts = array(
	'active'       => __( 'Active', 'buddy-ol-pal' ),
	'newest'       => __( 'Newest', 'buddy-ol-pal' ),
	'alphabetical' => __( 'A–Z', 'buddy-ol-pal' ),
);
$bopal_sort  = sanitize_key( wp_unslash( $_GET['sort'] ?? '' ) );
$bopal_sort  = isset( $bopal_sorts[ $bopal_sort ] ) ? $bopal_sort : 'active';
// phpcs:enable
$bopal_compose = bp_is_active( 'messages' ) ? bp_loggedin_user_url( bp_members_get_path_chunks( array( bp_get_messages_slug(), 'compose' ) ) ) : '';
?>
<div class="bopal-board bopal-board--members">

	<?php bbp_get_template_part( 'bopal', 'nav' ); ?>

	<div class="bopal-board__main">
		<header class="bopal-board__head">
			<div>
				<h1><?php esc_html_e( 'Members', 'buddy-ol-pal' ); ?></h1>
				<p class="bopal-board__desc"><?php esc_html_e( 'Find people by name, see what they work on, and send a message.', 'buddy-ol-pal' ); ?></p>
			</div>
		</header>

		<form class="bopal-members-find" role="search" method="get" action="<?php echo esc_url( bp_get_members_directory_permalink() ); ?>">
			<label class="bopal-members-find__q">
				<span class="screen-reader-text"><?php esc_html_e( 'Search members', 'buddy-ol-pal' ); ?></span>
				<svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><circle cx="8.5" cy="8.5" r="5.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m13 13 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
				<input type="search" name="q" value="<?php echo esc_attr( $bopal_q ); ?>" placeholder="<?php esc_attr_e( 'Search by name', 'buddy-ol-pal' ); ?>" autocomplete="off">
			</label>
			<label class="bopal-members-find__sort">
				<span class="screen-reader-text"><?php esc_html_e( 'Sort', 'buddy-ol-pal' ); ?></span>
				<select name="sort" onchange="this.form.submit()">
					<?php foreach ( $bopal_sorts as $bopal_key => $bopal_label ) : ?>
						<option value="<?php echo esc_attr( $bopal_key ); ?>"<?php selected( $bopal_sort, $bopal_key ); ?>><?php echo esc_html( $bopal_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button type="submit" class="screen-reader-text"><?php esc_html_e( 'Search', 'buddy-ol-pal' ); ?></button>
		</form>

		<?php if ( bp_has_members( array( 'type' => $bopal_sort, 'search_terms' => $bopal_q ? $bopal_q : false, 'per_page' => 24 ) ) ) : ?>
			<?php if ( $bopal_q ) : ?>
				<?php /* translators: 1: number of members, 2: search terms */ ?>
				<p class="bopal-members__count"><?php echo esc_html( sprintf( _n( '%1$s member matches “%2$s”', '%1$s members match “%2$s”', (int) $GLOBALS['members_template']->total_member_count, 'buddy-ol-pal' ), number_format_i18n( $GLOBALS['members_template']->total_member_count ), $bopal_q ) ); ?></p>
			<?php endif; ?>
			<ul class="bopal-members">
				<?php
				while ( bp_members() ) :
					bp_the_member();
					$bopal_id       = (int) bp_get_member_user_id();
					$bopal_url      = bp_get_member_permalink();
					$bopal_headline = bopal_profile_field( $bopal_id, 'Headline' );
					$bopal_location = bopal_profile_field( $bopal_id, 'Location' );
					?>
					<li class="bopal-member">
						<a class="bopal-member__photo" href="<?php echo esc_url( $bopal_url ); ?>" tabindex="-1" aria-hidden="true"><?php echo bopal_board_avatar( $bopal_id, 56 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></a>
						<div class="bopal-member__text">
							<p class="bopal-member__name"><?php echo bopal_board_name( $bopal_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></p>
							<?php if ( $bopal_headline ) : ?>
								<p class="bopal-member__headline"><?php echo esc_html( $bopal_headline ); ?></p>
							<?php endif; ?>
							<p class="bopal-member__meta">
								<?php if ( $bopal_location ) : ?>
									<span><?php echo esc_html( $bopal_location ); ?></span>
								<?php endif; ?>
								<?php $bopal_seen = bp_get_user_last_activity( $bopal_id ); ?>
								<?php if ( $bopal_seen ) : ?>
									<?php /* translators: %s: time since, such as "3 hours" */ ?>
									<span><?php echo esc_html( sprintf( __( 'Active %s ago', 'buddy-ol-pal' ), human_time_diff( strtotime( $bopal_seen . ' UTC' ) ) ) ); ?></span>
								<?php endif; ?>
							</p>
						</div>
						<?php if ( $bopal_compose && bp_loggedin_user_id() !== $bopal_id ) : ?>
							<?php /* translators: %s: member name */ ?>
							<a class="bopal-pill bopal-member__message" href="<?php echo esc_url( add_query_arg( 'r', bp_members_get_user_slug( $bopal_id ), $bopal_compose ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Message %s', 'buddy-ol-pal' ), bp_get_member_name() ) ); ?>"><?php esc_html_e( 'Message', 'buddy-ol-pal' ); ?></a>
						<?php endif; ?>
					</li>
				<?php endwhile; ?>
			</ul>
			<?php if ( $GLOBALS['members_template']->total_member_count > 24 ) : ?>
				<nav class="bopal-members__pages" aria-label="<?php esc_attr_e( 'More members', 'buddy-ol-pal' ); ?>"><?php bp_members_pagination_links(); ?></nav>
			<?php endif; ?>
		<?php else : ?>
			<?php /* translators: %s: search terms */ ?>
			<p class="bopal-empty"><?php echo esc_html( $bopal_q ? sprintf( __( 'No one matches “%s”. Try a first or last name.', 'buddy-ol-pal' ), $bopal_q ) : __( 'No members yet.', 'buddy-ol-pal' ) ); ?></p>
		<?php endif; ?>
	</div>
</div>
