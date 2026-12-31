/**
 * Lets an author state how AI was used in a post.
 */
( function ( wp ) {
	'use strict';

	const { createElement: el } = wp.element;
	const { SelectControl } = wp.components;
	const { useDispatch, useSelect } = wp.data;
	const { __ } = wp.i18n;
	// Moved from wp.editPost to wp.editor in WordPress 6.6.
	const { PluginDocumentSettingPanel } = wp.editor.PluginDocumentSettingPanel ? wp.editor : wp.editPost;

	function Panel() {
		const meta = useSelect( ( select ) => select( 'core/editor' ).getEditedPostAttribute( 'meta' ), [] );
		const { editPost } = useDispatch( 'core/editor' );
		if ( ! meta ) {
			return null;
		}
		return el(
			PluginDocumentSettingPanel,
			{ name: 'kobi-ai', title: __( 'Kobi AI', 'kobi-ai' ) },
			el( SelectControl, {
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
				label: __( 'AI use in this post', 'kobi-ai' ),
				help: __( 'Readers see this in the Kobi reading pill.', 'kobi-ai' ),
				value: meta._kobi_ai_use || '',
				options: [
					{ value: '', label: __( 'Not stated', 'kobi-ai' ) },
					{ value: 'none', label: __( 'None', 'kobi-ai' ) },
					{ value: 'assisted', label: __( 'Assisted', 'kobi-ai' ) },
					{ value: 'generated', label: __( 'Written by AI', 'kobi-ai' ) },
				],
				onChange: ( value ) => editPost( { meta: { _kobi_ai_use: value } } ),
			} )
		);
	}

	wp.plugins.registerPlugin( 'kobi-ai', { render: Panel, icon: null } );
} )( window.wp );
