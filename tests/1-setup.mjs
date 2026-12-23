// Stage 1: install from zip on a fresh WordPress, then the whole setup guide in a browser.
// node 1-setup.mjs SITE PORT
import { launch, check, section, finish, site, open, login } from './lib.mjs';
const [ name, port ] = process.argv.slice( 2 );
const s = site( name, port );
const browser = await launch();
const page = await open( browser );

section( 'Activation with nothing else installed' );
await login( page, s, 'admin', 'admin-pass-local' );
await page.goto( s.url + '/wp-admin/plugins.php' );
await Promise.all( [ page.waitForNavigation(), page.click( '#activate-buddy-ol-pal' ) ] );
check( 'activation opens the setup guide', page.url().includes( 'page=buddy-ol-pal' ), page.url() );
check( 'it is on the Plugins step', await page.locator( '[aria-current="step"]' ).innerText() === 'Plugins' );
check( 'bbPress and BuddyPress show as not installed', await page.locator( '.bopal-plugin.is-missing' ).count() === 5 );
check( 'home page still works, unchanged', ( await ( await page.request.get( s.url + '/' ) ).text() ).includes( 'wp-block' ) );
await page.shot( 'setup-1-plugins', true );
await page.goto( s.url + '/wp-admin/admin.php?page=buddy-ol-pal&step=join' );
check( 'later steps can’t be skipped to', await page.locator( '[aria-current="step"]' ).innerText() === 'Plugins' );

section( 'Installing what is missing' );
await page.click( '.bopal-setup__buttons button' );
await page.waitForTimeout( 1500 );
await page.shot( 'setup-1-installing', true );
await page.waitForURL( /step=look/, { timeout: 180000 } ).catch( () => {} );
check( 'the guide moves on by itself', page.url().includes( 'step=look' ), page.url() + ' ' + await page.locator( '.bopal-plugins' ).innerText().catch( () => '' ) );
const plugins = JSON.parse( s.wp( 'plugin', 'list', '--format=json', '--fields=name,status' ) );
check( 'bbPress is active', plugins.some( ( p ) => p.name === 'bbpress' && p.status === 'active' ) );
check( 'BuddyPress is active', plugins.some( ( p ) => p.name === 'buddypress' && p.status === 'active' ) );
check( 'LifterLMS was not ticked, so not installed', ! plugins.some( ( p ) => p.name === 'lifterlms' ) );

section( 'Name and look' );
await page.fill( '#bopal-name', 'The Kiln' );
await page.fill( '#bopal-tagline', 'A place for potters to share work and get unstuck.' );
check( 'the preview follows the name', await page.locator( '[data-bopal-preview-name]' ).innerText() === 'The Kiln' );
await page.shot( 'setup-2-look', true );
await Promise.all( [ page.waitForNavigation(), page.click( '.bopal-setup__buttons button' ) ] );
check( 'on to Spaces', page.url().includes( 'step=spaces' ), page.url() );

section( 'Spaces' );
await page.fill( '#bopal-own', 'Glazes & firing\nStudio tours' );
await page.shot( 'setup-3-spaces', true );
await Promise.all( [ page.waitForNavigation(), page.click( '.bopal-setup__buttons button' ) ] );
check( 'on to Joining', page.url().includes( 'step=join' ), page.url() );
check( 'nothing has changed on the site yet', s.eval( 'echo get_option("bopal_ready") ? "on" : "off", get_option("users_can_register");' ) === 'off0' );

section( 'Joining' );
check( 'the Gravity Forms choice is off without it', await page.locator( 'input[value="form"]' ).isDisabled() );
await page.check( 'input[type="checkbox"][name="bopal_settings[home]"]' );
await page.shot( 'setup-4-join', true );
await Promise.all( [ page.waitForNavigation(), page.click( '.bopal-setup__buttons button' ) ] );
check( 'finishes', page.url().includes( 'done=1' ), page.url() );
await page.shot( 'setup-5-done', true );

section( 'What it set up' );
check( 'community address', s.eval( 'echo bbp_get_forums_url();' ).endsWith( '/community/' ), s.eval( 'echo bbp_get_forums_url();' ) );
const forums = s.eval( 'foreach ( get_posts( array( "post_type" => "forum", "post_status" => "any", "numberposts" => -1, "orderby" => "menu_order", "order" => "ASC" ) ) as $f ) { echo $f->post_title, ":", $f->post_status, "|"; }' );
check( 'spaces exist and are private', forums === 'Introductions:private|General:private|Ask the community:private|Wins:private|Glazes &amp; firing:private|Studio tours:private|' || forums === 'Introductions:private|General:private|Ask the community:private|Wins:private|Glazes & firing:private|Studio tours:private|', forums );
check( 'BuddyPress components', s.eval( 'echo implode( ",", array_keys( array_filter( bp_get_option( "bp-active-components" ) ) ) );' ).includes( 'messages' ) );
check( 'Register and Activate pages', s.eval( 'echo bp_get_signup_page(), " ", bp_get_activation_page();' ).split( ' ' ).length === 2 );
check( 'registration is open', s.wp( 'option', 'get', 'users_can_register' ) === '1' );
const home = await page.goto( s.url + '/community/' );
check( 'the community opens for the owner', home.status() === 200 && await page.locator( '.bopal-board--home' ).count() === 1, home.status() );
await page.shot( 'community-empty', true );
check( 'profile fields', s.eval( 'echo implode( ",", $GLOBALS["wpdb"]->get_col( "SELECT name FROM {$GLOBALS["wpdb"]->prefix}bp_xprofile_fields WHERE parent_id = 0" ) );' ).includes( 'Headline' ) );
check( 'no JavaScript or server errors', page.errors.length === 0, page.errors.join( '\n' ) );
check( 'debug.log is empty', s.log() === '', s.log() );
await browser.close();
finish();
