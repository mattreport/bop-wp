<?php
/**
 * The plugins the community is built on: which are needed, which are optional, and what state each one is in.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

// What the community can't run without: slug => oldest version that works. Apart from the catalog below, because this is
// read on every request before WordPress can translate.
const BOPAL_REQUIRED = array(
	'bbpress'    => '2.6',
	'buddypress' => '12.0',
);

/**
 * The plugins, in the order the setup guide shows them. "file" is the plugin's main file; its folder can differ.
 *
 * @return array<string, array<string, mixed>>
 */
function bopal_plugins() {
	return array(
		'bbpress'                      => array(
			'name'     => 'bbPress',
			'file'     => 'bbpress.php',
			'required' => true,
			'min'      => BOPAL_REQUIRED['bbpress'],
			'about'    => __( 'Spaces, posts and replies.', 'buddy-ol-pal' ),
		),
		'buddypress'                   => array(
			'name'     => 'BuddyPress',
			'file'     => 'bp-loader.php',
			'required' => true,
			'min'      => BOPAL_REQUIRED['buddypress'],
			'about'    => __( 'Member profiles, @mentions, notifications and private messages.', 'buddy-ol-pal' ),
		),
		'lifterlms'                    => array(
			'name'     => 'LifterLMS',
			'file'     => 'lifterlms.php',
			'required' => false,
			'min'      => '7.0',
			'about'    => __( 'Courses. Each course gets its own discussion space, and memberships can unlock the Library.', 'buddy-ol-pal' ),
		),
		'gravityforms'                 => array(
			'name'     => 'Gravity Forms',
			'file'     => 'gravityforms.php',
			'required' => false,
			'min'      => '2.7',
			'url'      => 'https://www.gravityforms.com/', // Not on WordPress.org: bought there, then uploaded.
			'about'    => __( 'Your own Join form, with paid plans if you want them. Needs its User Registration add-on.', 'buddy-ol-pal' ),
		),
		'gravityformsuserregistration' => array(
			'name'     => 'Gravity Forms User Registration Add-On',
			'file'     => 'userregistration.php',
			'required' => false,
			'min'      => '5.0',
			'needs'    => 'gravityforms',
			'url'      => 'https://www.gravityforms.com/add-ons/user-registration/',
			'about'    => __( 'Turns a Join form entry into a member account.', 'buddy-ol-pal' ),
		),
	);
}

/**
 * The version a plugin is running, or '' when it isn't active. Works on the front end, where WordPress doesn't load its
 * plugin list.
 *
 * @param string $slug Key in bopal_plugins().
 */
function bopal_running_version( $slug ) {
	switch ( $slug ) {
		case 'bbpress':
			return function_exists( 'bbp_get_version' ) ? (string) bbp_get_version() : '';
		case 'buddypress':
			return function_exists( 'bp_get_version' ) ? (string) bp_get_version() : '';
		case 'lifterlms':
			return class_exists( 'LifterLMS' ) ? (string) llms()->version : '';
		case 'gravityforms':
			return class_exists( 'GFForms' ) ? (string) GFForms::$version : '';
		case 'gravityformsuserregistration':
			return defined( 'GF_USER_REGISTRATION_VERSION' ) ? (string) GF_USER_REGISTRATION_VERSION : '';
	}
	return '';
}

/**
 * Whether bbPress and BuddyPress are both active and recent enough.
 */
function bopal_requirements_met() {
	foreach ( BOPAL_REQUIRED as $slug => $min ) {
		$version = bopal_running_version( $slug );
		if ( '' === $version || version_compare( $version, $min, '<' ) ) {
			return false;
		}
	}
	return true;
}

/**
 * The state of each plugin for the setup guide.
 *
 * @return array<string, array<string, mixed>> The catalog plus: state (active, outdated, inactive, missing), basename
 *                                             (folder/file.php) and version.
 */
function bopal_plugin_states() {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$installed = get_plugins();
	$states    = array();
	foreach ( bopal_plugins() as $slug => $plugin ) {
		$found = $slug . '/' . $plugin['file'];
		if ( ! isset( $installed[ $found ] ) ) {
			$other = array_filter( array_keys( $installed ), fn( $base ) => basename( $base ) === $plugin['file'] && $installed[ $base ]['Name'] === $plugin['name'] );
			$found = $other ? reset( $other ) : '';
		}
		$version = bopal_running_version( $slug );
		$state   = 'missing';
		if ( '' !== $version ) {
			$state = version_compare( $version, $plugin['min'], '<' ) ? 'outdated' : 'active';
		} elseif ( $found ) {
			$state = 'inactive';
		}
		$states[ $slug ] = $plugin + array(
			'state'    => $state,
			'basename' => $found,
			'version'  => '' !== $version ? $version : ( $found ? $installed[ $found ]['Version'] : '' ),
		);
	}
	return $states;
}
