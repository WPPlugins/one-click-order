/**
 * One Click Order — editor blocks: "Buy Now Button" and "Quick Order Form".
 * Plain JavaScript (no build step) using WordPress globals.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var ComboboxControl = wp.components.ComboboxControl;
	var Placeholder = wp.components.Placeholder;
	var Button = wp.components.Button;
	var ServerSideRender = wp.serverSideRender;

	/* Product search through the WooCommerce Store API. */
	function ProductPicker( props ) {
		var state = useState( [] );
		var options = state[ 0 ];
		var setOptions = state[ 1 ];
		var query = useState( '' );

		useEffect( function () {
			var active = true;
			wp.apiFetch( {
				path: wp.url.addQueryArgs( '/wc/store/v1/products', { search: query[ 0 ], per_page: 20, type: 'simple,variable,grouped' } ),
			} ).then( function ( products ) {
				if ( active ) {
					setOptions( products.map( function ( p ) {
						var name = document.createElement( 'textarea' );
						name.innerHTML = p.name;
						return { value: p.id, label: name.value };
					} ) );
				}
			} ).catch( function () {} );
			return function () {
				active = false;
			};
		}, [ query[ 0 ] ] );

		var list = options.slice();
		if ( props.value && ! list.some( function ( o ) {
			return o.value === props.value;
		} ) ) {
			list.unshift( { value: props.value, label: props.name || '#' + props.value } );
		}

		return el( ComboboxControl, {
			label: __( 'Product', 'one-click-order' ),
			help: __( 'Type to search your products.', 'one-click-order' ),
			value: props.value || null,
			options: list,
			onFilterValueChange: function ( value ) {
				query[ 1 ]( value );
			},
			onChange: function ( value ) {
				var found = list.filter( function ( o ) {
					return o.value === value;
				} )[ 0 ];
				props.onChange( value || 0, found ? found.label : '' );
			},
		} );
	}

	function makeEdit( blockName, label, withText ) {
		return function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps();
			var picker = el( ProductPicker, {
				value: a.productId,
				name: a.productName,
				onChange: function ( id, name ) {
					set( { productId: id, productName: name } );
				},
			} );

			var controls = el( InspectorControls, null,
				el( PanelBody, { title: __( 'Settings', 'one-click-order' ) },
					picker,
					withText ? el( TextControl, {
						label: __( 'Button text', 'one-click-order' ),
						help: __( 'Leave empty to use the text from the plugin settings.', 'one-click-order' ),
						value: a.text,
						onChange: function ( value ) {
							set( { text: value } );
						},
					} ) : null
				)
			);

			if ( ! a.productId ) {
				return el( 'div', blockProps, controls,
					el( Placeholder, { icon: withText ? 'cart' : 'feedback', label: label, instructions: __( 'Choose the product this block sells.', 'one-click-order' ) },
						el( 'div', { style: { width: '100%', maxWidth: '420px' } }, picker )
					)
				);
			}

			return el( 'div', blockProps, controls,
				el( 'div', { style: { pointerEvents: 'none' } },
					el( ServerSideRender, { block: blockName, attributes: a } )
				)
			);
		};
	}

	wp.blocks.registerBlockType( 'one-click-order/buy-button', {
		edit: makeEdit( 'one-click-order/buy-button', __( 'Buy Now Button', 'one-click-order' ), true ),
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'one-click-order/order-form', {
		edit: makeEdit( 'one-click-order/order-form', __( 'Quick Order Form', 'one-click-order' ), false ),
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
