<?php
/**
 * The small toolbar under the text box in the post and reply sheets: mention, bold (**text**), link (a plain address,
 * which bbPress links) and list (• lines). assets/community.js wires the buttons; without it they stay hidden.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="bopal-sheet__tools" role="toolbar" aria-label="<?php esc_attr_e( 'Formatting', 'buddy-ol-pal' ); ?>" data-bold="<?php esc_attr_e( 'bold', 'buddy-ol-pal' ); ?>" data-link="<?php esc_attr_e( 'Link address', 'buddy-ol-pal' ); ?>" hidden>
	<button type="button" data-bopal-tool="mention" aria-label="<?php esc_attr_e( 'Mention a member', 'buddy-ol-pal' ); ?>">@</button>
	<button type="button" data-bopal-tool="bold" aria-label="<?php esc_attr_e( 'Bold', 'buddy-ol-pal' ); ?>"><b>B</b></button>
	<button type="button" data-bopal-tool="link" aria-label="<?php esc_attr_e( 'Add a link', 'buddy-ol-pal' ); ?>"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
	<button type="button" data-bopal-tool="list" aria-label="<?php esc_attr_e( 'Bulleted list', 'buddy-ol-pal' ); ?>"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="4.5" cy="6" r="1.5" fill="currentColor"/><circle cx="4.5" cy="12" r="1.5" fill="currentColor"/><circle cx="4.5" cy="18" r="1.5" fill="currentColor"/></svg></button>
</div>
