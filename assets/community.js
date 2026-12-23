/**
 * Community board: the post and reply sheets, replying to a reply, drafts, the formatting toolbar, 👍, "…" menus, the
 * space switcher and pins, and the Edit profile screen.
 * Everything here enhances markup that already works without it (details/summary, plain forms and links).
 */
( function () {
	'use strict';

	var phone = window.matchMedia( '(max-width: 781px)' );

	/* ---------- Sheets ---------- */

	function parts( composer ) {
		var form = composer.querySelector( 'form.bopal-sheet' );
		return form && {
			form: form,
			title: form.querySelector( '.bopal-sheet__title' ),
			text: form.querySelector( '.bopal-sheet__text' ),
			space: form.querySelector( '#bbp_forum_id' ),
			post: form.querySelector( '.bopal-sheet__post' ),
			key: 'bopal-draft-' + form.getAttribute( 'data-bopal-draft' ),
		};
	}

	function filled( p ) {
		return ( p.title && p.title.value.trim() ) || p.text.value.trim();
	}

	// Post stays grey until the post has what it needs: a space (on the home feed), a title and text.
	function update( p ) {
		p.post.disabled = ! ( p.text.value.trim() && ( ! p.title || p.title.value.trim() ) && ( ! p.space || p.space.value && '0' !== p.space.value ) );
	}

	function save( p ) {
		try {
			if ( filled( p ) ) {
				localStorage.setItem( p.key, JSON.stringify( { title: p.title ? p.title.value : '', text: p.text.value } ) );
			} else {
				localStorage.removeItem( p.key );
			}
		} catch ( e ) {}
	}

	function restore( p ) {
		if ( filled( p ) ) {
			return;
		}
		try {
			var d = JSON.parse( localStorage.getItem( p.key ) || 'null' );
			if ( d ) {
				if ( p.title && ! p.title.value ) {
					p.title.value = d.title || '';
				}
				p.text.value = d.text || '';
			}
		} catch ( e ) {}
	}

	// On phones the sheet fills what the keyboard leaves of the screen, so the toolbar stays above the keyboard.
	function fit() {
		var open = document.querySelector( '.bopal-composer[open] .bopal-sheet' );
		var vv = window.visualViewport;
		if ( open && vv && phone.matches ) {
			open.style.height = vv.height + 'px';
			open.style.top = vv.offsetTop + 'px';
		} else if ( open ) {
			open.style.height = open.style.top = '';
		}
	}
	if ( window.visualViewport ) {
		window.visualViewport.addEventListener( 'resize', fit );
		window.visualViewport.addEventListener( 'scroll', fit );
	}

	function open( composer, focus ) {
		composer.open = true;
		var p = parts( composer );
		if ( p && focus !== false ) {
			( p.title && ! p.title.value ? p.title : p.text ).focus( { preventScroll: phone.matches } );
		}
	}

	function close( composer ) {
		composer.open = false;
	}

	document.querySelectorAll( '.bopal-composer' ).forEach( function ( composer ) {
		var p = parts( composer );
		if ( ! p ) {
			return;
		}
		restore( p );
		update( p );
		composer.addEventListener( 'toggle', function () {
			document.documentElement.classList.toggle( 'bopal-sheet-open', composer.open && phone.matches );
			fit();
			if ( composer.open ) {
				restore( p );
				update( p );
				if ( ! composer.contains( document.activeElement ) || document.activeElement.matches( 'summary' ) ) {
					( p.title && ! p.title.value ? p.title : p.text ).focus( { preventScroll: phone.matches } );
				}
			}
		} );
		// Opened by the server (?compose=1, a lesson, form errors).
		if ( composer.open ) {
			document.documentElement.classList.toggle( 'bopal-sheet-open', phone.matches );
			fit();
		}
		p.form.addEventListener( 'input', function () {
			update( p );
			save( p );
		} );
		p.form.addEventListener( 'change', function () {
			update( p );
		} );
		p.form.addEventListener( 'submit', function () {
			try {
				localStorage.removeItem( p.key );
			} catch ( e ) {}
			p.post.disabled = true; // No double posts.
			setTimeout( function () {
				p.post.disabled = false;
			}, 8000 );
		} );
		p.form.querySelector( '[data-bopal-close]' ).addEventListener( 'click', function () {
			if ( filled( p ) && ! window.confirm( p.form.getAttribute( 'data-bopal-discard' ) ) ) {
				return;
			}
			if ( p.title ) {
				p.title.value = '';
			}
			p.text.value = '';
			save( p );
			update( p );
			unquote( p.form );
			close( composer );
		} );
	} );

	document.addEventListener( 'keydown', function ( e ) {
		var composer = document.querySelector( '.bopal-composer[open]' );
		if ( 'Escape' === e.key && composer && phone.matches && ! document.querySelector( '.atwho-view[style*="block"]' ) ) {
			composer.querySelector( '[data-bopal-close]' ).click();
		}
	} );

	// The tab bar's +: open this page's composer; pages without one follow the link to the board home.
	document.addEventListener( 'click', function ( e ) {
		var plus = e.target.closest( '[data-bopal-compose]' );
		var composer = document.querySelector( '.bopal-composer:not(.bopal-composer--reply)' );
		if ( plus && composer ) {
			e.preventDefault();
			open( composer );
		}
	} );

	/* ---------- Replies ---------- */

	function unquote( form ) {
		var to = form.querySelector( '#bbp_reply_to' );
		var quote = form.querySelector( '[data-bopal-quote]' );
		if ( to ) {
			to.value = '0';
		}
		if ( quote ) {
			quote.hidden = true;
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var reply = document.querySelector( '.bopal-composer--reply' );
		var link = e.target.closest( '.bbp-reply-to-link, [data-bopal-reply]' );
		var un = e.target.closest( '[data-bopal-unquote]' );
		if ( un ) {
			unquote( un.closest( 'form' ) );
			return;
		}
		if ( ! link || ! reply ) {
			return;
		}
		e.preventDefault();
		var form = reply.querySelector( 'form' );
		var id = link.matches( '.bbp-reply-to-link' ) ? new URL( link.href, location.href ).searchParams.get( 'bbp_reply_to' ) : 0;
		var source = id && document.getElementById( 'post-' + id );
		if ( source ) {
			var who = source.querySelector( '.bopal-name' );
			var said = source.querySelector( '.bopal-reply__content' ).textContent.trim().replace( /\s+/g, ' ' );
			var quote = form.querySelector( '[data-bopal-quote]' );
			var text = form.querySelector( '[data-bopal-quote-text]' );
			text.textContent = '';
			text.append( ( form.getAttribute( 'data-bopal-replying' ) || 'Replying to' ) + ' ', Object.assign( document.createElement( 'strong' ), { textContent: who ? who.textContent : '' } ), ': “' + ( said.length > 110 ? said.slice( 0, 110 ) + '…' : said ) + '”' );
			form.querySelector( '#bbp_reply_to' ).value = id;
			quote.hidden = false;
		} else {
			unquote( form );
		}
		open( reply );
		if ( ! phone.matches ) {
			reply.scrollIntoView( { block: 'center', behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
		}
	} );

	/* ---------- Formatting toolbar ---------- */

	function insert( text, before, after, placeholder ) {
		var start = text.selectionStart;
		var end = text.selectionEnd;
		var chosen = text.value.slice( start, end ) || placeholder || '';
		text.setRangeText( before + chosen + after, start, end, 'end' );
		if ( ! text.value.slice( start, end ) && placeholder ) {
			text.setSelectionRange( start + before.length, start + before.length + chosen.length );
		}
		text.focus();
		text.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	document.querySelectorAll( '.bopal-sheet__tools' ).forEach( function ( tools ) {
		var text = tools.closest( 'form' ).querySelector( '.bopal-sheet__text' );
		tools.hidden = false;
		// Keep the keyboard up: don't let the button take focus from the text box.
		tools.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
		} );
		tools.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-bopal-tool]' );
			if ( ! b ) {
				return;
			}
			var tool = b.getAttribute( 'data-bopal-tool' );
			if ( 'mention' === tool ) {
				var c = text.selectionStart;
				var gap = c && ! /\s/.test( text.value[ c - 1 ] ) ? ' ' : '';
				insert( text, gap + '@', '', '' );
				text.dispatchEvent( new KeyboardEvent( 'keyup', { bubbles: true, key: '@' } ) );
			} else if ( 'bold' === tool ) {
				insert( text, '**', '**', tools.getAttribute( 'data-bold' ) || 'bold' );
			} else if ( 'link' === tool ) {
				// A plain address: the board turns it into a link when it shows the post.
				var url = window.prompt( tools.getAttribute( 'data-link' ) || 'Link address', 'https://' );
				if ( url && 'https://' !== url ) {
					var before = text.selectionStart && ! /\s/.test( text.value[ text.selectionStart - 1 ] ) ? ' ' : '';
					insert( text, before + url.trim() + ' ', '', '' );
				}
			} else if ( 'list' === tool ) {
				var at = text.selectionStart;
				insert( text, ( at && '\n' !== text.value[ at - 1 ] ? '\n' : '' ) + '• ', '', '' );
			}
		} );
	} );

	/* ---------- 👍 ---------- */

	document.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( '.bopal-like' );
		if ( ! form || ! window.fetch ) {
			return;
		}
		e.preventDefault();
		var button = form.querySelector( 'button' );
		var count = form.querySelector( '.bopal-like__count' );
		var was = 'true' === button.getAttribute( 'aria-pressed' );
		var n = parseInt( count.textContent, 10 ) || 0;
		function show( liked, total ) {
			button.setAttribute( 'aria-pressed', liked ? 'true' : 'false' );
			count.textContent = total ? String( total ) : '';
		}
		show( ! was, n + ( was ? -1 : 1 ) );
		fetch( form.getAttribute( 'data-ajax' ), { method: 'POST', body: new FormData( form ), credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( r ) {
				if ( ! r.success ) {
					throw new Error();
				}
				show( r.data.liked, r.data.count );
			} )
			.catch( function () {
				show( was, n );
			} );
	} );

	/* ---------- Space switcher and pins ---------- */

	var switcher = document.querySelector( '.bopal-switcher' );
	document.addEventListener( 'click', function ( e ) {
		var title = e.target.closest( '[data-bopal-spaces]' );
		if ( title && switcher && switcher.showModal ) {
			e.preventDefault();
			switcher.showModal();
			var current = switcher.querySelector( '[aria-current]' );
			if ( current ) {
				current.scrollIntoView( { block: 'center' } );
			}
		} else if ( e.target === switcher ) {
			switcher.close(); // A tap on the backdrop.
		}
	} );

	// Pins: a pinned space joins the front of the member's pills the next time a page loads.
	document.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( '.bopal-pin' );
		if ( ! form || ! window.fetch ) {
			return;
		}
		e.preventDefault();
		var forum = form.querySelector( '[name="forum"]' ).value;
		var was = 'true' === form.querySelector( 'button' ).getAttribute( 'aria-pressed' );
		function show( pinned ) {
			// The same space can be listed twice (the All spaces page and the switcher).
			document.querySelectorAll( '.bopal-pin [name="forum"][value="' + forum + '"]' ).forEach( function ( input ) {
				input.form.querySelector( 'button' ).setAttribute( 'aria-pressed', pinned ? 'true' : 'false' );
			} );
		}
		show( ! was );
		fetch( form.getAttribute( 'data-ajax' ), { method: 'POST', body: new FormData( form ), credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( r ) {
				if ( ! r.success ) {
					throw new Error();
				}
				show( r.data.pinned );
			} )
			.catch( function () {
				show( was );
			} );
	} );

	/* ---------- Edit profile ---------- */

	// The current password is asked for only once the email or password changes.
	var account = document.querySelector( '.bopal-account-form:not( .bopal-welcome__form )' );
	if ( account ) {
		var email = account.querySelector( '[name="bopal_email"]' );
		var fresh = account.querySelector( '[name="bopal_new_password"]' );
		var current = account.querySelector( '.bopal-field--current' );
		var check = function () {
			var needed = email.value.trim().toLowerCase() !== email.defaultValue.trim().toLowerCase() || '' !== fresh.value;
			current.classList.toggle( 'is-needed', needed );
			current.querySelector( 'input' ).required = needed;
		};
		account.classList.add( 'js-ready' );
		email.addEventListener( 'input', check );
		fresh.addEventListener( 'input', check );
	}

	/* ---------- Initials in BuddyPress's own lists ---------- */

	// Messages and @ suggestions show a member's photo as a plain image. Without a photo it fails to load (inc/profiles.php
	// asks Gravatar for that), and the initials used everywhere else take its place.
	var photos = '.bp-messages-content img.avatar, .atwho-view img';
	var showInitials = function ( img ) {
		if ( 0 === img.src.indexOf( 'data:' ) ) {
			return;
		}
		var name = img.parentElement.querySelector( '.user-name, strong, small' );
		var words = ( name ? name.textContent : img.alt ).trim().split( /[\s-]+/ ).slice( 0, 2 );
		var canvas = document.createElement( 'canvas' );
		canvas.width = canvas.height = 96;
		var draw = canvas.getContext( '2d' );
		var colors = getComputedStyle( document.documentElement );
		draw.fillStyle = colors.getPropertyValue( '--bopal-navy-3' ).trim();
		draw.fillRect( 0, 0, 96, 96 );
		draw.fillStyle = '#fff';
		draw.font = '700 38px "DM Sans", sans-serif';
		draw.textAlign = 'center';
		draw.textBaseline = 'middle';
		draw.fillText( words.map( function ( word ) {
			return Array.from( word )[ 0 ] || '';
		} ).join( '' ).toUpperCase(), 48, 51 );
		img.src = canvas.toDataURL();
	};
	document.addEventListener( 'error', function ( e ) {
		if ( e.target.matches && e.target.matches( photos ) ) {
			showInitials( e.target );
		}
	}, true );
	// This script is deferred, so on a slow connection some photos have already failed by now.
	document.querySelectorAll( photos ).forEach( function ( img ) {
		if ( img.complete && ! img.naturalWidth ) {
			showInitials( img );
		}
	} );

	/* ---------- "…" menus ---------- */

	document.addEventListener( 'click', function ( e ) {
		document.querySelectorAll( '.bopal-more[open]' ).forEach( function ( menu ) {
			if ( ! menu.contains( e.target ) ) {
				menu.open = false;
			}
		} );
	} );
}() );
