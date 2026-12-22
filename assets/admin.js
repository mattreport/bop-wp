/* Community in wp-admin: installs plugins one by one, the logo and color pickers, and the live preview. */
( function ( $ ) {
	'use strict';
	var t = window.bopalAdmin;

	/* ---------- Installing ---------- */

	document.querySelectorAll( '[data-bopal-install]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			var rows = Array.prototype.filter.call( form.querySelectorAll( '.bopal-plugin' ), function ( row ) {
				var box = row.querySelector( 'input[type="checkbox"]' );
				return box && box.checked;
			} );
			e.preventDefault();
			var button = form.querySelector( 'button[type="submit"]' );
			button.disabled = true;

			// One after the other: two installs at once would trip over WordPress's upgrade folder.
			( function next() {
				var row = rows.shift();
				if ( ! row ) {
					window.location.href = t.next;
					return;
				}
				var state = row.querySelector( '.bopal-plugin__state' );
				state.textContent = row.classList.contains( 'is-inactive' ) ? t.activating : t.working;
				row.classList.add( 'is-busy' );
				var data = new FormData();
				data.append( 'action', 'bopal_install' );
				data.append( '_ajax_nonce', t.nonce );
				data.append( 'plugin', row.getAttribute( 'data-plugin' ) );
				fetch( t.ajax, { method: 'POST', body: data, credentials: 'same-origin' } )
					.then( function ( r ) {
						return r.json();
					} )
					.then( function ( r ) {
						row.classList.remove( 'is-busy' );
						if ( ! r.success ) {
							throw new Error( r.data && r.data.message ? r.data.message : t.failed );
						}
						row.classList.remove( 'is-missing', 'is-inactive', 'is-outdated', 'is-failed' );
						row.classList.add( 'is-active' );
						state.textContent = t.done;
						next();
					} )
					.catch( function ( error ) {
						row.classList.remove( 'is-busy' );
						row.classList.add( 'is-failed' );
						state.textContent = error instanceof SyntaxError || error instanceof TypeError ? t.failed : error.message;
						button.disabled = false;
					} );
			}() );
		} );
	} );

	/* ---------- Look ---------- */

	var preview = document.querySelector( '.bopal-preview' );
	$( '[data-bopal-color]' ).each( function () {
		var key = this.getAttribute( 'data-bopal-color' );
		$( this ).wpColorPicker( {
			change: function ( e, ui ) {
				preview.style.setProperty( '--' + key, ui.color.toString() );
			},
		} );
	} );
	var name = document.getElementById( 'bopal-name' );
	if ( name && preview ) {
		name.addEventListener( 'input', function () {
			preview.querySelector( '[data-bopal-preview-name]' ).textContent = name.value;
		} );
	}

	var logo = document.querySelector( '[data-bopal-logo]' );
	if ( logo ) {
		var shown = document.querySelector( '[data-bopal-logo-preview]' );
		var remove = document.querySelector( '[data-bopal-logo-remove]' );
		var frame;
		document.querySelector( '[data-bopal-logo-choose]' ).addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = window.wp.media( { title: t.choose, library: { type: 'image' }, multiple: false } );
				frame.on( 'select', function () {
					var image = frame.state().get( 'selection' ).first().toJSON();
					logo.value = image.id;
					shown.textContent = '';
					shown.appendChild( Object.assign( new Image(), { src: ( image.sizes && image.sizes.thumbnail || image ).url, alt: '' } ) );
					remove.hidden = false;
				} );
			}
			frame.open();
		} );
		remove.addEventListener( 'click', function () {
			logo.value = '0';
			shown.textContent = '';
			remove.hidden = true;
		} );
	}

	/* ---------- Paid level: its fields show while it's on ---------- */

	var paid = document.querySelector( 'input[type="checkbox"][name="bopal_settings[paid]"]' );
	if ( paid ) {
		var toggle = function () {
			document.querySelectorAll( '[data-bopal-paid]' ).forEach( function ( row ) {
				row.hidden = ! paid.checked;
			} );
		};
		paid.addEventListener( 'change', toggle );
		toggle();
	}
}( window.jQuery ) );
