// Stage 5: Gravity Forms and User Registration uploaded by the owner, the Join form, one email, payments. Needs a site that passed 1 to 4.
import { launch, check, section, finish, site, open, login, here } from './lib.mjs';
import fs from 'node:fs';
const [ name, port ] = process.argv.slice( 2 );
const s = site( name, port );
const browser = await launch();
const admin = await open( browser );
await login( admin, s, 'admin', 'admin-pass-local' );
const screen = s.url + '/wp-admin/admin.php?page=buddy-ol-pal';
const tag = Date.now().toString( 36 ).slice( -4 );

await admin.goto( screen ); // Takes LifterLMS's one-time wizard redirect, which stage 4's command-line activation leaves behind.
section( 'Adding them' );
if ( ! fs.existsSync( s.dir + '/wp-content/plugins/gravityforms' ) ) {
	for ( const z of [ 'gravityforms', 'gravityformsuserregistration' ] ) {
		await admin.goto( s.url + '/wp-admin/plugin-install.php?tab=upload' );
		await admin.setInputFiles( '#pluginzip', `${ process.env.GF_ZIPS }/${ z }.zip` );
		await Promise.all( [ admin.waitForNavigation( { timeout: 60000 } ), admin.click( '#install-plugin-submit' ) ] );
		check( z + ' uploads', ( await admin.locator( '#wpbody-content' ).innerText() ).includes( 'successfully' ) );
	}
	await admin.goto( screen + '&tab=addons' );
	await admin.check( '#bopal-plugin-gravityforms' ); await admin.check( '#bopal-plugin-gravityformsuserregistration' );
	await admin.shot( 'addons' );
	await admin.click( 'text=Install the ticked ones' );
	await admin.waitForFunction( () => document.querySelector( '[data-plugin="gravityformsuserregistration"].is-active' ), null, { timeout: 60000 } ).catch( () => {} );
	await admin.waitForTimeout( 1500 );
}
check( 'both are active', s.eval( 'echo class_exists( "GFForms" ) && class_exists( "GF_User_Registration" ) ? 1 : 0;' ) === '1' );
s.eval( 'bopal_save_settings( array( "paid" => 1, "paid_label" => "Patron", "paid_price" => "$49 a year", "paid_period" => "year", "join" => "open", "form_id" => 0, "paid_memberships" => array() ) + bopal_setting() );' );
await admin.goto( screen + '&tab=joining' );
await Promise.all( [ admin.waitForNavigation( { timeout: 60000 } ), admin.click( 'text=Make a Join form' ) ] );
check( 'one click makes the form and uses it', ( await admin.locator( '.notice-success' ).innerText() ).includes( 'ready and in use' ) && s.eval( 'echo bopal_setting( "join" );' ) === 'form', await admin.locator( '.wrap' ).innerText() );
const form = +s.eval( 'echo bopal_setting( "form_id" );' );
check( 'it says payments are missing', ( await admin.locator( '.bopal-checks' ).innerText() ).includes( 'can’t take payments yet' ) );
await admin.shot( 'settings-form', true );
await admin.goto( s.url + '/wp-admin/admin.php?page=gf_edit_forms&id=' + form ); check( 'it opens in the form editor', await admin.locator( '#gform_fields .gfield' ).count() >= 5, admin.url() );

const join = async ( first, last, email, pw, plan ) => {
	const p = await open( browser );
	await p.goto( s.url + '/register/' + ( plan ? '?plan=paid' : '' ) );
	await p.fill( 'input[name="input_3.3"]', first ); await p.fill( 'input[name="input_3.6"]', last ); await p.fill( 'input[name="input_4"]', email ); await p.fill( 'input[name="input_5"]', pw );
	return p;
};
const submit = ( p ) => Promise.all( [ p.waitForNavigation().catch( () => {} ), p.click( '.gform_button' ) ] ).then( () => p.waitForTimeout( 1500 ) );
const mailTo = ( e ) => s.mails().filter( ( m ) => [].concat( m.to ).join().includes( e ) );
const link = ( m ) => ( m.message.match( /https?:\/\/[^\s"<>]+bopal_confirm=[^\s"<>]+/ ) || [] )[ 0 ]?.replace( /&amp;|&#038;/g, '&' );
const paid = ( e ) => s.eval( `$u = get_user_by( "email", "${ e }" ); echo $u && bopal_is_paid( $u->ID ) ? 1 : 0;` );
const until = ( e ) => +s.eval( `echo (int) get_user_meta( get_user_by( "email", "${ e }" )->ID, "bopal_plan_until", true );` );

section( 'Joining with the form' );
const e1 = `mona.${ tag }@kilnmail.test`;
const p = await join( 'Mona', 'Oyelaran', e1, 'slip-and-score-4' );
check( 'no plan is offered that can’t be paid', await p.locator( '.bopal-join-plan' ).count() === 0 );
check( 'free courses are offered', ( await p.locator( '.bopal-join-courses' ).innerText().catch( () => '' ) ).includes( 'Throwing' ) && ! ( await p.locator( '.bopal-join-courses' ).innerText().catch( () => '' ) ).includes( 'Glaze chemistry' ), await p.locator( '.bopal-join' ).innerText() );
await p.check( '.bopal-join-courses input >> nth=0' );
await p.shot( 'gf-join', true );
await submit( p );
check( 'says to check email', ( await p.locator( '.bopal-join' ).innerText() ).includes( 'Check your email' ), await p.locator( '.bopal-join' ).innerText() );
await p.shot( 'gf-check', true );
check( 'one email, ours', mailTo( e1 ).length === 1 && mailTo( e1 )[ 0 ].subject === 'Confirm your email for The Kiln', JSON.stringify( mailTo( e1 ).map( ( m ) => m.subject ) ) );
check( 'no account yet', s.eval( `echo email_exists( "${ e1 }" ) ? 1 : 0;` ) === '0' );
await p.setContent( mailTo( e1 )[ 0 ].message ); await p.shot( 'gf-email' );
const l = link( mailTo( e1 )[ 0 ] );
await p.goto( l ); check( 'the link shows the button', await p.locator( '#activation-form button' ).count() === 1, p.url() );
await Promise.all( [ p.waitForNavigation(), p.click( '#activation-form button' ) ] );
check( 'signed in on the welcome step, course ready', p.url().includes( 'welcome=1' ) && ( await p.locator( '.bopal-welcome' ).innerText() ).includes( 'is ready' ), p.url() );
await p.shot( 'gf-welcome', true );
const u = JSON.parse( s.wp( 'user', 'get', e1, '--format=json' ) );
check( 'username from the name', /^mona-oyelaran(-\d+)?$/.test( u.user_login ), u.user_login );
check( 'display name', u.display_name === 'Mona Oyelaran', u.display_name );
check( 'still one email', mailTo( e1 ).length === 1, JSON.stringify( mailTo( e1 ).map( ( m ) => m.subject ) ) );
await Promise.all( [ p.waitForNavigation(), p.click( '.bopal-account-save__button' ) ] );
check( 'goes on to the lesson', p.url().includes( '/lesson/' ), p.url() );
await p.goto( s.url + '/community/' ); check( 'and can use the community', await p.locator( '.bopal-board--home' ).count() === 1, p.url() );
const again = await open( browser ); await again.goto( l ); check( 'a used link asks to log in', again.url().includes( 'wp-login.php' ), again.url() );
const dup = await join( 'Mona', 'Two', e1, 'slip-and-score-4' ); await submit( dup );
check( 'a taken email points to Log in', ( await dup.locator( '.bopal-join' ).innerText() ).includes( 'already have an account' ), await dup.locator( '.bopal-join' ).innerText() ); await dup.shot( 'gf-dup', true );
const short = await join( 'Shorty', 'Pw', `short.${ tag }@kilnmail.test`, 'abc' ); await submit( short );
check( 'a short password is refused', ( await short.locator( '.bopal-join' ).innerText() ).includes( 'at least 8' ) );
await p.goto( s.url + '/register/' ); check( 'members aren’t shown the form while nothing is sold', p.url().includes( '/community/' ), p.url() );

section( 'Paying' );
fs.copyFileSync( here + 'testpay.php', s.dir + '/wp-content/mu-plugins/testpay.php' );
s.eval( 'echo 1;' );
const feed = s.eval( `echo wp_json_encode( GFAPI::add_feed( ${ form }, array( "feedName" => "Pay", "transactionType" => "product", "paymentAmount" => "form_total", "feed_condition_conditional_logic" => "1", "feed_condition_conditional_logic_object" => array( "conditionalLogic" => array( "actionType" => "show", "logicType" => "all", "rules" => array( array( "fieldId" => "1", "operator" => "is", "value" => "paid" ) ) ) ) ), "testpay" ) );` );
await admin.goto( screen + '&tab=joining' ); check( 'the settings screen sees it', ( await admin.locator( '.bopal-checks' ).innerText() ).includes( 'takes payments' ), feed + await admin.locator( '.bopal-checks' ).innerText() );
const e2 = `kofi.${ tag }@kilnmail.test`;
const k = await join( 'Kofi', 'Mensah', e2, 'slip-and-score-4', true );
check( 'the plan is offered, preselected from the link', await k.locator( '.bopal-join-plan input[value="paid"]' ).isChecked() );
await k.shot( 'gf-join-paid', true );
check( 'the price is right', ( await k.locator( 'input.ginput_product_price' ).first().inputValue().catch( () => '' ) ).includes( '49' ), await k.locator( '.bopal-join' ).innerText() );
await submit( k ); check( 'pays, then checks email', ( await k.locator( '.bopal-join' ).innerText() ).includes( 'Check your email' ), await k.locator( '.bopal-join' ).innerText() );
await k.goto( link( mailTo( e2 )[ 0 ] ) ); await Promise.all( [ k.waitForNavigation(), k.click( '#activation-form button' ) ] );
check( 'has the paid level from the start', paid( e2 ) === '1' ); const y = until( e2 ) - Date.now() / 1000; check( 'for a year', y > 364 * 86400 && y < 367 * 86400, y / 86400 );
const e3 = `free.${ tag }@kilnmail.test`; const f = await join( 'Freya', 'Lund', e3, 'slip-and-score-4' ); await submit( f ); await f.goto( link( mailTo( e3 )[ 0 ] ) ); await Promise.all( [ f.waitForNavigation(), f.click( '#activation-form button' ) ] );
check( 'someone who picks free isn’t', paid( e3 ) === '0' );
const pay = ( code, email ) => s.eval( `$u = get_user_by( "email", "${ email }" ); $a = BopalTestPay::get_instance(); $e = array_values( array_filter( GFAPI::get_entries( ${ form } ), fn( $e ) => rgar( $e, "4" ) === "${ email }" || (int) $e["created_by"] === $u->ID ) )[0]; ${ code } echo 1;` );
section( 'Upgrading later' );
await f.goto( s.url + '/community/library/' ); await f.shot( 'library-upgrade', true );
const up = await f.locator( '.bopal-library-upgrade a' ).getAttribute( 'href' ).catch( () => '' ); check( 'the Library offers it', ( up || '' ).includes( 'plan=paid' ), up );
await f.goto( s.url + '/register/?plan=paid' ); await f.shot( 'gf-upgrade', true );
check( 'asks for no account details', await f.locator( 'input[name="input_4"]' ).count() === 0 && await f.locator( '.bopal-join-plan' ).count() === 1, await f.locator( '.bopal-join' ).innerText() );
const users = s.wp( 'user', 'list', '--format=count' );
await submit( f ); check( 'and it’s done', ( await f.locator( '.bopal-join' ).innerText() ).includes( 'All set' ) && paid( e3 ) === '1', await f.locator( '.bopal-join' ).innerText() );
check( 'without a second account or email', s.wp( 'user', 'list', '--format=count' ) === users && mailTo( e3 ).length === 1, JSON.stringify( mailTo( e3 ).map( ( m ) => m.subject ) ) );

section( 'What happens to the money afterwards' );
pay( '$a->refund_payment( $e, array( "amount" => 10, "transaction_id" => "r1" ) );', e2 ); check( 'a partial refund keeps the level', paid( e2 ) === '1' );
pay( '$a->refund_payment( $e, array( "amount" => 49, "transaction_id" => "r2" ) );', e2 ); check( 'a full refund ends it', paid( e2 ) === '0' );
const reset = '$e["payment_status"] = ""; $e["transaction_type"] = ""; GFAPI::update_entry( $e ); foreach ( array( "bopal_partly_refunded", "bopal_paid_until" ) as $m ) { gform_delete_meta( $e["id"], $m ); } $e = GFAPI::get_entry( $e["id"] );';
pay( reset + '$a->start_subscription( $e, array( "subscription_id" => "sub1", "amount" => 49 ) );', e2 ); check( 'a subscription starts it, without an end', paid( e2 ) === '1' && until( e2 ) === 0 );
pay( '$a->fail_subscription_payment( $e, array( "subscription_id" => "sub1", "amount" => 49 ) );', e2 ); check( 'a failed renewal keeps it while the bank retries', paid( e2 ) === '1' );
pay( '$a->add_subscription_payment( $e, array( "subscription_id" => "sub1", "transaction_id" => "t9", "amount" => 49 ) );', e2 ); check( 'a renewal keeps it', paid( e2 ) === '1' );
pay( '$a->cancel_subscription( $e, array() );', e2 ); check( 'cancelling keeps the time already paid for', paid( e2 ) === '1' && until( e2 ) > Date.now() / 1000 + 300 * 86400, until( e2 ) );
pay( '$a->refund_payment( $e, array( "amount" => 49, "transaction_id" => "r3" ) );', e2 ); check( 'a refund after cancelling ends it', paid( e2 ) === '0' );
pay( reset + '$a->start_subscription( $e, array( "subscription_id" => "sub2", "amount" => 49 ) );', e2 ); pay( '$a->expire_subscription( $e, array( "subscription_id" => "sub2" ) );', e2 ); check( 'an expired subscription ends it', paid( e2 ) === '0' );
pay( reset + 'GFAPI::update_entry_property( $e["id"], "payment_status", "" ); $e = GFAPI::get_entry( $e["id"] ); $a->complete_payment( $e, array( "transaction_id" => "old", "amount" => 49, "payment_date" => gmdate( "Y-m-d H:i:s", time() - 400 * DAY_IN_SECONDS ) ) );', e2 ); check( 'a one-time payment from over a year ago has run out', paid( e2 ) === '0' );
const hand = s.eval( `$u = get_user_by( "email", "${ e1 }" ); bopal_set_plan( $u->ID, "paid" ); bopal_join_sync_plan( $u->ID ); echo bopal_is_paid( $u->ID ) ? 1 : 0;` ); check( 'a level given by hand isn’t taken away', hand === '1' );

section( 'Other forms and going back' );
const other = s.eval( 'echo GFAPI::add_form( array( "title" => "Contact", "fields" => array( array( "id" => 1, "type" => "email", "label" => "Email" ) ) ) );' );
const o = s.eval( `$r = GFAPI::submit_form( ${ other }, array( "input_1" => "${ e1 }" ) ); echo $r["is_valid"] ? 1 : 0;` ); check( 'other forms aren’t touched', o === '1' );
s.wp( 'plugin', 'deactivate', 'gravityformsuserregistration' );
const back = await open( browser ); await back.goto( s.url + '/register/' ); await back.shot( 'gf-off', true );
check( 'without the add-on the Join page says joining is paused', ( await back.locator( '.bopal-join' ).innerText() ).includes( 'Joining is paused' ), await back.locator( 'body' ).innerText() );
s.wp( 'plugin', 'activate', 'gravityformsuserregistration' );
s.eval( `GFAPI::update_form_property( ${ form }, "is_trash", 1 );` );
await back.goto( s.url + '/register/' ); await admin.goto( screen ); check( 'and the owner is told why', ( await admin.locator( '.notice-error' ).innerText().catch( () => '' ) ).includes( 'Nobody can join' ) ); check( 'same with the form in the trash', ( await back.locator( '.bopal-join' ).innerText() ).includes( 'Joining is paused' ), await back.locator( 'body' ).innerText() );
s.eval( `GFAPI::update_form_property( ${ form }, "is_trash", 0 );` );
for ( const [ n, page ] of Object.entries( { admin, p, k, f, dup, back } ) ) { check( n + ': no JavaScript or server errors', page.errors.length === 0, page.errors.join( '\n' ) ); }
const log = s.log().split( '\n' ).filter( ( l ) => l && ! /Cron reschedule event error for hook: (llms_|action_scheduler)/.test( l ) && ! /<code>(gravityforms|lifterlms)<\/code> domain was triggered too early/.test( l ) /* the add-on's own cron, on its first activation; the same without our plugin */ && ! /basename\(\).*gravityforms\/common\.php on line 4268/.test( l ) /* only from wp eval, which has no address: GFCommon::is_preview() */ ).join( '\n' ); check( 'debug.log is empty', log === '', log );
await browser.close();
finish();
