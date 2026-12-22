<?php
/**
 * A member's profile, in the community board's layout: spaces on the left, the profile header, then BuddyPress's tabs
 * (About, Posts, and the member's own Notifications, Messages and Settings) and the open tab.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_id       = bp_displayed_user_id();
$bopal_user     = get_userdata( $bopal_id );
$bopal_headline = bopal_profile_field( $bopal_id, 'Headline' );
$bopal_location = bopal_profile_field( $bopal_id, 'Location' );
$bopal_website  = bopal_profile_field( $bopal_id, 'Website' );
$bopal_posts    = (int) count_user_posts( $bopal_id, 'topic' );
$bopal_replies  = (int) count_user_posts( $bopal_id, 'reply' );
?>
<div class="bopal-board bopal-board--profile">

	<?php bbp_get_template_part( 'bopal', 'nav' ); ?>

	<div class="bopal-board__main">
		<?php bp_nouveau_member_hook( 'before', 'home_content' ); ?>

		<?php // A member's own notifications, messages and settings get a compact header, so the tab content starts higher. ?>
		<header id="item-header" class="bopal-card bopal-profile<?php echo ( bp_is_user_profile() && ! bp_is_user_profile_edit() ) || bp_is_current_component( 'forums' ) ? '' : ' bopal-profile--compact'; ?>" data-bp-item-id="<?php echo esc_attr( $bopal_id ); ?>" data-bp-item-component="members">
			<div class="bopal-profile__cover" aria-hidden="true"></div>
			<div class="bopal-profile__top">
				<?php echo bopal_board_avatar( $bopal_id, 96 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
				<div class="bopal-profile__actions">
					<?php if ( bp_is_my_profile() && bp_is_user_profile_edit() ) : ?>
						<a class="bopal-pill" href="<?php echo esc_url( bp_members_get_user_url( $bopal_id ) ); ?>"><?php esc_html_e( 'View profile', 'buddy-ol-pal' ); ?></a>
					<?php elseif ( bp_is_my_profile() ) : ?>
						<a class="bopal-pill" href="<?php echo esc_url( bopal_account_url( $bopal_id ) ); ?>"><?php esc_html_e( 'Edit profile', 'buddy-ol-pal' ); ?></a>
					<?php elseif ( bp_is_active( 'messages' ) && is_user_logged_in() ) : ?>
						<a class="bopal-pill bopal-pill--primary" href="<?php echo esc_url( bp_get_send_private_message_link() ); ?>"><?php esc_html_e( 'Message', 'buddy-ol-pal' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
			<h1 class="bopal-profile__name"><?php echo bopal_board_name( $bopal_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></h1>
			<p class="bopal-profile__handle">@<?php echo esc_html( $bopal_user ? $bopal_user->user_nicename : '' ); ?></p>
			<?php if ( $bopal_headline ) : ?>
				<p class="bopal-profile__headline"><?php echo esc_html( $bopal_headline ); ?></p>
			<?php endif; ?>
			<p class="bopal-profile__meta">
				<?php if ( $bopal_location ) : ?>
					<span><?php echo esc_html( $bopal_location ); ?></span>
				<?php endif; ?>
				<?php if ( $bopal_user ) : ?>
					<?php /* translators: %s: month and year */ ?>
					<span><?php echo esc_html( sprintf( __( 'Joined %s', 'buddy-ol-pal' ), wp_date( 'F Y', strtotime( $bopal_user->user_registered ) ) ) ); ?></span>
				<?php endif; ?>
				<?php if ( $bopal_website ) : ?>
					<a href="<?php echo esc_url( $bopal_website ); ?>" rel="nofollow ugc noopener" target="_blank"><?php echo esc_html( preg_replace( '#^https?://(www\.)?|/$#', '', $bopal_website ) ); ?></a>
				<?php endif; ?>
			</p>
			<ul class="bopal-profile__stats">
				<?php /* translators: %s: number of posts */ ?>
				<li><?php echo wp_kses( sprintf( _n( '%s post', '%s posts', $bopal_posts, 'buddy-ol-pal' ), '<strong>' . number_format_i18n( $bopal_posts ) . '</strong>' ), array( 'strong' => array() ) ); ?></li>
				<?php /* translators: %s: number of replies */ ?>
				<li><?php echo wp_kses( sprintf( _n( '%s reply', '%s replies', $bopal_replies, 'buddy-ol-pal' ), '<strong>' . number_format_i18n( $bopal_replies ) . '</strong>' ), array( 'strong' => array() ) ); ?></li>
			</ul>
		</header>

		<div class="bp-wrap">
			<?php bp_get_template_part( 'members/single/parts/item-nav' ); ?>
			<div id="item-body" class="item-body">
				<?php if ( bp_is_user_profile() && bp_is_current_action( 'public' ) && ! $bopal_headline && ! bopal_profile_field( $bopal_id, 'About' ) ) : ?>
					<div class="bopal-card bopal-empty-profile">
						<?php if ( bp_is_my_profile() ) : ?>
							<p><strong><?php esc_html_e( 'Tell members who you are', 'buddy-ol-pal' ); ?></strong> <?php esc_html_e( 'Add a photo, a headline and a few lines about your work. It shows next to everything you post.', 'buddy-ol-pal' ); ?></p>
							<a class="bopal-pill bopal-pill--primary" href="<?php echo esc_url( bopal_account_url( $bopal_id ) ); ?>"><?php esc_html_e( 'Complete your profile', 'buddy-ol-pal' ); ?></a>
						<?php else : ?>
							<?php /* translators: %s: member first name */ ?>
							<p><?php echo esc_html( sprintf( __( '%s hasn’t filled in their profile yet.', 'buddy-ol-pal' ), (string) strtok( bp_core_get_user_displayname( $bopal_id ), ' ' ) ) ); ?></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php bp_nouveau_member_template_part(); ?>
			</div>
			<?php /* On phones the tab rows scroll sideways; bring the current tab into view. */ ?>
			<script>(function(w){function f(){w.querySelectorAll('.bp-navs ul').forEach(function(n){var a=n.querySelector('li.selected,li.current');if(!a||n.scrollWidth<=n.clientWidth){return;}var r=a.getBoundingClientRect(),b=n.getBoundingClientRect();if(r.left<b.left||r.right>b.right){n.scrollLeft+=r.left-b.left-16;}});}f();if(document.fonts){document.fonts.ready.then(f);}})(document.currentScript.parentElement);</script>
		</div>

		<?php bp_nouveau_member_hook( 'after', 'home_content' ); ?>
	</div>
</div>
