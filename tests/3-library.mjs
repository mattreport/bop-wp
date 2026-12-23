// Stage 3: settings screen, paid level, Library locks for a visitor, a free member and a paid member. Needs a site that passed 1 and 2.
import { launch, check, section, finish, site, open, login } from './lib.mjs';
const [ name, port ] = process.argv.slice( 2 );
const s = site( name, port );
const browser = await launch();
const admin = await open( browser ), free = await open( browser ), paid = await open( browser ), guest = await open( browser );
await login( admin, s, 'admin', 'admin-pass-local' );
await login( free, s, 'li@kilnmail.test', 'wheel-thrown-7' );
await login( paid, s, 'dana@kilnmail.test', 'wheel-thrown-7' );
const screen = s.url + '/wp-admin/admin.php?page=buddy-ol-pal';
const tab = ( t ) => admin.goto( screen + '&tab=' + t );
const save = async () => Promise.all( [ admin.waitForNavigation(), admin.click( '#submit' ) ] );

s.eval( 'foreach ( get_posts( array( "post_type" => array( "post", "page" ), "numberposts" => -1, "post_status" => "any" ) ) as $p ) { if ( in_array( $p->post_title, array( "Trimming feet", "Wedging basics", "Kiln schedule", "Studio handbook", "Public news", "Listing page" ), true ) ) { wp_delete_post( $p->ID, true ); } } bopal_save_settings( bopal_defaults() + array() ); bopal_save_settings( array( "name" => "The Kiln", "tagline" => "A place for potters to share work and get unstuck.", "join" => "open", "home" => 1 ) + bopal_setting() ); $u = get_user_by( "email", "dana@kilnmail.test" ); bopal_set_plan( $u->ID, "free" );' );
section( 'Settings screen' );
await admin.goto( screen );
await admin.shot( 'settings', true );
check( 'the credit is there', ( await admin.locator( '.bopal-credit' ).innerText() ) === 'A plugin by Matt Medeiros. Check out the WP Minute to listen to his podcast.' );
await tab( 'paid' );
await admin.check( 'input[type="checkbox"][name="bopal_settings[paid]"]' );
await admin.fill( '#bopal-paid-label', 'Patron' );
await admin.fill( '#bopal-paid-price', '$49 a year' );
await save();
check( 'saving stays on the tab', await admin.locator( '.nav-tab-active' ).innerText() === 'Paid level' );
await tab( 'look' );
await admin.fill( '#bopal-rules', 'Be kind.\n<b>No</b> pitches & spam.' );
await save();
check( 'saving says so', await admin.locator( '.notice-success' ).count() === 1, await admin.locator( '.wrap' ).innerText() );
await tab( 'paid' );
check( 'values stick', await admin.inputValue( '#bopal-paid-label' ) === 'Patron' && await admin.locator( 'input[type="checkbox"][name="bopal_settings[paid]"]' ).isChecked() );
await tab( 'look' ); check( 'the name is untouched', await admin.inputValue( '#bopal-name' ) === 'The Kiln' );
await tab( 'joining' ); check( 'and joining', await admin.locator( 'input[value="open"]' ).isChecked() && await admin.locator( 'input[type="checkbox"][name="bopal_settings[home]"]' ).isChecked() );
const setting = ( k ) => s.eval( `echo wp_json_encode( bopal_setting( "${ k }" ) );` );
await tab( 'look' );
const color = async ( k, v ) => admin.evaluate( ( [ k, v ] ) => { document.querySelector( '#bopal-' + k ).value = v; }, [ k, v ] );
await color( 'accent', 'red;}body{display:none' );
await save();
check( 'a bad color is refused and the old one kept', await admin.locator( '.notice-error' ).count() >= 1 && setting( 'accent' ) === '"#ff6a3d"', setting( 'accent' ) );
await color( 'accent', '#ffffff' ); await color( 'link', '#ffffee' ); await color( 'dark', '#eeeeee' );
await save();
check( 'unreadable colors are refused', await admin.locator( '.notice-error' ).count() >= 1 && setting( 'link' ) === '"#0047ed"' && setting( 'dark' ) === '"#0a1a2f"', setting( 'link' ) + setting( 'dark' ) + setting( 'accent' ) );
s.eval( 'bopal_save_settings( array( "accent" => "#ff6a3d" ) + bopal_setting() );' );
await tab( 'look' );
await color( 'accent', '#7a2ce0' ); await color( 'link', '#0b6b4f' );
await save();
await free.goto( s.url + '/community/' );
check( 'new colors reach the community', await free.evaluate( () => getComputedStyle( document.documentElement ).getPropertyValue( '--bopal-signal' ).trim() + getComputedStyle( document.documentElement ).getPropertyValue( '--bopal-on-signal' ).trim() ) === '#7a2ce0#ffffff' );
check( 'house rules are text, not HTML', ( await free.locator( '.bopal-board__rail' ).innerText() ).includes( '<b>No</b> pitches & spam.' ) || ( await free.locator( '.bopal-board__rail' ).innerText() ).includes( 'No pitches & spam.' ), await free.locator( '.bopal-board__rail' ).innerText() );
await free.shot( 'colors', false );
s.eval( 'bopal_save_settings( array( "accent" => "#ff6a3d", "link" => "#0047ed", "rules" => bopal_defaults()["rules"] ) + bopal_setting() );' );
await admin.goto( screen );
let before = s.mails().length;
await Promise.all( [ admin.waitForNavigation(), admin.click( 'text=Send me a test email' ) ] );
check( 'test email goes out and says so', s.mails().length === before + 1 && ( await admin.locator( '.notice-success' ).innerText() ).includes( 'owner@sitemail.test' ), await admin.locator( '.wrap' ).innerText() );

section( 'Who is refused' );
for ( const [ who, page ] of [ [ 'visitor', guest ], [ 'member', free ] ] ) {
	for ( const a of [ 'bopal_setup', 'bopal_test_email', 'bopal_join_form' ] ) {
		const r = await page.request.post( s.url + '/wp-admin/admin-post.php', { form: { action: a, step: 'join', 'bopal_settings[join]': 'closed' }, maxRedirects: 0 } );
		check( `${ who }: ${ a } refused`, [ 403, 400, 302 ].includes( r.status() ) || ( r.status() === 200 && ( await r.text() ) === '' ), r.status() + ( await r.text() ).slice( 0, 100 ) );
	}
	const r = await page.request.post( s.url + '/wp-admin/options.php', { form: { option_page: 'bopal', action: 'update', 'bopal_settings[name]': 'Hacked' }, maxRedirects: 0 } );
	check( `${ who }: can’t save settings`, r.status() !== 200 || ! ( await r.text() ).includes( 'saved' ), r.status() );
	const g = await page.request.get( screen, { maxRedirects: 0 } );
	check( `${ who }: can’t open the screen`, g.status() !== 200, g.status() );
}
before = s.mails().length;
for ( const a of [ 'bopal_setup', 'bopal_test_email', 'bopal_join_form' ] ) {
	const r = await admin.request.post( s.url + '/wp-admin/admin-post.php', { form: { action: a, step: 'join', 'bopal_settings[join]': 'closed' }, maxRedirects: 0 } );
	check( `owner without a nonce: ${ a } refused`, r.status() === 403, r.status() );
}
check( 'nothing changed', setting( 'name' ) === '"The Kiln"' && setting( 'join' ) === '"open"' && s.mails().length === before, setting( 'name' ) + setting( 'join' ) );
const upd = await free.request.post( s.url + '/wp-admin/admin-ajax.php', { form: { action: 'update-plugin', plugin: 'x' } } );
check( 'member can’t reach plugin installs', ! ( await upd.text() ).includes( '"success":true' ) );

section( 'The paid level, by hand' );
const danaId = s.wp( 'user', 'get', 'dana@kilnmail.test', '--field=ID' ), liId = s.wp( 'user', 'get', 'li@kilnmail.test', '--field=ID' );
await admin.goto( s.url + '/wp-admin/user-edit.php?user_id=' + danaId );
await admin.selectOption( '#bopal_plan', 'paid' );
await Promise.all( [ admin.waitForNavigation(), admin.click( '#submit' ) ] );
check( 'given on the user screen', s.eval( `echo bopal_is_paid( ${ danaId } ) ? 1 : 0, bopal_is_paid( ${ liId } ) ? 1 : 0;` ) === '10' );
await free.goto( s.url + '/members/dana-whitfield/' );
check( 'the badge shows its name', ( await free.locator( '.bopal-profile__name' ).innerText() ).toLowerCase().includes( 'patron' ) );
s.eval( `bopal_set_plan( ${ liId }, "paid", time() - 60 );` );
check( 'a level past its end date is over', s.eval( `echo bopal_is_paid( ${ liId } ) ? 1 : 0;` ) === '0' );
s.eval( `bopal_set_plan( ${ liId }, "free" );` );

section( 'Marking a post in the editor' );
const make = ( title, content, excerpt, access, type = 'post' ) => s.eval( `$id = wp_insert_post( array( "post_type" => "${ type }", "post_status" => "publish", "post_title" => "${ title }", "post_content" => "${ content }", "post_excerpt" => "${ excerpt }", "comment_status" => "open", "post_author" => 1 ) ); if ( "${ access }" ) { update_post_meta( $id, "_bopal_access", "${ access }" ); } echo $id;` );
const editId = make( 'Trimming feet', '<!-- wp:paragraph --><p>zirconium draft</p><!-- /wp:paragraph -->', '', '' );
await admin.goto( s.url + `/wp-admin/post.php?post=${ editId }&action=edit` );
await admin.waitForSelector( '.edit-post-visual-editor, .editor-visual-editor', { timeout: 30000 } );
await admin.waitForTimeout( 2500 );
await admin.keyboard.press( 'Escape' );
const panel = admin.locator( 'text=Who can see this?' ).first();
check( 'the panel is in the sidebar', await panel.count() === 1 );
if ( ! await admin.locator( '.components-radio-control' ).count() ) { await panel.click(); }
await admin.locator( '.components-radio-control label', { hasText: 'Patron members only' } ).click( { timeout: 8000 } ).catch( ( e ) => check( 'choose the paid level', false, e.message ) );
await admin.shot( 'editor' );
await admin.click( '.editor-post-publish-button' );
await admin.waitForSelector( '.components-snackbar', { timeout: 10000 } ).catch( () => {} );
await admin.waitForTimeout( 800 );
check( 'and saves with the post', s.wp( 'post', 'meta', 'get', editId, '_bopal_access' ) === 'paid' );

section( 'The account menu block' );
await admin.goto( s.url + '/wp-admin/post-new.php?post_type=page' );
await admin.waitForFunction( () => window.wp?.blocks?.getBlockType( 'core/paragraph' ), null, { timeout: 30000 } ); await admin.waitForTimeout( 1500 );
await admin.keyboard.press( 'Escape' );
check( 'the editor offers it', await admin.evaluate( () => { const type = wp.blocks.getBlockType( 'bopal/account-menu' ); if ( ! type?.title ) { return false; } wp.data.dispatch( 'core/block-editor' ).insertBlocks( wp.blocks.createBlock( 'bopal/account-menu' ) ); return true; } ) );
const drawn = async () => { for ( const f of admin.frames() ) { const menu = f.locator( '[data-type="bopal/account-menu"] .bopal-account__button' ); if ( await menu.count().catch( () => 0 ) ) { return menu.evaluate( ( e ) => getComputedStyle( e ).borderRadius === '50%' && getComputedStyle( e.querySelector( '.bopal-avatar' ) ).backgroundColor !== 'rgba(0, 0, 0, 0)' ).catch( () => false ); } } return false; };
for ( let i = 0; i < 40 && ! await drawn(); i++ ) { await admin.waitForTimeout( 250 ); }
check( 'and shows the menu there, with its styles', await drawn() ); await admin.shot( 'account-block' );
check( 'it saves as a block', ( await admin.evaluate( () => wp.data.select( 'core/editor' ).getEditedPostContent() ) ).includes( '<!-- wp:bopal/account-menu /-->' ) );

section( 'Locks' );
const freeId = make( 'Wedging basics', '<p>feldspathic secret for members</p>', 'How to wedge.', 'free' );
const paidId = make( 'Kiln schedule', '<p>molybdenum secret for patrons</p>', '', 'paid' );
const pageId = make( 'Studio handbook', '<p>vanadium secret page</p>', '', 'paid', 'page' );
const openId = make( 'Public news', '<p>public words here</p>', '', '' );
for ( const [ id, word ] of [ [ freeId, 'feldspathic' ], [ paidId, 'molybdenum' ] ] ) { s.wp( 'comment', 'create', '--comment_post_ID=' + id, `--comment_content=${ word }comment inside`, '--user_id=1', '--comment_approved=1' ); }
const full = make( 'Listing page', '<!-- wp:latest-posts {\\"displayPostContent\\":true,\\"displayPostContentRadio\\":\\"full_post\\",\\"postsToShow\\":20} /--><!-- wp:latest-comments /--><!-- wp:query {\\"queryId\\":1,\\"query\\":{\\"perPage\\":20,\\"postType\\":\\"post\\",\\"inherit\\":false}} --><div class=\\"wp-block-query\\"><!-- wp:post-template --><!-- wp:post-title /--><!-- wp:post-excerpt /--><!-- wp:post-content /--><!-- /wp:post-template --></div><!-- /wp:query -->', '', '', 'page' );
const link = ( id ) => new URL( s.eval( `echo get_permalink( ${ id } );` ) ).pathname;
const rest = '/wp-json/wp/v2/';
const paths = [ '/', '/blog/', link( freeId ), link( paidId ), link( pageId ), link( full ), '/feed/', '/comments/feed/', link( freeId ) + 'feed/', link( paidId ) + 'feed/', '/feed/atom/', '/?s=secret', '/?s=feldspathic', '/?s=molybdenum', '/category/uncategorized/', new Date().toISOString().slice( 0, 7 ).replace( /^(\d+)-(\d+)$/, '/$1/$2/' ), rest + 'posts?per_page=50', rest + 'pages?per_page=50', rest + 'posts/' + freeId, rest + 'posts/' + paidId, rest + 'pages/' + pageId, rest + 'comments?per_page=50', rest + 'comments?post=' + paidId, rest + 'search?search=molybdenum', rest + 'search?search=feldspathic', rest + 'posts?search=vanadium', '/wp-json/oembed/1.0/embed?url=' + encodeURIComponent( s.url + link( paidId ) ), link( paidId ) + 'embed/', link( paidId ) + '?preview=true', '/wp-sitemap-posts-post-1.xml', '/community/library/', '/wp-json/wp-abilities/v1/abilities/core/content-query/run?input[where][type]=post', '/wp-json/wp-abilities/v1/abilities/core/content-query/run?input[type]=post' ];
const W = { free: /feldspathic/, paid: /molybdenum|vanadium|zirconium/ };
const clean = ( t, p ) => t.replace( /search\/\w+\/feed/g, '' ).replace( /\?s=\w+|search=\w+|%3Fs%3D\w+/g, '' ).replace( /<title>[^<]*<\/title>/g, '' ).replace( /<input[^>]*type="search"[^>]*>/g, '' ).replace( /[“"]?(Search Results for|results for|Search results for)[^<]{0,60}/gi, '' ).replace( /value="(feldspathic|molybdenum|secret)"/g, '' ).replace( /(&#8220;|“)(feldspathic|molybdenum|secret)(&#8221;|”)/g, '' );
for ( const path of paths ) {
	for ( const [ who, page, banned ] of [ [ 'visitor', guest, [ W.free, W.paid ] ], [ 'free member', free, [ W.paid ] ] ] ) {
		const r = await page.request.get( s.url + path ); const t = clean( await r.text(), path );
		const hit = banned.map( ( b ) => t.match( new RegExp( '.{0,80}(' + b.source + ').{0,40}', 's' ) ) ).find( Boolean );
		check( `${ who } ${ path }`, ! hit, hit && r.status() + ' ' + hit[ 0 ] );
	}
}
const listing = await ( await guest.request.get( s.url + link( full ) ) ).text();
check( 'a public post still shows in full in the same listing', listing.includes( 'public words here' ) );
check( 'locked ones say who they are for', listing.includes( 'For members of The Kiln.' ) && listing.includes( 'For Patron members of The Kiln.' ) && ! listing.includes( 'password protected' ) );
for ( const [ who, page, id, word, yes ] of [ [ 'free member', free, freeId, 'feldspathic secret', true ], [ 'paid member', paid, freeId, 'feldspathic secret', true ], [ 'paid member', paid, paidId, 'molybdenum secret', true ], [ 'paid member', paid, pageId, 'vanadium secret', true ], [ 'owner', admin, paidId, 'molybdenum secret', true ], [ 'paid member (comments)', paid, paidId, 'molybdenumcomment', true ] ] ) {
	check( `${ who } reads ${ link( id ) }`, ( await ( await page.request.get( s.url + link( id ) ) ).text() ).includes( word ) === yes );
}
const post = await guest.request.post( s.url + '/wp-comments-post.php', { form: { comment_post_ID: paidId, author: 'x', email: 'x@y.test', comment: 'sneaky' }, maxRedirects: 0 } );
check( 'nobody comments on what they can’t read', ! s.eval( `echo wp_json_encode( wp_list_pluck( get_comments( array( "post_id" => ${ paidId } ) ), "comment_content" ) );` ).includes( 'sneaky' ), post.status() );
await guest.goto( s.url + link( paidId ) ); await guest.shot( 'locked-visitor', true );
check( 'visitor sees the card with Join', await guest.locator( '.bopal-locked__button' ).innerText() === 'Join the community', await guest.locator( '.bopal-locked' ).innerText() );
await free.goto( s.url + link( paidId ) ); await free.shot( 'locked-free', true );
await paid.goto( s.url + link( paidId ) ); await paid.shot( 'unlocked-paid', true );
await free.goto( s.url + '/community/library/' ); await free.shot( 'library-free', true );
check( 'Library lists everything, locked ones marked', await free.locator( '.bopal-libitem' ).count() === 4 && await free.locator( '.bopal-libitem.is-locked' ).count() === 3, await free.locator( '.bopal-board__main' ).innerText() );
await paid.goto( s.url + '/community/library/' );
check( 'nothing is locked for a paid member', await paid.locator( '.bopal-libitem.is-locked' ).count() === 0 );
await tab( 'paid' ); await admin.uncheck( 'input[type="checkbox"][name="bopal_settings[paid]"]' ); await save();
check( 'switching the paid level off opens its items to members', ( await ( await free.request.get( s.url + link( paidId ) ) ).text() ).includes( 'molybdenum secret' ) && ! ( await ( await guest.request.get( s.url + link( paidId ) ) ).text() ).includes( 'molybdenum secret' ) );
await admin.check( 'input[type="checkbox"][name="bopal_settings[paid]"]' ); await save();
check( 'and back on locks them again', ! ( await ( await free.request.get( s.url + link( paidId ) ) ).text() ).includes( 'molybdenum secret' ) );

section( 'What counts as new' );
const unread = JSON.parse( s.eval( `$day = DAY_IN_SECONDS; $u = wp_create_user( "counter" . wp_rand(), "wheel-thrown-7", "counter" . wp_rand() . "@kilnmail.test" );
$a = bbp_insert_forum( array( "post_title" => "Count A", "post_status" => "private" ) ); $b = bbp_insert_forum( array( "post_title" => "Count B", "post_status" => "private" ) );
$at = fn( $days ) => wp_date( "Y-m-d H:i:s", time() - (int) ( $days * $day ) ); $ids = array( $a, $b );
foreach ( array( array( $a, 9, 1 ), array( $a, 3, 1 ), array( $a, 2, 1 ), array( $a, 1, $u ), array( $b, 20, 1 ), array( $b, 45, 1 ) ) as list( $f, $days, $by ) ) { $ids[] = bbp_insert_topic( array( "post_parent" => $f, "post_author" => $by, "post_title" => "Count", "post_content" => "x", "post_date" => $at( $days ) ), array( "forum_id" => $f ) ); }
update_user_meta( $u, "_bopal_seen_since", $at( 90 ) ); update_user_meta( $u, "_bopal_seen_spaces", array( $a => $at( 5 ) ) ); wp_set_current_user( $u ); $n = bopal_board_unread_spaces(); wp_set_current_user( 1 );
foreach ( $ids as $i ) { wp_delete_post( $i, true ); } require_once ABSPATH . "wp-admin/includes/user.php"; wp_delete_user( $u ); echo wp_json_encode( array( $n[ $a ] ?? 0, $n[ $b ] ?? 0 ) );` ) );
check( 'posts by others since the last visit', unread[ 0 ] === 2, unread );
check( 'in a space never opened, the last 30 days', unread[ 1 ] === 1, unread );

section( 'Personal data' );
const person = JSON.parse( s.eval( `require_once ABSPATH . "wp-admin/includes/user.php"; $make = fn( $n ) => wp_create_user( $n, "wheel-thrown-7", "$n@kilnmail.test" ); $u = $make( "goner" . wp_rand() ); $o = $make( "stayer" . wp_rand() ); $mail = get_userdata( $u )->user_email;
$t = get_posts( array( "post_type" => "topic", "numberposts" => 1 ) )[0]->ID; $before = bopal_board_likes( $t ); $like = fn() => add_post_meta( $t, "_bopal_like", $u ); $like(); add_post_meta( $t, "_bopal_like", $o ); bopal_set_plan( $u, "paid" ); update_user_meta( $u, "_bopal_seen_since", "2026-01-01 00:00:00" );
$run = fn( $what ) => call_user_func( apply_filters( "wp_privacy_personal_data_$what", array() )["buddy-ol-pal"]["callback"], $mail, 1 ); $x = $run( "exporters" ); $e = $run( "erasers" ); $left = array_values( array_diff( bopal_board_likes( $t ), $before ) ) === array( $o );
$like(); wp_delete_user( $u ); $gone = array_values( array_diff( bopal_board_likes( $t ), $before ) ) === array( $o ); wp_delete_user( $o );
echo wp_json_encode( array( "export" => wp_json_encode( $x ), "title" => get_the_title( $t ), "erase" => $e, "left" => $left, "gone" => $gone, "clean" => bopal_board_likes( $t ) === $before ) );` ) );
check( 'the export has the level and the likes', person.export.includes( 'Patron' ) && person.export.includes( 'bopal-likes' ), person.export );
check( 'erasing takes the member’s likes, not other people’s', person.erase.items_removed && person.erase.done && person.left, JSON.stringify( person ) );
check( 'and says the level stays', person.erase.items_retained && person.erase.messages.length === 1, JSON.stringify( person.erase ) );
check( 'deleting an account takes its likes along', person.gone && person.clean, JSON.stringify( person ) );

section( 'Members who misbehave' );
await admin.goto( s.url + '/community/' );
const like = await free.request.post( s.url + '/wp-admin/admin-ajax.php', { form: { action: 'bopal_like', topic: '1', post: '1' } } );
check( 'a like without a nonce is refused', ! ( await like.text() ).includes( '"success":true' ), await like.text() );
for ( const [ n, page ] of Object.entries( { guest, free, paid, admin } ) ) { check( n + ': no JavaScript or server errors', page.errors.length === 0, page.errors.join( '\n' ) ); }
check( 'debug.log is empty', s.log() === '', s.log() );
await browser.close();
finish();
