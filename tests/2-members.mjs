// Stage 2: a visitor joins, then members use the community. Needs a site that finished 1-setup.mjs.
// node 2-members.mjs SITE PORT
import { launch, check, section, finish, site, open, login } from './lib.mjs';
const [ name, port ] = process.argv.slice( 2 );
const s = site( name, port );
const browser = await launch();
const get = ( page, path, o ) => page.request.get( s.url + path, { maxRedirects: 0, ...o } );

section( 'Visitors see nothing private' );
const guest = await open( browser );
await guest.goto( s.url + '/' );
check( 'home page shows the community’s front door', await guest.locator( '.bopal-hello h1' ).innerText() === 'The Kiln' );
await guest.shot( 'home-visitor', true );
for ( const path of [ '/community/', '/community/space/general/', '/community/library/', '/members/', '/members/admin/', '/community/search/clay/', '/community/?spaces=1' ] ) {
	const r = await get( guest, path );
	check( path + ' asks to log in', r.status() === 302 && r.headers().location.includes( 'wp-login.php' ), r.status() + ' ' + r.headers().location );
}
for ( const path of [ '/community/feed/', '/community/space/general/feed/', '/?post_type=topic&feed=rss2', '/?author=1' , '/activity/feed/' ] ) {
	const r = await guest.request.get( s.url + path );
	check( path + ' gives nothing away', r.status() === 404 || r.url().includes( 'wp-login' ) || ! /<item>/.test( await r.text() ), r.status() );
}

async function join( who, email, password ) {
	const page = await open( browser );
	await page.goto( s.url + '/' );
	await page.click( '.bopal-hello__actions .bopal-button >> nth=0' );
	await page.fill( 'input[autocomplete="name"]', who );
	await page.fill( 'input[name="signup_email"]', email );
	await page.fill( 'input[name="signup_password"]', password );
	return page;
}

section( 'Joining' );
const p = await join( 'Priya Raman', 'priya@kilnmail.test', 'glaze-and-fire-9' );
await p.shot( 'join', true );
const before = s.mails().length;
await Promise.all( [ p.waitForNavigation(), p.click( 'button[name="signup_submit"]' ) ] );
check( 'says to check email', ( await p.locator( '.bopal-join' ).innerText() ).includes( 'Check your email' ), await p.locator( 'body' ).innerText() );
check( 'shows the address', ( await p.locator( '.bopal-join' ).innerText() ).includes( 'priya@kilnmail.test' ) );
await p.shot( 'join-check-email', true );
check( 'no account before confirming', s.wp( 'user', 'list', '--field=user_email' ).split( '\n' ).length === 1 );
const mail = s.mails();
check( 'exactly one email', mail.length === before + 1, JSON.stringify( mail.slice( before ).map( ( m ) => [ m.to, m.subject ] ) ) );
check( 'its subject', mail.at( -1 ).subject.includes( 'Confirm your email' ), mail.at( -1 ).subject );
const link = ( m ) => ( m.message.match( /https?:\/\/[^\s"<>]+activate[^\s"<>]*/ ) || [] )[ 0 ]?.replace( /&amp;/g, '&' );
await p.goto( link( mail.at( -1 ) ) );
check( 'the link shows a button and doesn’t confirm by itself', await p.locator( '#activation-form button' ).count() === 1 && s.wp( 'user', 'list', '--field=user_email' ).split( '\n' ).length === 1 );
await p.shot( 'join-confirm', true );
await Promise.all( [ p.waitForNavigation(), p.click( '#activation-form button' ) ] );
check( 'signed in on the welcome step', p.url().includes( 'welcome=1' ), p.url() );
check( 'greets her by name', ( await p.locator( '.bopal-welcome h2' ).innerText().catch( () => '' ) ) === 'Welcome, Priya', await p.locator( 'body' ).innerText() );
await p.shot( 'welcome', true );
await p.fill( 'input[name="bopal_headline"]', 'Potter and teacher, Leeds' );
await Promise.all( [ p.waitForNavigation(), p.click( '.bopal-account-save__button' ) ] );
check( 'then the community', p.url() === s.url + '/community/', p.url() );
const priya = JSON.parse( s.wp( 'user', 'get', 'priya@kilnmail.test', '--format=json' ) );
check( 'username from the name, never the email', priya.user_login === 'priya-raman' || priya.user_login === 'priyaraman', priya.user_login );
check( 'headline saved', s.eval( `echo xprofile_get_field_data( "Headline", ${ priya.ID } );` ) === 'Potter and teacher, Leeds' );
check( 'forum role given', priya.roles.includes( 'bbp_participant' ), priya.roles );
await p.waitForTimeout( 300 );
check( 'no second email to her', s.mails().filter( ( m ) => [].concat( m.to ).join().includes( 'priya@' ) ).length === 1, JSON.stringify( s.mails().map( ( m ) => [ m.to, m.subject ] ) ) );
const again = await open( browser );
await again.goto( link( mail.at( -1 ) ) );
if ( await again.locator( '#activation-form button' ).count() ) { await Promise.all( [ again.waitForNavigation(), again.click( '#activation-form button' ) ] ); }
check( 'a used link doesn’t sign anyone in', ! ( await again.context().cookies() ).some( ( c ) => c.name.startsWith( 'wordpress_logged_in' ) ) );
await again.shot( 'join-used-link', true );

const bad = await join( 'Priya Two', 'priya@kilnmail.test', 'glaze-and-fire-9' );
await Promise.all( [ bad.waitForNavigation(), bad.click( 'button[name="signup_submit"]' ) ] );
check( 'a taken email is refused with a reason', await bad.locator( '.bopal-field__error' ).count() >= 1, await bad.locator( '.bopal-join' ).innerText() );
await bad.shot( 'join-error', true );

async function member( who, email, password ) {
	const page = await join( who, email, password );
	await Promise.all( [ page.waitForNavigation(), page.click( 'button[name="signup_submit"]' ) ] );
	await page.goto( link( s.mails().at( -1 ) ) );
	await Promise.all( [ page.waitForNavigation(), page.click( '#activation-form button' ) ] );
	await Promise.all( [ page.waitForNavigation(), page.click( '.bopal-welcome__skip' ) ] );
	return page;
}
const d = await member( 'Dana Whitfield', 'dana@kilnmail.test', 'wheel-thrown-7' );
const same = await member( 'Priya Raman', 'other.priya@kilnmail.test', 'wheel-thrown-7' );
check( 'a second Priya Raman gets her own username', /2$/.test( JSON.parse( s.wp( 'user', 'get', 'other.priya@kilnmail.test', '--format=json' ) ).user_login ) );
const li = await member( 'Li', 'li@kilnmail.test', 'wheel-thrown-7' );
check( 'a two-letter name works', JSON.parse( s.wp( 'user', 'get', 'li@kilnmail.test', '--format=json' ) ).user_login.startsWith( 'li' ) );
const jp = await member( '田中 花子', 'hanako@kilnmail.test', 'wheel-thrown-7' );
check( 'a name without Latin letters works', JSON.parse( s.wp( 'user', 'get', 'hanako@kilnmail.test', '--format=json' ) ).display_name === '田中 花子' );

section( 'Posting' );
await p.goto( s.url + '/community/' );
check( 'she sees all six spaces', await p.locator( '.bopal-spaces--all .bopal-space' ).count() === 6, await p.locator( '.bopal-spaces--all .bopal-space' ).count() );
await p.click( '.bopal-composer summary' );
check( 'Post is off until the post has what it needs', await p.locator( '.bopal-sheet__post' ).first().isDisabled() );
await p.selectOption( '#bbp_forum_id', { label: 'General' } );
await p.fill( '#bbp_topic_title', 'First bowl off the wheel' );
await p.fill( '#bbp_topic_content', 'It wobbles, and I **love** it. Photos: https://example.com/bowl' );
await p.shot( 'composer', false );
await Promise.all( [ p.waitForNavigation(), p.click( '#bbp_topic_submit' ) ] );
check( 'opens the new post', await p.locator( '.bopal-thread__title' ).innerText().catch( () => '' ) === 'First bowl off the wheel', p.url() + await p.locator( 'body' ).innerText() );
const postUrl = p.url().split( '#' )[ 0 ];
check( 'bold and links work', await p.locator( '.bopal-thread__content strong' ).innerText() === 'love' && await p.locator( '.bopal-thread__content a' ).count() === 1 );
const r404 = await get( guest, new URL( postUrl ).pathname );
check( 'visitors are sent to log in from it', r404.status() === 302 && r404.headers().location.includes( 'wp-login' ), r404.status() );

section( 'Replies, likes, mentions' );
await d.goto( s.url + '/community/' );
check( 'it is in Dana’s feed', await d.locator( '.bopal-post__title', { hasText: 'First bowl' } ).count() === 1 );
await Promise.all( [ d.waitForResponse( ( r ) => r.url().includes( 'admin-ajax' ) ), d.click( '.bopal-like__button' ) ] );
check( 'like counts', await d.locator( '.bopal-like__count' ).first().innerText() === '1' );
await d.reload();
check( 'like survives a reload', await d.locator( '.bopal-like__button' ).first().getAttribute( 'aria-pressed' ) === 'true' );
await d.goto( postUrl );
await d.click( '.bopal-composer--reply summary' );
const text = d.locator( '#bbp_reply_content' );
await text.click();
await d.keyboard.type( 'Lovely, @pri', { delay: 60 } );
await d.waitForSelector( '.atwho-view li', { timeout: 6000 } ).catch( () => {} );
check( '@ suggests members', await d.locator( '.atwho-view li:visible' ).count() >= 1 );
await d.shot( 'mention', false );
await text.fill( `Lovely, @${ priya.user_nicename || priya.user_login }! What clay is it?` );
await Promise.all( [ d.waitForNavigation(), d.click( '#bbp_reply_submit' ) ] );
check( 'the reply shows', ( await d.locator( '.bopal-replies' ).innerText() ).includes( 'What clay is it?' ) );
await p.goto( s.url + '/community/' );
check( 'Priya has an unread notification', await p.locator( '.bopal-appbar__icon .bopal-appbar__badge' ).count() >= 1 );
await p.goto( s.url + `/members/${ priya.user_login }/notifications/` );
await p.waitForTimeout( 1500 );
await p.shot( 'notifications', true );
check( 'no broken pictures in it', await p.evaluate( () => [ ...document.images ].filter( ( i ) => i.complete && ! i.naturalWidth && i.getClientRects().length ).length ) === 0 );
const note = p.locator( '.bopal-inbox__item a', { hasText: 'mentioned you' } ); // Not the reply's: bbPress clears that one by itself.
check( 'it says who and what', /Dana/.test( await note.innerText().catch( () => '' ) ), await p.locator( '.bopal-board__main' ).innerText() );
await Promise.all( [ p.waitForNavigation(), note.click() ] );
check( 'it opens the post', p.url().startsWith( postUrl ), p.url() );
await p.goto( s.url + '/community/' );
check( 'and that clears the mention and the reply', await p.locator( '.bopal-appbar__icon .bopal-appbar__badge' ).count() === 0, await p.locator( '.bopal-appbar' ).innerText() );
await p.goto( postUrl );
await p.click( '.bopal-reply .bbp-reply-to-link' );
check( 'replying to a reply quotes it', ( await p.locator( '[data-bopal-quote]' ).innerText() ).includes( 'Dana Whitfield' ) );
await p.fill( '#bbp_reply_content', 'Buff stoneware from the co-op.' );
await Promise.all( [ p.waitForNavigation(), p.click( '#bbp_reply_submit' ) ] );
check( 'posting twice within ten seconds says why, and keeps the text', /too fast/.test( await p.locator( '.bbp-template-notice.error:visible' ).innerText().catch( () => '' ) ) && ( await p.inputValue( '#bbp_reply_content' ) ).includes( 'Buff stoneware' ) );
await p.waitForTimeout( 11000 );
await Promise.all( [ p.waitForNavigation(), p.click( '#bbp_reply_submit' ) ] );
check( 'it sits under the reply', await p.locator( '.bbp-threaded-replies .bopal-reply' ).count() === 1 );
await p.shot( 'post', true );
check( 'she can edit her own reply, not Dana’s', await p.locator( '.bopal-replies .bopal-more__menu a', { hasText: 'Edit' } ).count() === 1, await p.locator( '.bopal-replies .bopal-more__menu a', { hasText: 'Edit' } ).count() );

for ( const [ link, was, now ] of [ [ '.bopal-thread .subscription-toggle', 'Follow', 'Following' ], [ '.bopal-thread .favorite-toggle', 'Save', 'Saved' ] ] ) {
	const words = async () => ( await d.locator( '.bopal-thread__foot' ).locator( link.split( ' ' )[ 1 ] ).locator( 'xpath=..' ).textContent() ).replace( /\u00a0/g, ' ' ).trim();
	await d.goto( p.url().split( '#' )[ 0 ].replace( /\/page\/.*/, '/' ) ); if ( now === 'Saved' ) await d.locator( '.bopal-thread .bopal-more > summary' ).click();
	let first = await words(); if ( first === now ) { await Promise.all( [ d.waitForResponse( ( r ) => r.request().method() === 'POST' ), d.click( link ) ] ); await d.waitForTimeout( 300 ); first = await words(); }
	await Promise.all( [ d.waitForResponse( ( r ) => r.request().method() === 'POST' ), d.click( link ) ] ); await d.waitForTimeout( 300 );
	check( `${ was } turns into ${ now } without a reload`, first === was && await words() === now, [ first, await words() ] );
	await Promise.all( [ d.waitForResponse( ( r ) => r.request().method() === 'POST' ), d.click( link ) ] ); await d.waitForTimeout( 300 );
	check( `and back to ${ was }`, await words() === was, await words() );
}

section( 'Editing, feeds, pins, search' );
await p.locator( '.bopal-thread .bopal-more > summary' ).click();
await Promise.all( [ p.waitForNavigation(), p.locator( '.bopal-thread .bopal-more__menu a', { hasText: 'Edit' } ).click() ] );
await p.shot( 'edit-post', true );
await p.fill( '#bbp_topic_title', 'My first bowl off the wheel' );
await Promise.all( [ p.waitForNavigation(), p.click( '.bopal-sheet__post' ) ] );
check( 'an edited title is saved', await p.locator( '.bopal-thread__title' ).innerText() === 'My first bowl off the wheel', await p.locator( 'body' ).innerText() );
await d.goto( s.url + '/community/?show=following' );
check( 'Following has posts she replied to', await d.locator( '.bopal-post' ).count() === 1 );
await d.goto( s.url + '/community/?show=unanswered' );
check( 'Unanswered leaves it out', await d.locator( '.bopal-post' ).count() === 0 );
await d.goto( s.url + '/community/?spaces=1' );
await Promise.all( [ d.waitForResponse( ( r ) => r.url().includes( 'admin-ajax' ) ), d.locator( '.bopal-board__main .bopal-pin__button' ).nth( 3 ).click() ] );
await d.reload();
check( 'a pinned space stays pinned', await d.locator( '.bopal-board__main .bopal-pin__button' ).nth( 3 ).getAttribute( 'aria-pressed' ) === 'true' );
await d.shot( 'all-spaces', true );
await d.goto( s.url + '/community/' );
await d.fill( '#bopal-search', 'stoneware' );
await Promise.all( [ d.waitForNavigation(), d.press( '#bopal-search', 'Enter' ) ] );
check( 'search finds the reply', ( await d.locator( '.bopal-board__main' ).innerText() ).toLowerCase().includes( '1 result' ), await d.locator( '.bopal-board__main' ).innerText() );
await d.shot( 'search', true );

section( 'Profiles, members, messages' );
await d.goto( s.url + '/members/' );
check( 'the directory lists everyone', await d.locator( '.bopal-member' ).count() >= 5, await d.locator( '.bopal-member' ).count() );
await d.shot( 'members', true );
await d.goto( s.url + `/members/${ priya.user_login }/` );
check( 'her profile shows headline and counts', /Potter and teacher/.test( await d.locator( '.bopal-profile' ).innerText() ) && /1 post/.test( await d.locator( '.bopal-profile' ).innerText() ) );
check( 'her email address isn’t on it', ! ( await d.content() ).includes( 'priya@kilnmail.test' ) );
await d.shot( 'profile', true );
await d.locator( '.bp-navs a', { hasText: 'Posts' } ).first().click();
await d.waitForLoadState();
check( 'her posts', await d.locator( '.bopal-post' ).count() === 1, d.url() );
await Promise.all( [ d.waitForNavigation(), d.click( '.bopal-profile__actions .bopal-pill--primary' ) ] );
await d.waitForSelector( '#send-to-input', { timeout: 10000 } );
await d.waitForTimeout( 800 );
check( 'the message is addressed to her', ( await d.inputValue( '#send-to-input' ) ).includes( priya.user_login ), await d.inputValue( '#send-to-input' ) );
await d.fill( '#subject', 'Kiln share' );
await d.waitForTimeout( 1200 );
const frame = d.frameLocator( 'iframe[id^="message_content"]' ).locator( 'body' );
if ( await d.locator( 'iframe[id^="message_content"]' ).count() ) { await frame.click(); await d.keyboard.type( 'Want to split a kiln load next week?' ); } else { await d.fill( '#message_content', 'Want to split a kiln load next week?' ); }
await d.shot( 'message-compose', true );
await d.click( '#bp-messages-send' );
await d.waitForTimeout( 2500 );
await p.goto( s.url + `/members/${ priya.user_login }/messages/` );
await p.waitForTimeout( 2500 );
check( 'she gets it', ( await p.locator( 'body' ).innerText() ).includes( 'Kiln share' ), await p.locator( '.bopal-board__main' ).innerText() );
await p.shot( 'messages', true );
await p.goto( s.url + `/members/${ priya.user_login }/profile/edit/group/1/` );
await p.shot( 'edit-profile', true );
await p.fill( 'input[name="bopal_location"]', 'Leeds' );
await p.fill( 'input[name="bopal_website"]', 'https://priyapots.com' );
await p.fill( 'textarea[name="bopal_about"]', 'I teach evening classes & fire on Sundays. It’s a mess.' );
await Promise.all( [ p.waitForNavigation(), p.click( '.bopal-account-save__button' ) ] );
check( 'profile saved', ( await p.locator( '.bopal-account-screen' ).innerText() ).includes( 'Saved.' ) && await p.inputValue( 'textarea[name="bopal_about"]' ) === 'I teach evening classes & fire on Sundays. It’s a mess.', await p.inputValue( 'textarea[name="bopal_about"]' ) );
await p.fill( 'input[name="bopal_new_password"]', 'a-new-password-1' );
await p.fill( 'input[name="bopal_current_password"]', 'wrong' );
await Promise.all( [ p.waitForNavigation(), p.click( '.bopal-account-save__button' ) ] );
check( 'a new password needs the current one', ( await p.locator( '.bopal-account-screen' ).innerText() ).includes( 'didn’t match' ) );
const png = Buffer.from( s.eval( 'ob_start(); $i = imagecreatetruecolor( 600, 600 ); imagefill( $i, 0, 0, imagecolorallocate( $i, 180, 90, 50 ) ); imagepng( $i ); echo base64_encode( ob_get_clean() );' ), 'base64' );
await p.goto( s.url + `/members/${ priya.user_login }/profile/edit/group/1/` );
await p.setInputFiles( '.bopal-account-photo input[type="file"]', { name: 'me.png', mimeType: 'image/png', buffer: png } );
await p.waitForSelector( '.avatar-crop-submit', { timeout: 15000 } ).catch( () => {} );
await p.shot( 'photo-crop', true );
await Promise.all( [ p.waitForNavigation( { timeout: 15000 } ).catch( () => {} ), p.click( '.avatar-crop-submit' ).catch( () => {} ) ] );
await p.waitForTimeout( 1000 );
check( 'a photo can be uploaded and cropped', s.eval( `echo bp_get_user_has_avatar( ${ priya.ID } ) ? "yes" : "no";` ) === 'yes' );

section( 'Members stay out of wp-admin' );
await p.goto( s.url + '/wp-admin/' );
check( 'wp-admin leads back to the community', p.url() === s.url + '/community/', p.url() );
check( 'no toolbar', await p.locator( '#wpadminbar' ).count() === 0 );
await p.goto( s.url + '/' );
check( 'the home page leads to the feed', p.url() === s.url + '/community/' );
await p.click( '.bopal-account__button' );
await p.shot( 'account-menu', false );
check( 'account menu', ( await p.locator( '.bopal-account__menu' ).innerText() ).includes( 'Edit profile' ) );
await Promise.all( [ p.waitForNavigation(), p.click( '.bopal-account__item.is-signout' ) ] );
check( 'log out ends on the home page', p.url().replace( /\?.*/, '' ) === s.url + '/', p.url() );
await p.goto( postUrl );
await p.shot( 'login', true );
await p.fill( '#user_login', 'priya@kilnmail.test' );
await p.fill( '#user_pass', 'glaze-and-fire-9' );
await Promise.all( [ p.waitForNavigation(), p.click( '#wp-submit' ) ] );
check( 'logging in with email returns to the post', p.url() === postUrl, p.url() );

section( 'More visitor checks, now that there is something to leak' );
const users = await ( await guest.request.get( s.url + '/wp-json/wp/v2/users' ) ).json();
check( 'REST lists no members', Array.isArray( users ) && ! users.some( ( u ) => /priya|dana/i.test( u.name ) ), JSON.stringify( users ) );
for ( const path of [ '/author/' + priya.user_login + '/', '/?author=' + priya.ID ] ) {
	const r = await guest.request.get( s.url + path );
	check( path + ' is not found', r.status() === 404 && ! ( await r.text() ).includes( 'Priya' ), r.status() );
}
for ( const path of [ '/wp-json/wp/v2/search?search=bowl', '/?s=bowl', '/wp-sitemap.xml', '/wp-sitemap-users-1.xml', '/wp-json/buddypress/v1/members', '/wp-json/buddypress/v2/members', '/wp-json/buddypress/v2/activity', '/wp-json/wp/v2/topics', '/wp-json/wp/v2/topic', '/community/feed/', '/community/topics/feed/', '/feed/', '/activity/feed/', '/?post_type=reply&feed=rss2', '/wp-json/oembed/1.0/embed?url=' + encodeURIComponent( postUrl ), '/members/' + priya.user_login + '/activity/feed/' ] ) {
	const r = await guest.request.get( s.url + path );
	const body = ( await r.text() ).replace( /<input type="hidden" name="redirect_to"[^>]*>|redirect_to=[^"]*/g, '' ).replace( /\?s=bowl|search=bowl|“bowl”|"bowl"|&#8220;bowl&#8221;|value="bowl"/g, '' );
	check( path + ' leaks nothing', ! /off the wheel|stoneware|wobbles|Dana Whitfield|priya-raman/.test( body ), r.status() + ' ' + ( body.match( /.{80}(off the wheel|stoneware|wobbles|Dana Whitfield|priya-raman).{40}/s ) || [ '' ] )[ 0 ] );
}
for ( const [ n, page ] of Object.entries( { guest, p, d, bad, li, jp } ) ) { check( n + ': no JavaScript or server errors', page.errors.length === 0, page.errors.join( '\n' ) ); }
check( 'debug.log is empty', s.log() === '', s.log() );
await browser.close();
finish();
