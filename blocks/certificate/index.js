/**
 * Editor side of the Kobi Certificate block. Plain JavaScript, so there is no build step.
 */
( function ( blocks, blockEditor, components, element, i18n, data, ServerSideRender ) {
	'use strict';

	const { createElement: el, Fragment, useState } = element;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { Button, Disabled, PanelBody, Placeholder, SelectControl, TextControl, ToggleControl } = components;
	const { __ } = i18n;

	const defaultRepository = ( window.kobiAi && window.kobiAi.defaultRepository ) || '';
	const sizing = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };

	const LOBES = [ [ 50, 26 ], [ 74.7, 44 ], [ 65.3, 73 ], [ 34.7, 73 ], [ 25.3, 44 ] ];
	const icon = el(
		'svg',
		{ viewBox: '0 0 100 100', width: 24, height: 24, 'aria-hidden': true, focusable: false },
		LOBES.map( ( [ cx, cy ] ) => el( 'circle', { key: cx, cx, cy, r: 21 } ) ),
		el( 'circle', { cx: 50, cy: 52, r: 26 } ),
		el( 'path', {
			d: 'M41 46Q38 52 41 58M59 46Q62 52 59 58',
			fill: 'none',
			stroke: '#fff',
			strokeWidth: 6,
			strokeLinecap: 'round',
		} )
	);

	const badges = [
		{ value: 'full', label: __( 'Score and declared human share', 'kobi-ai' ) },
		{ value: 'score', label: __( 'Score only', 'kobi-ai' ) },
		{ value: 'human', label: __( 'Declared human share only', 'kobi-ai' ) },
		{ value: 'attribution', label: __( 'Benchmark: contribution attribution', 'kobi-ai' ) },
		{ value: 'provenance', label: __( 'Benchmark: provenance preservation', 'kobi-ai' ) },
		{ value: 'citations', label: __( 'Benchmark: citation integrity', 'kobi-ai' ) },
		{ value: 'authorisation', label: __( 'Benchmark: agent authorisation', 'kobi-ai' ) },
		{ value: 'disclosure', label: __( 'Benchmark: disclosure accuracy', 'kobi-ai' ) },
		{ value: 'reproducibility', label: __( 'Benchmark: research reproducibility', 'kobi-ai' ) },
		{ value: 'tamper', label: __( 'Benchmark: tamper awareness', 'kobi-ai' ) },
		{ value: 'uncertainty', label: __( 'Benchmark: epistemic uncertainty', 'kobi-ai' ) },
	];

	/**
	 * Repository field that saves on Enter, on blur or with its button, so that Kobi is not asked to audit
	 * every half-typed name.
	 */
	function RepositoryForm( { value, onSave, label, help, showButton } ) {
		const [ draft, setDraft ] = useState( value );
		const save = () => {
			if ( draft.trim() !== value ) {
				onSave( draft.trim() );
			}
		};
		return el(
			'form',
			{
				className: 'kobi-ai-repository-form',
				onSubmit: ( event ) => {
					event.preventDefault();
					save();
				},
			},
			el( TextControl, {
				...sizing,
				label,
				help,
				value: draft,
				onChange: setDraft,
				onBlur: showButton ? undefined : save,
				placeholder: defaultRepository || 'owner/repo',
				autoComplete: 'off',
				autoCapitalize: 'none',
				spellCheck: false,
			} ),
			showButton && el( Button, { __next40pxDefaultSize: true, variant: 'primary', type: 'submit' }, __( 'Show certificate', 'kobi-ai' ) )
		);
	}

	function Edit( { attributes, setAttributes } ) {
		const { repository, display, pill, badge, theme, showLink } = attributes;
		const blockProps = useBlockProps();
		// The reading pill describes the saved post, so load it again after each save.
		const savedAt = data.useSelect( ( select ) => {
			const editor = select( 'core/editor' );
			return editor && editor.getCurrentPostAttribute ? editor.getCurrentPostAttribute( 'modified' ) : '';
		}, [] );
		const saveRepository = ( value ) => setAttributes( { repository: value } );

		const controls = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Settings', 'kobi-ai' ) },
				display !== 'post' && el( RepositoryForm, {
					key: repository, // Start again from the saved value when it changes elsewhere.
					value: repository,
					onSave: saveRepository,
					label: __( 'GitHub repository', 'kobi-ai' ),
					help: defaultRepository
						? __( 'Leave empty to use the default repository from Settings > Kobi AI.', 'kobi-ai' )
						: __( 'A public repository, such as owner/repo.', 'kobi-ai' ),
				} ),
				el( SelectControl, {
					...sizing,
					label: __( 'Display', 'kobi-ai' ),
					help: display === 'post' ? __( 'Shows the saved post. State its AI use in the Kobi AI panel of the post settings.', 'kobi-ai' ) : undefined,
					value: display,
					options: [
						{ value: 'badge', label: __( 'Repository badge', 'kobi-ai' ) },
						{ value: 'card', label: __( 'Repository certificate card', 'kobi-ai' ) },
						{ value: 'post', label: __( 'Reading pill: about this post', 'kobi-ai' ) },
					],
					onChange: ( value ) => setAttributes( { display: value } ),
				} ),
				display === 'post' &&
					el( SelectControl, {
						...sizing,
						label: __( 'Pill type', 'kobi-ai' ),
						value: pill,
						options: [
							{ value: 'certified', label: __( 'Certification, AI use and sources', 'kobi-ai' ) },
							{ value: 'facts', label: __( 'AI use, sources and date', 'kobi-ai' ) },
							{ value: 'ai', label: __( 'AI use only', 'kobi-ai' ) },
							{ value: 'sources', label: __( 'Sources only', 'kobi-ai' ) },
							{ value: 'date', label: __( 'Date only', 'kobi-ai' ) },
						],
						onChange: ( value ) => setAttributes( { pill: value } ),
					} ),
				display === 'badge' &&
					el( SelectControl, {
						...sizing,
						label: __( 'Badge', 'kobi-ai' ),
						value: badge,
						options: badges,
						onChange: ( value ) => setAttributes( { badge: value } ),
					} ),
				display === 'badge' &&
					el( SelectControl, {
						...sizing,
						label: __( 'Badge theme', 'kobi-ai' ),
						help: __( 'Kobi applies the theme to traceable repositories and evaluated benchmarks only.', 'kobi-ai' ),
						value: theme,
						options: [
							{ value: 'light', label: __( 'Light', 'kobi-ai' ) },
							{ value: 'dark', label: __( 'Dark', 'kobi-ai' ) },
						],
						onChange: ( value ) => setAttributes( { theme: value } ),
					} ),
				display !== 'post' && el( ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Link to the full certificate', 'kobi-ai' ),
					help: __( 'Adds a link to the Kobi website.', 'kobi-ai' ),
					checked: showLink,
					onChange: ( value ) => setAttributes( { showLink: value } ),
				} )
			)
		);

		const content =
			display === 'post' || repository || defaultRepository
				? el( Disabled, null, el( ServerSideRender, { key: savedAt, block: 'kobi-ai/certificate', attributes, skipBlockSupportAttributes: true } ) )
				: el(
						Placeholder,
						{
							icon,
							label: __( 'Kobi Certificate', 'kobi-ai' ),
							instructions: __( 'Show what people wrote and what AI wrote in a public GitHub repository.', 'kobi-ai' ),
						},
						el( RepositoryForm, {
							value: '',
							onSave: saveRepository,
							label: __( 'GitHub repository', 'kobi-ai' ),
							showButton: true,
						} )
				  );

		return el( Fragment, null, controls, el( 'div', blockProps, content ) );
	}

	blocks.registerBlockType( 'kobi-ai/certificate', {
		icon,
		edit: Edit,
		save: () => null,
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.data, window.wp.serverSideRender );
