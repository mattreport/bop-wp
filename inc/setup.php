<?php
/**
 * The setup guide (Community in wp-admin, until it's finished): the plugins, the look, the spaces, joining. Nothing on the
 * site changes before the last step, except that plugins get installed and activated.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/**
 * The steps: key => title.
 *
 * @return array<string, string>
 */
function bopal_setup_steps() {
	return array(
		'plugins' => __( 'Plugins', 'buddy-ol-pal' ),
		'look'    => __( 'Name and look', 'buddy-ol-pal' ),
		'spaces'  => __( 'Spaces', 'buddy-ol-pal' ),
		'join'    => __( 'Joining', 'buddy-ol-pal' ),
	);
}

/* ---------- Installing plugins ---------- */

/**
 * Installs, updates and activates one plugin from the catalog, whatever it needs.
 *
 * @param string $slug Key in bopal_plugins().
 * @return true|WP_Error
 */
function bopal_ensure_plugin( $slug ) {
	$plugin = bopal_plugin_states()[ $slug ] ?? null;
	if ( ! $plugin ) {
		return new WP_Error( 'bopal_unknown', __( 'Unknown plugin.', 'buddy-ol-pal' ) );
	}
	if ( 'active' === $plugin['state'] ) {
		return true;
	}
	$file = $plugin['basename'];
	$old  = $file && version_compare( $plugin['version'], $plugin['min'], '<' );
	if ( ! $file || $old ) {
		if ( ! empty( $plugin['url'] ) ) {
			/* translators: 1: plugin name, 2: version number */
			return new WP_Error( 'bopal_commercial', sprintf( $old ? __( 'Update %1$s to version %2$s or newer first.', 'buddy-ol-pal' ) : __( 'Upload %1$s first.', 'buddy-ol-pal' ), $plugin['name'], $plugin['min'] ) );
		}
		if ( ! bopal_can_install() ) {
			/* translators: %s: plugin name */
			return new WP_Error( 'bopal_manual', sprintf( __( 'WordPress can’t install %s by itself here. Install it under Plugins → Add Plugin, then come back.', 'buddy-ol-pal' ), $plugin['name'] ) );
		}
		$file = bopal_download_plugin( $slug, $old ? $file : '' );
		if ( is_wp_error( $file ) ) {
			return $file;
		}
	}
	if ( ! current_user_can( 'activate_plugin', $file ) ) {
		return new WP_Error( 'bopal_cap', __( 'You aren’t allowed to activate plugins on this site.', 'buddy-ol-pal' ) );
	}
	$result = is_plugin_active( $file ) ? null : activate_plugin( $file );
	bopal_skip_welcome_screens();
	return is_wp_error( $result ) ? $result : true;
}

/**
 * Whether WordPress can download plugins without asking for FTP details.
 */
function bopal_can_install() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	return current_user_can( 'install_plugins' ) && wp_is_file_mod_allowed( 'bopal_setup' ) && 'direct' === get_filesystem_method();
}

/**
 * Downloads a plugin from WordPress.org with WordPress's own installer.
 *
 * @param string $slug WordPress.org slug.
 * @param string $file The installed plugin's folder/file.php to update; empty for a new install.
 * @return string|WP_Error The plugin's folder/file.php.
 */
function bopal_download_plugin( $slug, $file = '' ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
	$skin     = new WP_Ajax_Upgrader_Skin();
	$upgrader = new Plugin_Upgrader( $skin );
	if ( $file ) {
		wp_update_plugins();
		$result = $upgrader->upgrade( $file );
	} else {
		$api = plugins_api( 'plugin_information', array( 'slug' => $slug, 'fields' => array( 'sections' => false ) ) );
		if ( is_wp_error( $api ) ) {
			return $api;
		}
		$result = $upgrader->install( $api->download_link );
	}
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	if ( $skin->get_errors()->has_errors() ) {
		return new WP_Error( 'bopal_install', $skin->get_error_messages() );
	}
	$file = $file ? $file : $upgrader->plugin_info();
	return $result && $file ? $file : new WP_Error( 'bopal_install', __( 'WordPress couldn’t write the plugin’s files.', 'buddy-ol-pal' ) );
}

/**
 * Each of these plugins opens its own welcome screen after activation, which would pull the owner out of this guide.
 */
function bopal_skip_welcome_screens() {
	delete_user_option( get_current_user_id(), '_bbp_activation_redirect' );
	delete_transient( '_bp_activation_redirect' );
}
add_filter( 'llms_prevent_automatic_wizard_redirect', fn( $prevent ) => $prevent || ! get_option( 'bopal_ready' ) || bopal_is_admin_page() );

// One plugin at a time, from assets/admin.js.
add_action(
	'wp_ajax_bopal_install',
	function () {
		check_ajax_referer( 'bopal_install' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You aren’t allowed to do that.', 'buddy-ol-pal' ) ), 403 );
		}
		$result = bopal_ensure_plugin( sanitize_key( $_POST['plugin'] ?? '' ) );
		is_wp_error( $result ) ? wp_send_json_error( array( 'message' => wp_strip_all_tags( $result->get_error_message() ) ) ) : wp_send_json_success();
	}
);

/* ---------- Saving a step ---------- */

add_action(
	'admin_post_bopal_setup',
	function () {
		check_admin_referer( 'bopal_setup' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You aren’t allowed to do that.', 'buddy-ol-pal' ), 403 );
		}
		$post   = wp_unslash( $_POST );
		$step   = sanitize_key( $post['step'] ?? '' );
		$errors = array();
		$next   = array();

		if ( 'plugins' === $step ) { // Without JavaScript: all of them in one go.
			foreach ( array_map( 'sanitize_key', (array) ( $post['plugins'] ?? array() ) ) as $slug ) {
				$result = bopal_ensure_plugin( $slug );
				if ( is_wp_error( $result ) ) {
					$errors[] = $result->get_error_message();
				}
			}
			$next = array( 'step' => $errors ? 'plugins' : 'look' );
		} elseif ( ! bopal_requirements_met() ) {
			$next = array( 'step' => 'plugins' );
		} elseif ( 'look' === $step ) {
			list( $settings, $errors ) = bopal_clean_settings( $post['bopal_settings'] ?? array() );
			update_option( 'bopal_settings', $settings );
			$next = array( 'step' => $errors ? 'look' : 'spaces' );
		} elseif ( 'spaces' === $step ) {
			$own = array_filter( array_map( 'sanitize_text_field', explode( "\n", (string) ( $post['own'] ?? '' ) ) ) );
			update_option( 'bopal_setup_spaces', array( 'slugs' => array_map( 'sanitize_key', (array) ( $post['spaces'] ?? array() ) ), 'own' => array_values( $own ) ), false );
			$next = array( 'step' => 'join' );
		} elseif ( 'join' === $step ) {
			$errors = bopal_finish_setup( (array) ( $post['bopal_settings'] ?? array() ) );
			$next   = $errors ? array( 'step' => 'join' ) : array( 'done' => 1 );
		}
		if ( $errors ) {
			set_transient( 'bopal_setup_errors_' . get_current_user_id(), $errors, MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( bopal_admin_url( $next ) );
		exit;
	}
);

/**
 * The last step: configures bbPress and BuddyPress, makes the spaces and the Join form, and turns the community on.
 *
 * @param array $input Joining settings.
 * @return string[] What went wrong; empty when the community is on.
 */
function bopal_finish_setup( $input ) {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	list( $settings, $errors ) = bopal_clean_settings( $input );
	if ( 'form' === $settings['join'] && ! $settings['form_id'] ) {
		if ( ! class_exists( 'GF_User_Registration' ) ) {
			return array( __( 'The Join form needs Gravity Forms and its User Registration add-on, both active.', 'buddy-ol-pal' ) );
		}
		update_option( 'bopal_settings', $settings ); // The form uses the community's name.
		require_once BOPAL_DIR . '/inc/gravityforms.php';
		$form = bopal_join_create_form();
		if ( is_wp_error( $form ) ) {
			return array( $form->get_error_message() );
		}
		$settings['form_id'] = $form;
	}
	bopal_save_settings( $settings );
	wp_install_maybe_enable_pretty_permalinks(); // Only when the site still has ?p=123 addresses, and only if readable ones work here.
	bopal_configure();
	$spaces = (array) get_option( 'bopal_setup_spaces', array() );
	bopal_create_spaces( (array) ( $spaces['slugs'] ?? array() ), (array) ( $spaces['own'] ?? array() ) );
	delete_option( 'bopal_setup_spaces' );
	return $errors;
}

/* ---------- The screen ---------- */

// The guide is one task on one screen; other plugins' notices wait until it's done.
add_action(
	'in_admin_header',
	function () {
		if ( bopal_is_admin_page() && ! get_option( 'bopal_ready' ) ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	},
	PHP_INT_MAX
);

/**
 * Prints the guide.
 */
function bopal_setup_page() {
	$steps = bopal_setup_steps();
	$ready = bopal_requirements_met();
	$step  = sanitize_key( wp_unslash( $_GET['step'] ?? 'plugins' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which step to show.
	$step  = isset( $steps[ $step ] ) && $ready ? $step : 'plugins';
	$keys  = array_keys( $steps );
	$at    = (int) array_search( $step, $keys, true );
	$key   = 'bopal_setup_errors_' . get_current_user_id();
	$error = (array) get_transient( $key );
	delete_transient( $key );
	?>
	<div class="wrap bopal-admin bopal-setup">
		<h1><?php esc_html_e( 'Set up your community', 'buddy-ol-pal' ); ?></h1>
		<ol class="bopal-setup__steps">
			<?php foreach ( $keys as $i => $name ) : ?>
				<li class="<?php echo $i < $at ? 'is-done' : ''; ?>"<?php echo $i === $at ? ' aria-current="step"' : ''; ?>>
					<?php if ( $i < $at ) : ?>
						<a href="<?php echo esc_url( bopal_admin_url( array( 'step' => $name ) ) ); ?>"><?php echo esc_html( $steps[ $name ] ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $steps[ $name ] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php foreach ( array_filter( $error ) as $message ) : ?>
			<div class="notice notice-error inline"><p><?php echo esc_html( wp_strip_all_tags( $message ) ); ?></p></div>
		<?php endforeach; ?>
		<form class="bopal-setup__card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"<?php echo 'plugins' === $step ? ' data-bopal-install' : ''; ?>>
			<input type="hidden" name="action" value="bopal_setup">
			<input type="hidden" name="step" value="<?php echo esc_attr( $step ); ?>">
			<?php wp_nonce_field( 'bopal_setup' ); ?>
			<?php call_user_func( 'bopal_setup_' . $step ); ?>
		</form>
	</div>
	<?php
}

/**
 * The buttons under a step.
 *
 * @param string $label The main button.
 * @param string $back  Step to go back to.
 */
function bopal_setup_buttons( $label, $back = '' ) {
	echo '<p class="bopal-setup__buttons">';
	printf( '<button type="submit" class="button button-primary button-hero">%s</button>', esc_html( $label ) );
	if ( $back ) {
		printf( ' <a class="button button-link" href="%1$s">%2$s</a>', esc_url( bopal_admin_url( array( 'step' => $back ) ) ), esc_html__( 'Back', 'buddy-ol-pal' ) );
	}
	echo '</p>';
}

/**
 * The rows of plugins, with a checkbox for the ones WordPress can install or activate now.
 *
 * @param bool $optional_only Leave out the two the community can't run without.
 * @return int How many can be ticked.
 */
function bopal_plugin_rows( $optional_only = false ) {
	$states = bopal_plugin_states();
	$badges = array(
		'active'   => __( 'Active', 'buddy-ol-pal' ),
		'inactive' => __( 'Installed, not active', 'buddy-ol-pal' ),
		'missing'  => __( 'Not installed', 'buddy-ol-pal' ),
		'outdated' => __( 'Needs an update', 'buddy-ol-pal' ),
	);
	$count  = 0;
	echo '<ul class="bopal-plugins">';
	foreach ( $states as $slug => $plugin ) {
		if ( $optional_only && $plugin['required'] && 'active' === $plugin['state'] ) {
			continue;
		}
		$upload = ! empty( $plugin['url'] ) && 'missing' === $plugin['state'];
		$old    = ! empty( $plugin['url'] ) && $plugin['version'] && version_compare( $plugin['version'], $plugin['min'], '<' );
		$can    = 'active' !== $plugin['state'] && ! $upload && ! $old;
		$count += $can ? 1 : 0;
		?>
		<li class="bopal-plugin is-<?php echo esc_attr( $plugin['state'] ); ?>" data-plugin="<?php echo esc_attr( $slug ); ?>">
			<span class="bopal-plugin__check">
				<?php if ( $can && ! $plugin['required'] ) : ?>
					<input type="checkbox" id="bopal-plugin-<?php echo esc_attr( $slug ); ?>" name="plugins[]" value="<?php echo esc_attr( $slug ); ?>">
				<?php elseif ( $can ) : ?>
					<input type="checkbox" id="bopal-plugin-<?php echo esc_attr( $slug ); ?>" checked disabled><input type="hidden" name="plugins[]" value="<?php echo esc_attr( $slug ); ?>">
				<?php elseif ( 'active' === $plugin['state'] ) : ?>
					<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<?php else : ?>
					<span class="dashicons dashicons-upload" aria-hidden="true"></span>
				<?php endif; ?>
			</span>
			<span class="bopal-plugin__text">
				<label for="bopal-plugin-<?php echo esc_attr( $slug ); ?>"><strong><?php echo esc_html( $plugin['name'] ); ?></strong>
				<em><?php echo esc_html( $plugin['required'] ? __( 'Required', 'buddy-ol-pal' ) : __( 'Optional', 'buddy-ol-pal' ) ); ?></em></label>
				<span><?php echo esc_html( $plugin['about'] ); ?></span>
				<?php if ( $upload || $old ) : ?>
					<span class="bopal-plugin__links">
						<?php if ( $upload ) : ?>
							<a href="<?php echo esc_url( $plugin['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get it', 'buddy-ol-pal' ); ?></a>
						<?php endif; ?>
						<?php if ( current_user_can( 'upload_plugins' ) ) : ?>
							<a href="<?php echo esc_url( self_admin_url( 'plugin-install.php?tab=upload' ) ); ?>" target="_blank"><?php esc_html_e( 'Upload its zip file', 'buddy-ol-pal' ); ?></a>
						<?php endif; ?>
					</span>
				<?php endif; ?>
			</span>
			<span class="bopal-plugin__state" role="status"><?php echo esc_html( $badges[ $plugin['state'] ] . ( 'active' === $plugin['state'] ? ' · ' . $plugin['version'] : '' ) ); ?></span>
		</li>
		<?php
	}
	echo '</ul>';
	return $count;
}

/**
 * Step 1: the plugins.
 */
function bopal_setup_plugins() {
	?>
	<h2><?php esc_html_e( 'First, the plugins your community runs on', 'buddy-ol-pal' ); ?></h2>
	<p><?php esc_html_e( 'Buddy Ol’ Pal joins two free plugins, bbPress and BuddyPress, into one community. Anything that’s missing is installed from WordPress.org for you.', 'buddy-ol-pal' ); ?></p>
	<?php
	bopal_plugin_rows();
	$states = bopal_plugin_states();
	$work   = array_filter( $states, fn( $p ) => $p['required'] && 'active' !== $p['state'] );
	$fetch  = array_filter( $work, fn( $p ) => 'inactive' !== $p['state'] || version_compare( $p['version'], $p['min'], '<' ) );
	if ( $fetch && ! bopal_can_install() ) :
		?>
		<div class="notice notice-warning inline"><p>
			<?php esc_html_e( 'WordPress can’t install plugins by itself on this site. Install these under Plugins → Add Plugin, or ask whoever runs your hosting, then reload this page:', 'buddy-ol-pal' ); ?>
			<?php foreach ( $fetch as $slug => $plugin ) : ?>
				<a href="<?php echo esc_url( self_admin_url( 'plugin-install.php?s=' . rawurlencode( $plugin['name'] ) . '&tab=search&type=term' ) ); ?>"><?php echo esc_html( $plugin['name'] ); ?></a>
			<?php endforeach; ?>
		</p></div>
		<?php
		return;
	endif;
	bopal_setup_buttons( $work ? __( 'Install and continue', 'buddy-ol-pal' ) : __( 'Continue', 'buddy-ol-pal' ) );
}

/**
 * Step 2: the name and look.
 */
function bopal_setup_look() {
	?>
	<h2><?php esc_html_e( 'What is it called, and how should it look?', 'buddy-ol-pal' ); ?></h2>
	<p><?php esc_html_e( 'You can change all of this later.', 'buddy-ol-pal' ); ?></p>
	<?php
	bopal_look_fields();
	bopal_setup_buttons( __( 'Continue', 'buddy-ol-pal' ), 'plugins' );
}

/**
 * Step 3: the spaces.
 */
function bopal_setup_spaces() {
	$saved = get_option( 'bopal_setup_spaces' );
	$have  = bopal_forum_count();
	?>
	<h2><?php esc_html_e( 'Which spaces do you want to start with?', 'buddy-ol-pal' ); ?></h2>
	<p><?php esc_html_e( 'A space is a place for one kind of conversation. Three or four are plenty at first: a quiet space looks empty. Only members see them.', 'buddy-ol-pal' ); ?></p>
	<?php if ( $have ) : ?>
		<?php /* translators: %d: number of forums */ ?>
		<div class="notice notice-info inline"><p><?php echo esc_html( sprintf( _n( 'You already have %d forum. It becomes a space and keeps its posts, address and visibility settings. Everyone has to log in to read it.', 'You already have %d forums. They become spaces and keep their posts, addresses and visibility settings. Everyone has to log in to read them.', $have, 'buddy-ol-pal' ), $have ) ); ?></p></div>
	<?php endif; ?>
	<ul class="bopal-choices">
		<?php foreach ( bopal_starter_spaces() as $slug => list( $title, $about, $on ) ) : ?>
			<li><label><input type="checkbox" name="spaces[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( is_array( $saved ) ? in_array( $slug, $saved['slugs'], true ) : ( $on && ! $have ) ); ?>>
				<span><strong><?php echo esc_html( $title ); ?></strong><span><?php echo esc_html( $about ); ?></span></span></label></li>
		<?php endforeach; ?>
	</ul>
	<p><label for="bopal-own"><strong><?php esc_html_e( 'Your own, one per line', 'buddy-ol-pal' ); ?></strong></label><br>
		<textarea id="bopal-own" name="own" rows="3" class="large-text"><?php echo esc_textarea( implode( "\n", $saved['own'] ?? array() ) ); ?></textarea></p>
	<?php
	bopal_setup_buttons( __( 'Continue', 'buddy-ol-pal' ), 'look' );
}

/**
 * Step 4: joining.
 */
function bopal_setup_join() {
	?>
	<h2><?php esc_html_e( 'Who can join?', 'buddy-ol-pal' ); ?></h2>
	<p><?php esc_html_e( 'Everyone who joins confirms their email first, which keeps most spam accounts out.', 'buddy-ol-pal' ); ?></p>
	<?php
	bopal_join_fields( true );
	bopal_setup_buttons( __( 'Open the community', 'buddy-ol-pal' ), 'spaces' );
}
