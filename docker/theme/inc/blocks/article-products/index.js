( function ( blocks, element, blockEditor, components, serverSideRender, apiFetch, i18n ) {
	var el = element.createElement;
	var useState = element.useState;
	var useEffect = element.useEffect;
	var registerBlockType = blocks.registerBlockType;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var Button = components.Button;
	var Spinner = components.Spinner;
	var __ = i18n.__;

	registerBlockType( 'starter/article-products', {
		edit: function ( props ) {
			var attributes   = props.attributes;
			var setAttributes = props.setAttributes;
			var title     = attributes.title;
			var linkText  = attributes.linkText;
			var linkUrl   = attributes.linkUrl;
			var productIds = attributes.productIds || [];

			var searchState = useState( '' );
			var search      = searchState[ 0 ];
			var setSearch   = searchState[ 1 ];

			var resultsState = useState( [] );
			var results      = resultsState[ 0 ];
			var setResults   = resultsState[ 1 ];

			var loadingState = useState( false );
			var loading      = loadingState[ 0 ];
			var setLoading   = loadingState[ 1 ];

			var labelsState = useState( {} );
			var labels      = labelsState[ 0 ];
			var setLabels   = labelsState[ 1 ];

			useEffect( function () {
				var missing = productIds.filter( function ( id ) {
					return ! labels[ id ];
				} );

				if ( ! missing.length ) {
					return;
				}

				apiFetch( { path: '/wc/v3/products?include=' + missing.join( ',' ) + '&per_page=' + missing.length } )
					.then( function ( items ) {
						var next = Object.assign( {}, labels );
						items.forEach( function ( item ) {
							next[ item.id ] = item.name;
						} );
						setLabels( next );
					} )
					.catch( function () {} );
				// eslint-disable-next-line
			}, [ productIds.join( ',' ) ] );

			function doSearch( value ) {
				setSearch( value );

				if ( ! value ) {
					setResults( [] );
					return;
				}

				setLoading( true );

				apiFetch( { path: '/wc/v3/products?search=' + encodeURIComponent( value ) + '&per_page=10' } )
					.then( function ( items ) {
						setResults( items );
						setLoading( false );
					} )
					.catch( function () {
						setLoading( false );
					} );
			}

			function addProduct( item ) {
				if ( productIds.indexOf( item.id ) !== -1 ) {
					return;
				}

				setAttributes( { productIds: productIds.concat( [ item.id ] ) } );

				var next = Object.assign( {}, labels );
				next[ item.id ] = item.name;
				setLabels( next );

				setSearch( '' );
				setResults( [] );
			}

			function removeProduct( id ) {
				setAttributes( {
					productIds: productIds.filter( function ( pid ) {
						return pid !== id;
					} ),
				} );
			}

			return el(
				'div',
				{ className: 'starter-article-products-block' },
				el(
					'div',
					{ style: { display: 'flex', gap: '12px', marginBottom: '10px' } },
					el( TextControl, {
						label: __( 'Заголовок блока', 'starter' ),
						value: title,
						style: { flex: '1 1 auto' },
						onChange: function ( value ) {
							setAttributes( { title: value } );
						},
					} ),
					el( TextControl, {
						label: __( 'Текст ссылки', 'starter' ),
						value: linkText,
						style: { flex: '0 0 180px' },
						onChange: function ( value ) {
							setAttributes( { linkText: value } );
						},
					} )
				),
				el( TextControl, {
					label: __( 'Ссылка «Весь раздел» (URL раздела каталога)', 'starter' ),
					value: linkUrl,
					onChange: function ( value ) {
						setAttributes( { linkUrl: value } );
					},
				} ),
				el(
					'div',
					{ style: { border: '1px solid #ddd', borderRadius: '4px', padding: '14px', marginBottom: '14px', background: '#fff' } },
					el( 'strong', {}, __( 'Товары блока', 'starter' ) ),
					el(
						'div',
						{ style: { display: 'flex', flexWrap: 'wrap', gap: '6px', margin: '10px 0' } },
						productIds.length
							? productIds.map( function ( id ) {
									return el(
										'span',
										{
											key: id,
											style: {
												display: 'inline-flex',
												alignItems: 'center',
												gap: '6px',
												background: '#f0f0f0',
												padding: '4px 6px 4px 10px',
												borderRadius: '3px',
												fontSize: '13px',
											},
										},
										labels[ id ] || ( '#' + id ),
										el( Button, {
											icon: 'no-alt',
											label: __( 'Убрать товар', 'starter' ),
											isSmall: true,
											onClick: function () {
												removeProduct( id );
											},
										} )
									);
							  } )
							: el( 'em', { style: { color: '#757575' } }, __( 'Товары ещё не выбраны — найдите их ниже.', 'starter' ) )
					),
					el( TextControl, {
						placeholder: __( 'Поиск товара по названию…', 'starter' ),
						value: search,
						onChange: doSearch,
					} ),
					loading ? el( Spinner ) : null,
					results.length
						? el(
								'ul',
								{ style: { listStyle: 'none', margin: '6px 0 0', padding: 0, border: '1px solid #ddd', maxHeight: '220px', overflow: 'auto' } },
								results.map( function ( item ) {
									return el(
										'li',
										{ key: item.id, style: { borderBottom: '1px solid #eee' } },
										el(
											Button,
											{
												onClick: function () {
													addProduct( item );
												},
												style: { width: '100%', justifyContent: 'flex-start', padding: '6px 10px' },
											},
											item.name
										)
									);
								} )
						  )
						: null
				),
				el( serverSideRender, { block: 'starter/article-products', attributes: attributes } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender,
	window.wp.apiFetch,
	window.wp.i18n
);
