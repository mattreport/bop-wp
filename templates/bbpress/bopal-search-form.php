<?php
/**
 * Community search box. bbPress turns the request into /community/search/<terms>/.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

if ( ! bbp_allow_search() ) {
	return;
}
// On the search page the box is the page's main field: its own id, and focused when nothing has been searched yet.
$bopal_page = (bool) get_query_var( 'bopal_search_page' ); // Set by content-search.php.
$bopal_id   = $bopal_page ? 'bopal-search-page' : 'bopal-search';
?>
<form class="bopal-search" role="search" method="get" action="<?php echo esc_url( bbp_get_search_url() ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $bopal_id ); ?>"><?php esc_html_e( 'Search the community', 'buddy-ol-pal' ); ?></label>
	<svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><circle cx="8.5" cy="8.5" r="5.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m13 13 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
	<input type="hidden" name="action" value="bbp-search-request">
	<input type="search" name="bbp_search" id="<?php echo esc_attr( $bopal_id ); ?>" value="<?php echo esc_attr( bbp_get_search_terms() ); ?>" placeholder="<?php esc_attr_e( 'Search posts', 'buddy-ol-pal' ); ?>"<?php echo $bopal_page && ! bbp_get_search_terms() ? ' autofocus' : ''; ?> enterkeyhint="search">
</form>
