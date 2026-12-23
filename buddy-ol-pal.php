<?php
/**
 * Plugin Name:       Buddy Ol’ Pal
 * Plugin URI:        https://github.com/mattreport/bop-wp
 * Description:       Turns bbPress and BuddyPress into one members-only community with spaces, a feed, profiles, messages and a library, styled like a modern community app. A setup guide installs whatever is missing. Works with LifterLMS and Gravity Forms when you use them.
 * Version:           0.1.3
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Matt Medeiros
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       buddy-ol-pal
 *
 * There is no "Requires Plugins" header on purpose: WordPress would then refuse to activate this plugin until bbPress and
 * BuddyPress are active, and the setup guide that installs them (inc/setup.php) could never run.
 *
 * Two stages. Until setup is finished the plugin only adds its admin screens and changes nothing on the site. After that,
 * and while bbPress and BuddyPress are active, the community itself loads (bopal_load_community below).
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

define( 'BOPAL_VERSION', '0.1.3' );
define( 'BOPAL_FILE', __FILE__ );
define( 'BOPAL_DIR', __DIR__ );
define( 'BOPAL_URL', plugin_dir_url( __FILE__ ) );

require_once BOPAL_DIR . '/inc/helpers.php';
require_once BOPAL_DIR . '/inc/dependencies.php';
require_once BOPAL_DIR . '/inc/configure.php';
require_once BOPAL_DIR . '/inc/privacy.php';
if ( is_admin() ) {
	require_once BOPAL_DIR . '/inc/admin.php';
	require_once BOPAL_DIR . '/inc/setup.php';
	require_once BOPAL_DIR . '/inc/settings.php';
}

/**
 * Loads the community once setup is done and both required plugins are running. Before bbPress and BuddyPress start
 * (plugins_loaded, priority 10), so their template and navigation hooks still see ours.
 */
function bopal_load_community() {
	if ( ! bopal_is_live() ) {
		return;
	}
	foreach ( array( 'frame', 'accounts', 'board', 'profiles', 'signup', 'library', 'course-spaces' ) as $file ) {
		require_once BOPAL_DIR . "/inc/$file.php";
	}
	if ( class_exists( 'LifterLMS' ) ) {
		require_once BOPAL_DIR . '/inc/lifterlms.php';
	}
	if ( class_exists( 'GFForms' ) ) {
		require_once BOPAL_DIR . '/inc/gravityforms.php';
	}
}
add_action( 'plugins_loaded', 'bopal_load_community', 1 );

/**
 * Activation: open the setup guide next, unless setup was finished before.
 *
 * @param bool $network_wide Activated for a whole network.
 */
function bopal_activate( $network_wide ) {
	delete_option( 'rewrite_rules' );
	// Not when several plugins are activated at once, or for a network: there is no single site to set up then.
	if ( ! $network_wide && ! isset( $_GET['activate-multi'] ) && ! get_option( 'bopal_ready' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only decides on a redirect.
		add_option( 'bopal_open_setup', 1, '', false );
	}
}
register_activation_hook( __FILE__, 'bopal_activate' );

register_deactivation_hook( __FILE__, fn() => delete_option( 'rewrite_rules' ) );
