/* The account menu block in the editor (inc/accounts.php): the menu as the server prints it. */
( function ( wp ) {
	var el = wp.element.createElement;
	var render = wp.serverSideRender;

	wp.blocks.registerBlockType( 'bopal/account-menu', {
		edit: function () {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el( wp.components.Disabled, null, el( render.ServerSideRender || render.default || render, { block: 'bopal/account-menu' } ) )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
