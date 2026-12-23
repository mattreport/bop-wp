// Shared by the test stages. See README.md.
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import { chromium } from 'playwright';

const temp = process.env.BOPAL_TESTS || os.tmpdir() + '/bopal-tests';
export const here = new URL( '.', import.meta.url ).pathname;
export const shots = temp + '/shots/';
fs.mkdirSync( shots, { recursive: true } );
export const launch = () => chromium.launch( { executablePath: process.env.CHROME || undefined } );

let failed = 0, passed = 0;
export function check( name, ok, extra = '' ) {
	ok ? passed++ : failed++;
	console.log( ( ok ? '  ok   ' : '  FAIL ' ) + name + ( ok ? '' : '  → ' + String( extra ).slice( 0, 400 ) ) );
	return ok;
}
export function section( name ) { console.log( '\n' + name ); }
export function finish() { console.log( `\n${ passed } passed, ${ failed } failed` ); process.exitCode = failed ? 1 : 0; }

export function site( name, port ) {
	const dir = temp + '/' + name;
	const url = 'http://localhost:' + port;
	return {
		dir, url,
		wp: ( ...args ) => execFileSync( 'wp', args, { cwd: dir, encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'pipe' ] } ).trim(),
		eval: ( code ) => execFileSync( 'wp', [ 'eval', code, '--user=admin' ], { cwd: dir, encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'pipe' ] } ).trim(),
		mails: () => fs.existsSync( dir + '/wp-content/mail.log' ) ? fs.readFileSync( dir + '/wp-content/mail.log', 'utf8' ).trim().split( '\n' ).filter( Boolean ).map( ( l ) => JSON.parse( l ) ) : [],
		// BuddyPress gives a text column a default value. MySQL refuses it and MariaDB doesn't; the table works either way.
		log: () => fs.existsSync( dir + '/wp-content/debug.log' ) ? fs.readFileSync( dir + '/wp-content/debug.log', 'utf8' ).replace( /^.*ALTER TABLE \w+bp_invitations ALTER COLUMN `content` SET DEFAULT ''.*\n?/gm, '' ) : '',
	};
}

export async function open( browser, options = {} ) {
	const context = await browser.newContext( { viewport: { width: 1360, height: 900 }, deviceScaleFactor: 2, ...options } );
	const page = await context.newPage();
	page.setDefaultNavigationTimeout( 90000 );
	page.errors = [];
	page.on( 'pageerror', ( e ) => ! /reading 'serialize'|ViewTransition opt-in/.test( e.message ) && page.errors.push( /* user-profile.js, WordPress's own, when a page is left early */  page.url() + ' ' + e.message ) );
	page.on( 'console', ( m ) => m.type() === 'error' && ! /reading 'serialize'|unload is not allowed|favicon|gravatar|Failed to load resource/.test( m.text() ) && page.errors.push( page.url() + ' ' + m.text() ) );
	page.on( 'response', ( r ) => r.status() >= 500 && page.errors.push( r.status() + ' ' + r.url() ) );
	page.shot = async ( name, full = false ) => page.screenshot( { path: shots + name + '.png', fullPage: full } );
	return page;
}

export async function login( page, s, user, pass, to = '' ) {
	await page.goto( s.url + '/wp-login.php' + ( to ? '?redirect_to=' + encodeURIComponent( to ) : '' ) );
	await page.waitForTimeout( 500 ); // WordPress moves the cursor to the username 200 ms after loading; typing earlier ends up in the wrong field.
	await page.fill( '#user_login', user );
	await page.fill( '#user_pass', pass );
	await Promise.all( [ page.waitForNavigation(), page.click( '#wp-submit' ) ] );
}
