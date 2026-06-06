( function ( blocks, element, blockEditor ) {
	var el = element.createElement;
	var useBlockProps = blockEditor.useBlockProps;

	blocks.registerBlockType( 'pls/vertical-sidebar', {
		edit: function () {
			return el(
				'div',
				useBlockProps( { className: 'pls-vsm-block-placeholder' } ),
				el(
					'p',
					{ style: { padding: '12px', border: '1px dashed #999', borderRadius: '6px', margin: 0 } },
					'PLS Vertical Sidebar Menu — renders on the front end.'
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor );
