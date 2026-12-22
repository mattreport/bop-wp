/* "Who can see this?" in the post and page sidebar (inc/library.php). Saves with the post. */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var c = wp.components;

	function Panel() {
		var meta = wp.data.useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' );
		}, [] );
		var edit = wp.data.useDispatch( 'core/editor' ).editPost;
		if ( ! meta || undefined === meta._bopal_access ) {
			return null;
		}
		function set( key ) {
			return function ( value ) {
				var change = {};
				change[ key ] = value;
				edit( { meta: change } );
			};
		}
		var paid = ( window.bopalLibrary || {} ).paid;
		var levels = [
			{ value: '', label: __( 'Everyone', 'buddy-ol-pal' ) },
			{ value: 'free', label: __( 'Members (any account)', 'buddy-ol-pal' ) }
		];
		if ( paid || 'paid' === meta._bopal_access ) {
			levels.push( { value: 'paid', /* translators: %s: name of the paid level */ label: wp.i18n.sprintf( __( '%s members only', 'buddy-ol-pal' ), paid || __( 'Paid', 'buddy-ol-pal' ) ) } );
		}
		return el(
			wp.editor.PluginDocumentSettingPanel,
			{ name: 'bopal-access', title: __( 'Who can see this?', 'buddy-ol-pal' ) },
			el( c.RadioControl, {
				label: __( 'Who can see this?', 'buddy-ol-pal' ),
				hideLabelFromVision: true,
				selected: meta._bopal_access,
				options: levels,
				onChange: set( '_bopal_access' )
			} ),
			meta._bopal_access && el( 'div', { style: { marginTop: '16px' } }, el( c.SelectControl, {
				label: __( 'Show in the Library as', 'buddy-ol-pal' ),
				value: meta._bopal_library_type || 'article',
				options: [
					{ value: 'article', label: __( 'Article', 'buddy-ol-pal' ) },
					{ value: 'recording', label: __( 'Recording', 'buddy-ol-pal' ) },
					{ value: 'download', label: __( 'Download', 'buddy-ol-pal' ) }
				],
				onChange: set( '_bopal_library_type' ),
				__nextHasNoMarginBottom: true
			} ) ),
			meta._bopal_access && el( 'p', { style: { color: '#56657a', fontSize: '12px', margin: '12px 0 0' } },
				__( 'The title, featured image and excerpt stay public, so write an excerpt that sells it. Uploaded files can still be opened by anyone with their direct link.', 'buddy-ol-pal' )
			)
		);
	}

	wp.plugins.registerPlugin( 'bopal-library', { render: Panel } );
} )( window.wp );
