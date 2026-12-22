<?php
/**
 * One Library item as a card: image, type, title, introduction, and a lock when the member's level doesn't open it.
 * Used by the Library and by "New in the Library" on the community home.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

$bopal_id     = get_the_ID();
$bopal_locked = bopal_library_locked( $bopal_id );
$bopal_intro  = has_excerpt() || ! $bopal_locked ? wp_trim_words( get_the_excerpt(), 24 ) : '';
?>
<article class="bopal-card bopal-libitem<?php echo $bopal_locked ? ' is-locked' : ''; ?>">
	<div class="bopal-libitem__image" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'medium_large', array( 'alt' => '' ) ); ?>
		<?php endif; ?>
		<?php if ( $bopal_locked ) : ?>
			<span class="bopal-libitem__lock"><?php echo bopal_library_lock_icon( 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
		<?php endif; ?>
	</div>
	<div class="bopal-libitem__text">
		<p class="bopal-libitem__meta">
			<span><?php echo esc_html( bopal_library_type_label( $bopal_id ) ); ?></span>
			<span><?php echo esc_html( get_the_date() ); ?></span>
			<?php if ( 'paid' === bopal_library_access( $bopal_id ) ) : ?>
				<span class="bopal-badge bopal-badge--supporter"><?php echo esc_html( bopal_setting( 'paid_label' ) ); ?></span>
			<?php endif; ?>
		</p>
		<h3 class="bopal-libitem__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<?php if ( $bopal_intro ) : ?>
			<p class="bopal-libitem__intro"><?php echo esc_html( $bopal_intro ); ?></p>
		<?php endif; ?>
	</div>
</article>
