// Stage 6: a site that already has forums, members, plain addresses and a "community" page; every theme and both
// frames; switching plugins off and on; deleting and reinstalling. Needs an untouched site made with "none".
// node 6-sites.mjs SITE PORT ZIP
import fs from 'node:fs';
import { launch, check, section, finish, site, open, login } from './lib.mjs';
const [ name, port, zip ] = process.argv.slice( 2 );
const s = site( name, port );
const browser = await launch();
const screen = s.url + '/wp-admin/admin.php?page=buddy-ol-pal';
const status = ( p ) => s.wp( 'plugin', 'list', '--name=' + p, '--field=status' );

const ownTheme = s.wp( 'option', 'get', 'stylesheet' ); // The theme this WordPress comes with.

section( 'A site with a history' );
s.wp( 'plugin', 'install', 'bbpress', 'buddypress' ); s.wp( 'plugin', 'install', zip ); s.wp( 'plugin', 'activate', 'bbpress' ); s.wp( 'plugin', 'list' ); /* bbPress sends the first admin request after activation to its welcome page; this one takes it */
s.wp( 'theme', 'install', 'twentytwentyone', 'astra', 'kadence' );
s.wp( 'rewrite', 'structure', '' );
s.wp( 'user', 'create', 'oldtimer', 'oldtimer@kilnmail.test', '--role=subscriber', '--user_pass=wheel-thrown-7', '--display_name=Ola Timer' );
s.wp( 'post', 'create', '--post_type=page', '--post_status=publish', '--post_title=Community', '--post_name=community', '--post_content=Our old community page' );
s.wp( 'post', 'create', '--post_type=page', '--post_status=publish', '--post_title=Studio', '--post_content=Studio hours' );
const old = JSON.parse( s.eval( `$f = bbp_insert_forum( array( "post_title" => "Kiln talk", "post_content" => "Old forum", "post_status" => "publish" ) );
$h = bbp_insert_forum( array( "post_title" => "Mods only", "post_status" => "hidden" ) );
$t = bbp_insert_topic( array( "post_parent" => $f, "post_title" => "Cone six secrets", "post_content" => "Soak for ten minutes." ), array( "forum_id" => $f ) );
$r = bbp_insert_reply( array( "post_parent" => $t, "post_content" => "Old wisdom here." ), array( "forum_id" => $f, "topic_id" => $t ) );
$m = bbp_insert_topic( array( "post_parent" => $h, "post_title" => "Secret plan", "post_content" => "Shh." ), array( "forum_id" => $h ) );
bbp_repair_forum_visibility(); echo wp_json_encode( compact( "f", "h", "t", "r", "m" ) );` ) );
const admin = await open( browser ), guest = await open( browser );
await login( admin, s, 'admin', 'admin-pass-local' );
await admin.goto( s.url + '/wp-admin/plugins.php' );
await Promise.all( [ admin.waitForNavigation(), admin.click( '#activate-buddy-ol-pal' ) ] );
check( 'bbPress shows as active, BuddyPress as installed', await admin.locator( '[data-plugin="bbpress"].is-active' ).count() === 1 && await admin.locator( '[data-plugin="buddypress"].is-inactive' ).count() === 1 );
check( 'the old forum still works before setup', ( await ( await guest.request.get( s.url + '/?topic=cone-six-secrets' ) ).text() ).includes( 'Soak for ten' ) );
await admin.click( '.bopal-setup__buttons button' );
await admin.waitForURL( /step=look/, { timeout: 120000 } );
await admin.fill( '#bopal-name', 'Kiln & Co' );
await admin.check( 'input[value="theme"]' );
await Promise.all( [ admin.waitForNavigation(), admin.click( '.bopal-setup__buttons button' ) ] );
check( 'it says the forums stay', ( await admin.locator( '.bopal-setup' ).innerText() ).includes( 'You already have 2 forums' ), await admin.locator( '.bopal-setup' ).innerText() );
check( 'and ticks no starter spaces', await admin.locator( '.bopal-choices input:checked' ).count() === 0 );
await Promise.all( [ admin.waitForNavigation(), admin.click( '.bopal-setup__buttons button' ) ] );
await admin.check( 'input[value="closed"]' );
await Promise.all( [ admin.waitForNavigation(), admin.click( '.bopal-setup__buttons button' ) ] );
check( 'finishes', admin.url().includes( 'done=1' ), admin.url() );
await admin.shot( 'old-done', true );

section( 'What happened to it' );
check( 'readable addresses are on', s.wp( 'option', 'get', 'permalink_structure' ) !== '' );
check( 'no spaces were added', s.eval( 'echo bopal_forum_count();' ) === '2' );
const root = s.eval( 'echo bbp_get_forums_url();' ), topic = s.eval( `echo get_permalink( ${ old.t } );` ), forum = s.eval( `echo get_permalink( ${ old.f } );` );
check( 'the forums keep their address', root === s.url + '/forums/', root );
check( 'the owner’s Community page is untouched', ( await ( await guest.request.get( s.url + '/community/' ) ).text() ).includes( 'Our old community page' ) );
for ( const u of [ root, forum, topic, s.url + '/?topic=cone-six-secrets', s.url + `/?p=${ old.t }` ] ) {
	await guest.goto( u ); check( 'visitors log in first: ' + u.replace( s.url, '' ), guest.url().includes( 'wp-login.php' ), guest.url() );
}
for ( const u of [ '/feed/', '/forums/feed/', '/?post_type=topic&feed=rss2', '/?s=soak', '/?s=wisdom', '/wp-json/wp/v2/search?search=cone', '/wp-json/wp/v2/topic', '/wp-json/buddypress/v1/members', '/wp-sitemap.xml', '/wp-sitemap-posts-topic-1.xml', '/wp-json/oembed/1.0/embed?url=' + encodeURIComponent( topic ), topic.replace( s.url, '' ) + 'embed/' ] ) {
	const r = await guest.request.get( s.url + u ), t = await r.text(); check( 'nothing leaks: ' + u.slice( 0, 60 ), ! /Cone six|Soak for ten|Old wisdom|Ola Timer|sitemap-posts-topic/.test( t ), ( t.match( /.{60}(Cone six|Soak for ten|Old wisdom|Ola Timer|sitemap-posts-topic).{40}/s ) || [] )[ 0 ] );
}
await guest.goto( s.eval( 'echo bp_get_signup_page();' ) );
check( 'joining is by invitation', ( await guest.locator( '.bopal-join' ).innerText().catch( () => '' ) ).includes( 'By invitation' ), guest.url() + await guest.locator( 'body' ).innerText() );
await guest.shot( 'old-closed' );
const post = await guest.request.post( s.eval( 'echo bp_get_signup_page();' ), { form: { signup_submit: 1, signup_email: 'x@kilnmail.test', signup_password: 'aaaaaaaaa1', field_1: 'Sneak', bopal_signup: 1 } } );
check( 'and can’t be forced', s.wp( 'user', 'list', '--format=count' ) === '2' && s.eval( 'echo count( BP_Signup::get()["signups"] );' ) === '0', post.status() );
const m = await open( browser );
await login( m, s, 'oldtimer', 'wheel-thrown-7', root );
await m.goto( root );
check( 'an old member finds the old posts', await m.locator( '.bopal-post__title', { hasText: 'Cone six secrets' } ).count() === 1, await m.locator( 'body' ).innerText() );
check( 'but not the hidden forum', ! ( await m.content() ).match( /Mods only|Secret plan/ ) );
await m.goto( topic ); check( 'and the replies', ( await m.locator( '.bopal-replies' ).innerText() ).includes( 'Old wisdom' ) );
await m.click( '.bopal-composer--reply summary' ); await m.fill( '#bbp_reply_content', 'Still true today.' );
await Promise.all( [ m.waitForNavigation(), m.click( '#bbp_reply_submit' ) ] );
check( 'and can reply', ( await m.locator( '.bopal-replies' ).innerText() ).includes( 'Still true today' ), await m.locator( 'body' ).innerText() );
const profile = s.url + s.eval( `echo wp_parse_url( bp_members_get_user_url( get_user_by( "login", "oldtimer" )->ID ), PHP_URL_PATH );` );

section( 'Themes and frames' );
// A theme with BuddyPress and bbPress pages of its own, and one override of ours.
const hostile = s.dir + '/wp-content/themes/hostile/';
for ( const [ f, c ] of Object.entries( {
	'style.css': '/*\nTheme Name: Hostile\nTemplate: twentytwentyone\n*/', 'functions.php': '<?php add_action( "after_setup_theme", function () { add_theme_support( "buddypress" ); add_theme_support( "bbpress" ); } );',
	'bbpress.php': 'HOSTILE', 'archive-forum.php': 'HOSTILE', 'single-topic.php': 'HOSTILE', 'bbpress/content-archive-forum.php': 'HOSTILE', 'bbpress/content-single-topic.php': 'HOSTILE', 'bbpress/loop-topics.php': 'HOSTILE', 'bbpress/form-topic.php': 'HOSTILE',
	'members/index.php': 'HOSTILE', 'members/members-loop.php': 'HOSTILE', 'members/single/home.php': 'HOSTILE', 'buddypress/members/index.php': 'HOSTILE', 'buddypress/members/single/home.php': 'HOSTILE', 'buddypress.php': 'HOSTILE',
	'buddy-ol-pal/bbpress/bopal-feed-tabs.php': '<p id="mine">My own tabs</p>',
} ) ) { fs.mkdirSync( ( hostile + f ).replace( /[^/]+$/, '' ), { recursive: true } ); fs.writeFileSync( hostile + f, c ); }
const phone = await open( browser, { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true } );
await login( phone, s, 'oldtimer', 'wheel-thrown-7' );
const pages = { feed: root, space: forum, post: topic, members: s.url + '/members/', profile, notices: profile + 'notifications/', edit: profile + 'profile/edit/group/1/', messages: profile + 'messages/' };
for ( const theme of [ ...new Set( [ 'twentytwentyone', 'astra', 'kadence', 'twentytwentyfive', 'hostile', ownTheme ] ) ] ) {
	s.wp( 'theme', 'activate', theme );
	for ( const frame of [ 'theme', 'app' ] ) {
		s.eval( `bopal_save_settings( array( "frame" => "${ frame }" ) + bopal_setting() );` );
		const bad = [];
		for ( const [ device, page ] of [ [ 'desktop', m ], [ 'phone', phone ] ] ) {
			for ( const [ key, u ] of Object.entries( pages ) ) {
				const r = await page.goto( u ); await page.waitForTimeout( 250 );
				const o = await page.evaluate( () => {
					const visible = ( e ) => !! e && e.getBoundingClientRect().height > 0;
					const main = document.querySelector( '.bopal-board-main' ), cs = getComputedStyle( document.querySelector( '.bopal-board' ) || document.body );
					return { over: document.documentElement.scrollWidth - innerWidth, bar: visible( document.querySelector( '.bopal-appbar' ) ), bars: document.querySelectorAll( '.bopal-appbar' ).length, main: visible( main ), stacked: document.querySelector( '.bopal-appbar' )?.getBoundingClientRect().bottom <= main?.getBoundingClientRect().top + 2 && Math.abs( document.querySelector( '.bopal-appbar' )?.getBoundingClientRect().width - main?.getBoundingClientRect().width ) < 2, font: cs.fontFamily.slice( 0, 9 ), width: document.querySelector( '.bopal-board__main' )?.getBoundingClientRect().width };
				} );
				if ( r.status() !== 200 || o.over > 0 || ! o.bar || o.bars !== 1 || ! o.main || ! o.font.includes( 'DM Sans' ) || ! ( o.width >= ( device === 'phone' ? 330 : key === 'feed' ? 440 : 560 ) ) || ! o.stacked ) { bad.push( `${ device } ${ key } ${ r.status() } ${ JSON.stringify( o ) }` ); }
				if ( [ 'feed', 'post', 'profile' ].includes( key ) ) { await page.shot( `t-${ theme }-${ frame }-${ device }-${ key }` ); }
			}
		}
		check( `${ theme }, ${ frame === 'app' ? 'own bar' : 'theme’s header' }: 16 pages`, bad.length === 0, bad.join( '\n' ) );
	}
	if ( theme === 'hostile' ) { await m.goto( root ); check( 'a theme can override our templates, not the other way round', await m.locator( '#mine' ).count() === 1 && ! ( await m.content() ).includes( 'HOSTILE' ) ); }
	const plain = await guest.goto( s.url + '/studio/' );
	check( `${ theme }: the rest of the site is untouched`, plain.status() === 200 && await guest.locator( '.bopal-appbar, link[href*="community.css"]' ).count() === 0 );
}

section( 'Plain addresses (?p=123)' );
const structure = s.wp( 'option', 'get', 'permalink_structure' );
s.wp( 'rewrite', 'structure', '' );
await m.goto( s.url + '/?post_type=forum' );
check( 'the feed', await m.locator( '.bopal-post__title', { hasText: 'Cone six' } ).count() === 1, m.url() + ( await m.locator( 'body' ).innerText() ).slice( 0, 300 ) );
check( 'Home leads back to it', await m.locator( '.bopal-appbar__home' ).getAttribute( 'href' ) === s.url + '/?post_type=forum' );
await m.fill( '#bopal-search', 'wisdom' ); await Promise.all( [ m.waitForNavigation(), m.press( '#bopal-search', 'Enter' ) ] ); check( 'search', ( await m.locator( '.bopal-board__main' ).innerText().catch( () => '' ) ).toLowerCase().includes( '1 result' ), m.url() + ( await m.locator( 'body' ).innerText() ).slice( 0, 300 ) );
await m.goto( s.url + '/?post_type=forum' ); await m.locator( '.bopal-post__title' ).first().click(); await m.waitForLoadState(); check( 'a post', await m.locator( '.bopal-thread__title' ).count() === 1, m.url() );
for ( const [ k, code ] of Object.entries( { members: 'bp_get_members_directory_permalink()', spaces: 'bopal_board_spaces_url()', library: 'bopal_library_url()', profile: 'bp_members_get_user_url( get_user_by( "login", "oldtimer" )->ID )' } ) ) {
	const u = s.eval( `echo ${ code };` ); const r = await m.goto( u ); check( k, r.status() === 200 && await m.locator( '.bopal-appbar' ).count() === 1, r.status() + ' ' + u );
}
await guest.goto( s.eval( `echo get_permalink( ${ old.t } );` ) ); check( 'visitors log in first and come back to it', guest.url().includes( 'wp-login' ) && /topic%3D|p%3D/.test( guest.url() ), guest.url() );
s.wp( 'rewrite', 'structure', structure );
await m.goto( root ); check( 'and back', await m.locator( '.bopal-post__title' ).count() >= 1, m.url() );

section( 'A required plugin switched off' );
s.wp( 'plugin', 'deactivate', 'buddypress' );
for ( const [ who, page ] of [ [ 'visitor', guest ], [ 'member', m ] ] ) { const r = await page.goto( s.url + '/studio/' ); check( `the site keeps working for a ${ who }`, r.status() === 200 ); }
await admin.goto( s.url + '/wp-admin/' );
check( 'the owner is told', ( await admin.locator( '.notice-error' ).allInnerTexts() ).join().includes( 'Your community is switched off' ) );
await Promise.all( [ admin.waitForNavigation(), admin.click( 'text=Turn it back on' ) ] );
await admin.shot( 'switched-off', true );
await admin.click( '.bopal-setup__buttons button' );
await admin.waitForSelector( '.nav-tab-wrapper', { timeout: 60000 } ).catch( () => {} );
check( 'one click turns it back on', status( 'buddypress' ) === 'active' && await admin.locator( '.nav-tab-wrapper' ).count() === 1, admin.url() );
await m.goto( root ); check( 'with everything in it', await m.locator( '.bopal-post__title', { hasText: 'Cone six' } ).count() === 1 );

section( 'Off, deleted, installed again' );
const lib = s.wp( 'post', 'create', '--post_status=publish', '--post_title=Glaze book', '--post_content=Secret recipe', '--porcelain' );
s.wp( 'post', 'meta', 'update', lib, '_bopal_access', 'free' );
check( 'a Library item is locked', ! ( await ( await guest.request.get( s.url + '/?p=' + lib ) ).text() ).includes( 'Secret recipe' ) );
await admin.goto( s.url + '/wp-admin/plugins.php' );
await Promise.all( [ admin.waitForNavigation(), admin.click( '#deactivate-buddy-ol-pal' ) ] );
let r = await m.goto( root ); check( 'switched off, bbPress shows the forums its own way', r.status() === 200 && await m.locator( '.bopal-appbar' ).count() === 0 && ( await m.content() ).includes( 'Kiln talk' ), r.status() );
r = await guest.goto( s.url + '/' ); check( 'the site works', r.status() === 200 );
s.wp( 'plugin', 'uninstall', 'buddy-ol-pal' );
const left = s.wp( 'db', 'query', "SELECT option_name FROM wp_options WHERE option_name LIKE 'bopal%'", '--skip-column-names' );
check( 'deleting it removes its settings', left === '', left );
check( 'and keeps posts and the lock', s.eval( `echo get_post_status( ${ old.t } ), get_post_meta( ${ lib }, "_bopal_access", true );` ) === 'publishfree' );
s.wp( 'plugin', 'install', zip );
await admin.goto( s.url + '/wp-admin/plugins.php' );
await Promise.all( [ admin.waitForNavigation(), admin.click( '#activate-buddy-ol-pal' ) ] );
check( 'installed again, the guide opens', admin.url().includes( 'page=buddy-ol-pal' ) );
await admin.click( '.bopal-setup__buttons button' ); await admin.waitForURL( /step=look/, { timeout: 60000 } );
for ( const step of [ 'spaces', 'join', 'done' ] ) { await Promise.all( [ admin.waitForNavigation(), admin.click( '.bopal-setup__buttons button' ) ] ); }
await m.goto( root ); check( 'everything is back', await m.locator( '.bopal-post__title', { hasText: 'Cone six' } ).count() === 1, m.url() );
check( 'once', s.eval( 'echo bopal_forum_count();' ) === '2' && s.eval( 'echo count( array_keys( array_map( "strtolower", $GLOBALS["wpdb"]->get_col( "SELECT name FROM {$GLOBALS["wpdb"]->prefix}bp_xprofile_fields" ) ), "headline" ) );' ) === '1' );
check( 'the Library item is locked again', ! ( await ( await guest.request.get( s.url + '/?p=' + lib ) ).text() ).includes( 'Secret recipe' ) );

section( 'Deleted with everything' );
await admin.goto( screen );
await admin.check( 'input[type="checkbox"][name="bopal_settings[erase]"]' );
await admin.shot( 'erase', true );
await Promise.all( [ admin.waitForNavigation(), admin.click( '#submit' ) ] );
check( 'the choice is saved, and the name with it', s.eval( 'echo bopal_setting( "erase" ), bopal_setting( "name" ) !== "" ? "named" : "lost";' ).startsWith( '1' ) );
s.eval( `bopal_set_plan( get_user_by( "login", "oldtimer" )->ID, "paid" ); add_post_meta( ${ old.t }, "_bopal_like", 1 ); echo 1;` );
s.wp( 'plugin', 'deactivate', 'buddy-ol-pal' ); s.wp( 'plugin', 'uninstall', 'buddy-ol-pal' );
const traces = [ 'option_name FROM wp_options WHERE option_name', 'meta_key FROM wp_postmeta WHERE meta_key', 'meta_key FROM wp_usermeta WHERE meta_key' ].map( ( q ) => s.wp( 'db', 'query', `SELECT ${ q } LIKE '%bopal%'`, '--skip-column-names' ) ).join( '' );
check( 'nothing of ours is left', traces === '', traces );
check( 'posts are', s.eval( `echo get_post_status( ${ old.t } ), get_post_status( ${ lib } );` ) === 'publishpublish' );

for ( const [ n, page ] of Object.entries( { admin, guest, m, phone } ) ) { check( n + ': no JavaScript or server errors', page.errors.length === 0, [ ...new Set( page.errors ) ].join( '\n' ) ); }
check( 'debug.log is empty', s.log() === '', [ ...new Set( s.log().split( '\n' ).map( ( l ) => l.replace( /^\[.*?\] /, '' ) ) ) ].join( '\n' ) );
await browser.close();
finish();
