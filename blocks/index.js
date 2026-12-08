/**
 * Multisite Featured Image block (editor).
 *
 * Plain JS against WordPress' `wp.*` globals: no build step. Attributes, title, etc. come from
 * block.json via the server-side registration; the front end is rendered by render.php.
 * Keep blocks/index.asset.php `dependencies` in sync with the packages used below.
 */
( function ( wp ) {
	'use strict';

	const { apiFetch } = wp;
	const { registerBlockType, getBlockType } = wp.blocks;
	const { createElement: el, Fragment, useEffect, useState } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { CheckboxControl, Notice, PanelBody, RangeControl, SelectControl, Spinner, ToggleControl } = wp.components;
	const { __ } = wp.i18n;
	const { addQueryArgs } = wp.url;

	const BLOCK_NAME = 'frosty-media/ms-featured-image';
	const TEXT_DOMAIN = 'ms-featured-image';
	const SITES_PATH = '/ms-featured-image/v1/sites';
	const PLACEHOLDER_URL = 'https://placeholdit.com/600x400/dddddd/999999';
	const SITES_CLASS = 'ms-featured-image-sites';
	const MIN_COLUMNS = 1;
	const MAX_COLUMNS = 6;
	const SMALL_SCREEN_COLUMNS = 2;

	/**
	 * Image size options from the block.json `size` enum.
	 *
	 * @return {Array<{label: string, value: string}>} Select options.
	 */
	function getSizeOptions() {
		const sizes = getBlockType( BLOCK_NAME )?.attributes?.size?.enum ?? [];

		return sizes.map( ( value ) => ( { label: value, value } ) );
	}

	/**
	 * Load the network's sites from the REST API.
	 *
	 * @param {string} size Image size.
	 * @return {{sites: Array, error: (string|null), loading: boolean}} Request state.
	 */
	function useSites( size ) {
		const [ state, setState ] = useState( { sites: [], error: null, loading: true } );

		useEffect( () => {
			let active = true;
			setState( ( prev ) => ( { ...prev, loading: true } ) );
			apiFetch( { path: addQueryArgs( SITES_PATH, { size } ) } )
				.then( ( data ) => active && setState( {
					sites: Array.isArray( data ) ? data : [],
					error: null,
					loading: false,
				} ) )
				.catch( ( err ) => active && setState( {
					sites: [],
					error: err?.message || __( 'This block only works on WordPress multisite networks.', TEXT_DOMAIN ),
					loading: false,
				} ) );

			return () => {
				active = false;
			};
		}, [ size ] );

		return state;
	}

	/**
	 * Checkbox per site; unchecked sites are saved to `ignoreBlogIds`.
	 *
	 * @param {Object}   props
	 * @param {Array}    props.sites         All sites from the REST API.
	 * @param {number[]} props.ignoreBlogIds Hidden blog IDs.
	 * @param {Function} props.onChange      Receives the new list of hidden blog IDs.
	 * @return {Object} Element.
	 */
	function SiteToggles( { sites, ignoreBlogIds, onChange } ) {
		if ( sites.length === 0 ) {
			return el( 'p', null, __( 'No sites found in the multisite network.', TEXT_DOMAIN ) );
		}

		return sites.map( ( site ) =>
			el( CheckboxControl, {
				key: site.blog_id,
				label: site.name || site.url,
				help: site.url,
				checked: ! ignoreBlogIds.includes( site.blog_id ),
				onChange: ( show ) =>
					onChange(
						show
							? ignoreBlogIds.filter( ( id ) => id !== site.blog_id )
							: [ ...ignoreBlogIds, site.blog_id ]
					),
			} )
		);
	}

	/**
	 * One site in the grid (mirrors views/sites.php).
	 *
	 * @param {Object}  props
	 * @param {Object}  props.site            Site from the REST API.
	 * @param {boolean} props.showPlaceholder Show a placeholder when the site has no image.
	 * @return {Object} Element.
	 */
	function SiteItem( { site, showPlaceholder } ) {
		const image = site.image || ( showPlaceholder ? PLACEHOLDER_URL : '' );

		return el(
			'div',
			{ className: `${ SITES_CLASS }__item` },
			el(
				'figure',
				null,
				el( 'figcaption', null, site.name ),
				image && el( 'img', { src: image, alt: site.name } )
			)
		);
	}

	/**
	 * Block editor view.
	 *
	 * @param {Object}   props
	 * @param {Object}   props.attributes
	 * @param {Function} props.setAttributes
	 * @return {Object} Element.
	 */
	function Edit( { attributes, setAttributes } ) {
		const { columns, size, showPlaceholder } = attributes;
		const ignoreBlogIds = attributes.ignoreBlogIds ?? [];
		const { sites, error, loading } = useSites( size );
		const visibleSites = sites.filter( ( site ) => ! ignoreBlogIds.includes( site.blog_id ) );
		const blockProps = useBlockProps( {
			className: SITES_CLASS,
			style: {
				'--ms-featured-image-columns': columns,
				'--ms-featured-image-columns-sm': Math.min( columns, SMALL_SCREEN_COLUMNS ),
			},
		} );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Grid Settings', TEXT_DOMAIN ) },
				el( RangeControl, {
					label: __( 'Columns', TEXT_DOMAIN ),
					value: columns,
					min: MIN_COLUMNS,
					max: MAX_COLUMNS,
					onChange: ( value ) => setAttributes( { columns: value } ),
				} ),
				el( SelectControl, {
					label: __( 'Image size', TEXT_DOMAIN ),
					value: size,
					options: getSizeOptions(),
					onChange: ( value ) => setAttributes( { size: value } ),
				} ),
				el( ToggleControl, {
					label: __( 'Show placeholder for missing images', TEXT_DOMAIN ),
					checked: showPlaceholder,
					onChange: ( value ) => setAttributes( { showPlaceholder: value } ),
				} )
			),
			el(
				PanelBody,
				{ title: __( 'Sites to show', TEXT_DOMAIN ), initialOpen: false },
				loading
					? el( Spinner )
					: el( SiteToggles, {
						sites,
						ignoreBlogIds,
						onChange: ( ids ) => setAttributes( { ignoreBlogIds: ids } ),
					} )
			)
		);

		let content;
		if ( loading ) {
			content = el( Spinner );
		} else if ( error || visibleSites.length === 0 ) {
			content = el(
				Notice,
				{ status: 'warning', isDismissible: false },
				error || __( 'No sites found in the multisite network.', TEXT_DOMAIN )
			);
		} else {
			content = el(
				Fragment,
				null,
				el( 'header', null, el( 'h2', null, __( 'Sites in the network', TEXT_DOMAIN ) ) ),
				el(
					'div',
					{ className: `${ SITES_CLASS }__grid` },
					visibleSites.map( ( site ) => el( SiteItem, { key: site.blog_id, site, showPlaceholder } ) )
				)
			);
		}

		return el( Fragment, null, inspector, el( 'section', blockProps, content ) );
	}

	// Rendered dynamically by render.php, so there is no save().
	registerBlockType( BLOCK_NAME, { edit: Edit } );
}( window.wp ) );
