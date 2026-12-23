// Stage 4: LifterLMS added later from the settings screen. Needs a site that passed 1 to 3.
import { launch, check, section, finish, site, open, login, here } from './lib.mjs';
const [ name, port ] = process.argv.slice( 2 );
const s = site( name, port );
const browser = await launch();
const admin = await open( browser ), li = await open( browser ), dana = await open( browser ), guest = await open( browser );
await login( admin, s, 'admin', 'admin-pass-local' ); await login( li, s, 'li@kilnmail.test', 'wheel-thrown-7' ); await login( dana, s, 'dana@kilnmail.test', 'wheel-thrown-7' );
const id = ( e ) => +s.wp( 'user', 'get', e, '--field=ID' ); const D = id( 'dana@kilnmail.test' ), L = id( 'li@kilnmail.test' );
const screen = s.url + '/wp-admin/admin.php?page=buddy-ol-pal';

s.eval( 'foreach ( get_posts( array( "post_type" => array( "course", "section", "lesson", "llms_membership", "llms_access_plan", "topic", "forum" ), "post_status" => "any", "numberposts" => -1 ) ) as $p ) { if ( in_array( $p->post_type, array( "topic", "forum" ), true ) && ! preg_match( "/Throwing|Glaze chem|clay fights|Sneaky|Course disc/", $p->post_title ) ) { continue; } wp_delete_post( $p->ID, true ); } delete_user_meta( get_user_by( "email", "dana@kilnmail.test" )->ID, "bopal_completion_posts" ); echo 1;' );
if ( s.wp( 'plugin', 'list', '--field=name' ).includes( 'lifterlms' ) ) { s.wp( 'plugin', 'deactivate', 'lifterlms' ); }
section( 'Adding it from the settings' );
await admin.goto( screen + '&tab=addons' );
await admin.waitForSelector( '#bopal-plugin-lifterlms', { timeout: 5000 } ).catch( async () => { console.log( admin.url(), await admin.locator( '#wpbody-content' ).innerText(), s.wp( 'plugin', 'list', '--fields=name,status' ) ); } );
await admin.check( '#bopal-plugin-lifterlms' );
await admin.click( 'text=Install the ticked ones' );
await admin.waitForFunction( () => document.querySelector( '[data-plugin="lifterlms"].is-active' ), null, { timeout: 120000 } ).catch( () => {} );
await admin.waitForTimeout( 1500 );
check( 'LifterLMS is active', s.wp( 'plugin', 'get', 'lifterlms', '--field=status' ) === 'active' );
await admin.goto( screen );
check( 'and the owner stays on this screen', admin.url() === screen, admin.url() );
const ids = JSON.parse( s.wp( 'eval-file', here + 'lms-data.php', '--user=admin' ) );
s.eval( `llms_enroll_student( ${ D }, ${ ids.free } ); llms_enroll_student( ${ D }, ${ ids.paid } ); echo 1;` );
const space = +s.eval( `echo bopal_course_forum_id( ${ ids.free } );` ), space2 = +s.eval( `echo bopal_course_forum_id( ${ ids.paid } );` );
check( 'each course has a private space', space > 0 && space2 > 0 && s.eval( `echo get_post_status( ${ space } );` ) === 'private' );
const url = ( i, f = 'get_permalink' ) => s.eval( `echo ${ f }( ${ i } );` );
const spaceUrl = url( space, 'bbp_get_forum_permalink' );

section( 'Lesson to discussion' );
await dana.goto( url( ids.free_lessons[ 0 ] ) ); await dana.shot( 'lesson', true );
check( 'the lesson offers to ask', await dana.locator( '.bopal-discuss' ).count() === 1 );
await Promise.all( [ dana.waitForNavigation(), dana.click( '.bopal-discuss .wp-element-button' ) ] );
check( 'the composer is open and names the lesson', ( await dana.locator( '.bopal-sheet__quote' ).first().innerText() ).includes( 'Centering' ) && ( await dana.inputValue( '#bbp_topic_title' ) ).startsWith( 'Centering' ), await dana.locator( '.bopal-board__main' ).innerText() );
await dana.fill( '#bbp_topic_title', 'Centering: my clay fights back' ); await dana.fill( '#bbp_topic_content', 'Any tips for cobalt slip?' );
await dana.shot( 'lesson-composer' );
await Promise.all( [ dana.waitForNavigation(), dana.click( '#bbp_topic_submit' ) ] );
const topic = dana.url().split( '#' )[ 0 ];
check( 'the post links back to the lesson', await dana.locator( '.bopal-chip--lesson' ).count() >= 1, dana.url() );
await dana.goto( url( ids.free_lessons[ 0 ] ) );
check( 'the lesson counts it', ( await dana.locator( '.bopal-discuss' ).innerText() ).includes( '1 member post' ), await dana.locator( '.bopal-discuss' ).innerText() );

section( 'Only people who take the course' );
await dana.goto( s.url + '/community/' );
check( 'it is in her navigation', await dana.locator( '.bopal-board__nav', { hasText: 'Throwing 101' } ).count() >= 1 );
await dana.shot( 'community-courses' );
const mod = await li.request.get( s.url + '/community/' ); const liHome = await mod.text();
check( 'not in the navigation, picker or feed of someone else', ! /Throwing 101|cobalt|my clay fights/.test( liHome ), ( liHome.match( /.{60}(Throwing 101|cobalt|my clay fights).{40}/s ) || [ '' ] )[ 0 ] );
for ( const p of [ '/community/search/cobalt/', '/members/dana-whitfield/forums/', '/community/?show=unanswered', '/community/feed/', '/community/topics/feed/', '/?s=cobalt', '/wp-json/wp/v2/search?search=cobalt', '/community/?spaces=1' ] ) {
	for ( const [ who, page ] of [ [ 'other member', li ], [ 'visitor', guest ] ] ) {
		const t = ( await ( await page.request.get( s.url + p ) ).text() ); check( `${ who } ${ p }`, ! /cobalt slip|my clay fights/.test( t ) );
	}
}
for ( const u of [ spaceUrl, topic ] ) { await li.goto( u ); check( 'opening it leads to the course', li.url() === url( ids.free ), li.url() ); }
await li.goto( s.url + '/community/' );
const nonce = await li.locator( '#new-post #_wpnonce' ).first().inputValue().catch( () => '' );
const sneak = await li.request.post( s.url + '/community/', { form: { bbp_topic_title: 'Sneaky', bbp_topic_content: 'in a course space', bbp_forum_id: space, action: 'bbp-new-topic', _wpnonce: nonce } } );
check( 'nor can they post into it by hand', nonce !== '' && ! s.eval( `echo wp_json_encode( wp_list_pluck( get_posts( array( "post_type" => "topic", "post_parent" => ${ space }, "post_status" => "any" ) ), "post_title" ) );` ).includes( 'Sneaky' ), 'nonce ' + nonce + ' ' + sneak.status() );
const topicId = +s.eval( 'global $wpdb; echo $wpdb->get_var( "SELECT ID FROM $wpdb->posts WHERE post_type=\'topic\' AND post_title LIKE \'%clay fights%\' ORDER BY ID DESC LIMIT 1" );' );
check( 'found the post to test with', topicId > 0, topicId );
for ( const p of [ '/?p=' + topicId, '/?post_type=topic&p=' + topicId, topic.replace( s.url, '' ) + 'edit/', '/wp-json/buddypress/v2/activity?user_id=' + D, '/wp-json/buddypress/v2/activity?per_page=100', '/wp-json/buddypress/v2/activity?per_page=100&show_hidden=true', '/members/dana-whitfield/activity/', '/activity/' ] ) { const t = await ( await li.request.get( s.url + p ) ).text(); check( 'other member ' + p, ! /cobalt slip|my clay fights/.test( t ), ( t.match( /.{80}(cobalt slip|my clay fights).{40}/s ) || [ '' ] )[ 0 ] ); }
check( 'the rule holds as a capability', s.eval( `echo user_can( ${ L }, "read_topic", ${ topicId } ) ? 1 : 0, user_can( ${ D }, "read_forum", ${ space } ) ? 1 : 0, user_can( ${ L }, "read_forum", ${ space } ) ? 1 : 0;` ) === '010', s.eval( `echo user_can( ${ L }, "read_topic", ${ topicId } ) ? 1 : 0, user_can( ${ D }, "read_forum", ${ space } ) ? 1 : 0, user_can( ${ L }, "read_forum", ${ space } ) ? 1 : 0;` ) );
s.eval( `bbp_add_user_subscription( ${ L }, ${ topicId } ); bbp_add_user_subscription( ${ D }, ${ topicId } ); echo 1;` );
check( 'emails about it go only to people in the course', s.eval( `echo implode( ",", bbp_get_subscribers( ${ topicId } ) );` ) === String( D ), s.eval( `echo implode( ",", bbp_get_subscribers( ${ topicId } ) );` ) );
await admin.goto( topic ); check( 'the owner can open it', admin.url().split( '#' )[ 0 ] === topic );

section( 'Finishing' );
s.eval( `llms_mark_complete( ${ D }, ${ ids.free_lessons[ 0 ] }, "lesson" ); echo 1;` );
await dana.goto( s.url + '/community/courses/' ); await dana.shot( 'courses', true );
check( 'progress shows', ( await dana.locator( '.bopal-course' ).filter( { hasText: 'Throwing 101' } ).innerText() ).includes( '1 of 2 lessons' ), await dana.locator( '.bopal-board__main' ).innerText() );
s.eval( `llms_mark_complete( ${ D }, ${ ids.free_lessons[ 1 ] }, "lesson" ); echo 1;` );
await dana.goto( url( ids.free_lessons[ 1 ] ) ); await dana.shot( 'lesson-done', true );
check( 'the finished card shows', await dana.locator( '.bopal-discuss--done' ).count() === 1 );
await Promise.all( [ dana.waitForNavigation(), dana.click( '.bopal-discuss--done .wp-element-button' ) ] );
check( 'a post is drafted, not sent', await dana.inputValue( '#bbp_topic_title' ) === 'I finished Throwing 101', await dana.inputValue( '#bbp_topic_title' ) );
await dana.waitForTimeout( 10500 );
await Promise.all( [ dana.waitForNavigation(), dana.click( '#bbp_topic_submit' ) ] );
check( 'and wears the chip', await dana.locator( '.bopal-chip--done' ).count() >= 1, await dana.locator( '.bopal-board__main' ).innerText() );
await dana.goto( url( ids.free ) ); check( 'the card is gone after sharing', await dana.locator( '.bopal-discuss--done' ).count() === 0 && await dana.locator( '.bopal-discuss-link' ).count() === 1 );
await dana.shot( 'course-page', true );

section( 'Membership as the paid level' );
s.eval( `bopal_set_plan( ${ L }, "free" );` );
await admin.goto( screen + '&tab=paid' );
await admin.check( `input[name="bopal_settings[paid_memberships][]"][value="${ ids.membership }"]` );
await Promise.all( [ admin.waitForNavigation(), admin.click( '#submit' ) ] );
check( 'saved', await admin.locator( `input[name="bopal_settings[paid_memberships][]"][value="${ ids.membership }"]` ).isChecked() );
check( 'not paid before', s.eval( `echo bopal_is_paid( ${ L } ) ? 1 : 0;` ) === '0' );
await li.goto( s.url + '/kiln-schedule/' ); await li.goto( s.eval( 'echo get_permalink( get_page_by_path( "kiln-schedule", OBJECT, "post" ) );' ) );
check( 'the locked card leads to the membership', ( await li.locator( '.bopal-locked__button' ).getAttribute( 'href' ).catch( () => '' ) ) === url( ids.membership ) );
s.eval( `llms_enroll_student( ${ L }, ${ ids.membership } ); echo 1;` );
check( 'paid after enrolling', s.eval( `echo bopal_is_paid( ${ L } ) ? 1 : 0;` ) === '1' );
await li.reload(); check( 'and it opens', ( await li.content() ).includes( 'molybdenum secret' ) );
s.eval( `llms_unenroll_student( ${ L }, ${ ids.membership } ); echo 1;` );
check( 'not paid after it ends', s.eval( `echo bopal_is_paid( ${ L } ) ? 1 : 0;` ) === '0' );

section( 'Losing access, renaming, removing' );
s.wp( 'post', 'update', ids.free, '--post_title=Throwing 201' );
check( 'renaming the course renames its space', s.eval( `echo get_the_title( ${ space } );` ).endsWith( 'Throwing 201' ), s.eval( `echo get_the_title( ${ space } );` ) );
s.eval( `llms_unenroll_student( ${ D }, ${ ids.free } ); echo 1;` );
await dana.goto( spaceUrl ); check( 'someone who leaves the course loses its space', dana.url() !== spaceUrl, dana.url() );
s.eval( `llms_enroll_student( ${ D }, ${ ids.free } ); echo 1;` );
s.wp( 'plugin', 'deactivate', 'lifterlms' );
for ( const [ who, page ] of [ [ 'other member', li ], [ 'member of the course', dana ], [ 'visitor', guest ] ] ) {
	const t = await ( await page.request.get( s.url + '/community/' ) ).text(); check( `LifterLMS switched off: ${ who } gets a working community`, who === 'visitor' || t.includes( 'bopal-board--home' ) );
	if ( who === 'other member' ) { check( 'and course posts stay closed', ! /cobalt|my clay fights/.test( t ) ); const r = await page.goto( topic ); check( 'also by address', ! ( await page.content() ).includes( 'cobalt slip' ), r.status() + ' ' + page.url() ); }
}
s.wp( 'plugin', 'activate', 'lifterlms' );
await dana.goto( spaceUrl ); check( 'switched back on, the space is back', dana.url() === spaceUrl, dana.url() );
for ( const [ n, page ] of Object.entries( { guest, li, dana, admin } ) ) { check( n + ': no JavaScript or server errors', page.errors.length === 0, page.errors.join( '\n' ) ); }
const log = s.log().split( '\n' ).filter( ( l ) => l && ! /Cron reschedule event error for hook: (llms_|action_scheduler)/.test( l ) ).join( '\n' ); // LifterLMS's own, from being switched off mid-run.
check( 'debug.log is empty', log === '', log );
await browser.close();
finish();
