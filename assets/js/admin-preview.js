/**
 * One Click Order — live preview on the settings screen.
 *
 * Draws the Buy Now button, the order form and the thank-you page from what is typed in the settings,
 * using the real front-end styles, so the shop owner sees changes before saving.
 */
( function () {
	'use strict';

	var data = window.oneclickorderPreview;
	var form = document.querySelector( '[data-oco-settings]' );
	var panel = document.querySelector( '[data-oco-preview]' );
	var screen = document.querySelector( '[data-oco-preview-screen]' );
	if ( ! data || ! form || ! panel || ! screen ) {
		return;
	}

	var t = data.i18n;
	var mode = 'page';
	var userPicked = false;

	function esc( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text == null ? '' : String( text );
		return div.innerHTML;
	}

	function field( name ) {
		return form.querySelector( '[name="oneclickorder[' + name + ']"]:not([type=hidden])' );
	}

	function text( name ) {
		var el = field( name );
		var value = el ? String( el.value || '' ).trim() : '';
		return value || data.texts[ name ] || '';
	}

	function on( name ) {
		var el = form.querySelector( '#oco-' + name );
		return !! ( el && el.checked );
	}

	function choice( name, fallback ) {
		var el = form.querySelector( '[name="oneclickorder[' + name + ']"]:checked' );
		return el ? el.value : fallback;
	}

	function raw( name ) {
		var el = field( name );
		return el ? String( el.value || '' ).trim() : '';
	}

	/* Colors from Pro, when its settings are on the page. */
	function applyColors() {
		var bg = form.querySelector( '[data-ocop-color-text="pro_button_bg"]' );
		var fg = form.querySelector( '[data-ocop-color-text="pro_button_text"]' );
		var radius = { square: '4px', rounded: '10px', pill: '999px' }[ choice( 'pro_corners', 'rounded' ) ];
		screen.style.setProperty( '--oco-accent', bg && bg.value ? bg.value : '' );
		screen.style.setProperty( '--oco-accent-hover', bg && bg.value ? bg.value : '' );
		screen.style.setProperty( '--oco-accent-text', fg && fg.value ? fg.value : '' );
		screen.style.setProperty( '--oco-radius', bg ? radius : '' );
	}

	function buttonHtml() {
		var effect = field( 'pro_animation' );
		var fx = effect && effect.value !== 'none' ? ' ocop-fx-' + effect.value : '';
		var note = on( 'button_note_show' ) ? '<p class="oco-buy__note">' + esc( text( 'button_note' ) ) + '</p>' : '';
		return '<div class="oco-buy"><span class="oco-buy-button oco-buy-button--product' + fx + '">' + esc( text( 'button_text' ) ) + '</span>' + note + '</div>';
	}

	function renderPage() {
		var enabled = on( 'button_enabled' );
		var inline = choice( 'display_mode', 'popup' ) === 'inline';
		var html = '<div class="oco-preview__page">'
			+ '<div class="oco-preview__img"' + ( data.productImage ? ' style="background-image:url(' + encodeURI( data.productImage ) + ');background-size:cover"' : '' ) + '></div>'
			+ '<div class="oco-preview__name">' + esc( data.productName || t.product ) + '</div>'
			+ '<div class="oco-preview__price">' + esc( data.price ) + '</div>';
		var cart = '<div class="oco-preview__cart"><span class="oco-preview__qty">1</span><span class="oco-preview__atc">' + esc( t.addToCart ) + '</span></div>';
		var position = field( 'button_position' ) ? field( 'button_position' ).value : 'after_add_to_cart';

		if ( ! enabled ) {
			html += cart;
		} else if ( inline ) {
			html += cart + '<div class="oco-preview__inline">' + formHtml( false ) + '</div>';
		} else if ( position === 'before_add_to_cart' ) {
			html += buttonHtml() + cart;
		} else {
			html += cart + buttonHtml();
		}
		return html + '</div>';
	}

	function activeFields() {
		var nameLayout = choice( 'name_layout', 'full' );
		var addressLayout = choice( 'address_layout', 'full' );
		var out = [];
		Object.keys( data.fields ).forEach( function ( key ) {
			var def = data.fields[ key ];
			var show = form.querySelector( '[name="oneclickorder[fields][' + key + '][enabled]"]' );
			var required = form.querySelector( '[name="oneclickorder[fields][' + key + '][required]"]' );
			var label = form.querySelector( '[name="oneclickorder[fields][' + key + '][label]"]' );
			if ( ( def.group === 'name_full' && nameLayout !== 'full' ) || ( def.group === 'name_split' && nameLayout !== 'split' ) ) {
				return;
			}
			if ( ( def.group === 'address_full' && addressLayout !== 'full' ) || ( def.group === 'address_split' && addressLayout !== 'split' ) ) {
				return;
			}
			if ( ! show || ! show.checked || ( key === 'country' && ! data.multiCountry ) ) {
				return;
			}
			out.push( {
				key: key,
				type: def.type,
				width: def.width,
				required: !! ( required && required.checked ),
				label: label && label.value.trim() ? label.value.trim() : def.label,
			} );
		} );
		// Same rule as the shop: a half-width field without a partner takes the full width.
		var run = [];
		function fix() {
			if ( run.length % 2 ) {
				run[ run.length - 1 ].width = 'full';
			}
			run = [];
		}
		out.forEach( function ( f ) {
			if ( f.width === 'half' ) {
				run.push( f );
			} else {
				fix();
			}
		} );
		fix();
		return out;
	}

	function payments() {
		var list = [];
		var codToggle = form.querySelector( '#oco-pro_cod' );
		if ( ! codToggle || codToggle.checked ) {
			list.push( { type: 'cod', title: text( 'cod_title' ), desc: text( 'cod_description' ) } );
		}
		if ( on( 'pro_gateways' ) ) {
			list.push( { type: 'gateway', title: t.online, desc: '' } );
		}
		form.querySelectorAll( '[data-ocop-manual-item]' ).forEach( function ( item ) {
			if ( item.hidden ) {
				return;
			}
			var title = item.querySelector( 'input[name$="[title]"]' );
			var details = item.querySelector( 'textarea[name$="[details]"]' );
			if ( title && title.value.trim() ) {
				list.push( { type: 'manual', title: title.value.trim(), desc: details ? details.value : '' } );
			}
		} );
		if ( ! list.length ) {
			list.push( { type: 'cod', title: text( 'cod_title' ), desc: text( 'cod_description' ) } );
		}
		return list;
	}

	function formHtml( withHead ) {
		var html = '<div class="oco-form oco-form--preview">';
		if ( withHead ) {
			html += '<div class="oco-head"><img class="oco-head__image" src="' + esc( data.image ) + '" alt="" width="64" height="64">'
				+ '<div class="oco-head__info"><div class="oco-head__title">' + esc( data.productName || t.product ) + '</div><div class="oco-head__price">' + esc( data.price ) + '</div></div>'
				+ '<span class="oco-close" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span></div>';
		}
		html += '<div class="oco-body">';
		if ( withHead ) {
			html += '<div class="oco-qty-row"><span class="oco-qty-row__label">' + esc( t.quantity ) + '</span><span class="oco-qty"><span class="oco-qty__btn">−</span><span class="oco-qty__input">1</span><span class="oco-qty__btn">+</span></span></div>';
		}

		var fields = activeFields();
		if ( fields.length ) {
			html += '<div class="oco-section"><div class="oco-section__title">' + esc( text( 'form_title' ) ) + '</div><div class="oco-fields__grid">';
			fields.forEach( function ( f ) {
				var control = f.type === 'textarea'
					? '<span class="oco-preview__input oco-preview__input--area"></span>'
					: '<span class="oco-preview__input' + ( f.type === 'country' || f.type === 'state' ? ' oco-preview__input--select' : '' ) + '">' + ( f.type === 'country' ? esc( data.countryName ) : '' ) + '</span>';
				html += '<div class="oco-field oco-field--' + esc( f.width ) + '"><span class="oco-field__label">' + esc( f.label )
					+ ( f.required ? '' : ' <span class="oco-field__optional">' + esc( t.optional ) + '</span>' ) + '</span>' + control + '</div>';
			} );
			html += '</div></div>';
		}

		var pay = payments();
		html += '<div class="oco-section"><div class="oco-section__title">' + esc( t.payment ) + '</div><div class="oco-cards">';
		pay.forEach( function ( p, i ) {
			html += '<div class="oco-card oco-card--' + p.type + ( i === 0 ? ' is-selected' : '' ) + ( pay.length === 1 ? ' oco-card--single' : '' ) + '">'
				+ ( pay.length > 1 ? '<input type="radio" ' + ( i === 0 ? 'checked' : '' ) + ' tabindex="-1" aria-hidden="true">' : '' )
				+ '<span class="oco-card__icon"></span><span class="oco-card__body"><span class="oco-card__title">' + esc( p.title ) + '</span>'
				+ ( i === 0 && p.desc ? '<span class="oco-card__desc">' + esc( p.desc ).replace( /\n/g, '<br>' ) + '</span>' : '' ) + '</span></div>';
		} );
		html += '</div>';
		if ( on( 'pro_coupon' ) ) {
			html += '<div class="oco-field" style="margin-top:12px"><span class="oco-field__label">' + esc( t.coupon ) + ' <span class="oco-field__optional">' + esc( t.optional ) + '</span></span><span class="oco-preview__input"></span></div>';
		}
		html += '</div>';

		var note = raw( 'form_note' );
		if ( note ) {
			html += '<div class="oco-note">' + esc( note ).replace( /\n/g, '<br>' ) + '</div>';
		}
		html += '<div class="oco-summary"><dl class="oco-totals__list">'
			+ '<div class="oco-totals__row"><dt>' + esc( t.subtotal ) + '</dt><dd>' + esc( data.price ) + '</dd></div>'
			+ '<div class="oco-totals__row"><dt>' + esc( t.shippingL ) + '</dt><dd>' + esc( data.shipping ) + '</dd></div>'
			+ '<div class="oco-totals__row oco-totals__row--total"><dt>' + esc( t.totalL ) + '</dt><dd>' + esc( data.total ) + '</dd></div></dl></div>';
		html += '</div><div class="oco-foot"><span class="oco-submit">' + esc( text( 'submit_text' ) + ' · ' + data.total ) + '</span>'
			+ '<p class="oco-secure">' + esc( t.secure ) + '</p></div></div>';
		return html;
	}

	function renderThanks() {
		var color = form.querySelector( '[data-ocop-color-text="pro_thankyou_color"]' );
		var message = esc( text( 'thankyou_note' ) );
		if ( color && /^#[0-9a-f]{6}$/i.test( color.value ) ) {
			message = '<span class="ocop-thankyou" style="background:' + color.value + '">' + message + '</span>';
		}
		var html = '<div class="oco-preview__thanks"><div class="oco-preview__thanks-title">' + esc( t.received ) + '</div><p>' + message + '</p>'
			+ '<div class="oco-preview__order"><span>' + esc( t.orderNo ) + '</span><strong>1024</strong></div>';
		if ( raw( 'whatsapp_number' ) ) {
			html += '<p class="oco-thankyou-whatsapp"><span class="oco-whatsapp">' + esc( t.whatsapp ) + '</span></p>';
		}
		html += '<div class="oco-preview__thanks-title oco-preview__thanks-title--small">' + esc( t.details ) + '</div>'
			+ '<span class="oco-preview__line"></span><span class="oco-preview__line" style="width:70%"></span><span class="oco-preview__line" style="width:50%"></span></div>';
		return html;
	}

	function render() {
		applyColors();
		screen.setAttribute( 'data-mode', mode );
		if ( mode === 'form' ) {
			screen.innerHTML = formHtml( true );
		} else if ( mode === 'thanks' ) {
			screen.innerHTML = renderThanks();
		} else {
			screen.innerHTML = renderPage();
		}
		panel.querySelectorAll( '[data-oco-preview-mode]' ).forEach( function ( button ) {
			button.setAttribute( 'aria-pressed', button.getAttribute( 'data-oco-preview-mode' ) === mode ? 'true' : 'false' );
		} );
	}

	/* Follow the open tab, unless the owner picked a view. */
	function syncToTab() {
		// On page load this script runs before admin.js has set the current tab, so also read the link's #tab.
		var tab = ( form.querySelector( '[data-oco-current-tab]' ) || {} ).value || window.location.hash.replace( '#', '' ) || 'button';
		var map = { button: 'page', form: 'form', payment: 'form', after: 'thanks' };
		panel.hidden = ! ( tab in map ) && ! userPicked;
		if ( tab in map && ! userPicked ) {
			mode = map[ tab ];
		}
		render();
	}

	panel.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-oco-preview-mode]' );
		if ( button ) {
			mode = button.getAttribute( 'data-oco-preview-mode' );
			userPicked = true;
			render();
		}
	} );

	document.querySelectorAll( '[data-oco-tab]' ).forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			userPicked = false;
			window.setTimeout( syncToTab, 0 );
		} );
	} );

	var timer = null;
	function soon() {
		window.clearTimeout( timer );
		timer = window.setTimeout( render, 80 );
	}
	form.addEventListener( 'input', soon );
	form.addEventListener( 'change', soon );
	form.addEventListener( 'click', function ( event ) {
		if ( event.target.closest( '[data-ocop-manual-add], [data-ocop-manual-remove]' ) ) {
			soon();
		}
	} );

	syncToTab();
}() );
