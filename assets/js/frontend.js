/**
 * One Click Order — shop front.
 *
 * Opens the order popup, keeps totals up to date and places the order.
 * No jQuery needed; WooCommerce's jQuery variation events are used when present.
 */
( function () {
	'use strict';

	var cfg = window.oneclickorder || {};
	var i18n = cfg.i18n || {};
	var modal = null;
	var modalProduct = 0;
	var lastFocus = null;

	function endpoint( name ) {
		return String( cfg.ajax || '' ).replace( '%%endpoint%%', name );
	}

	function post( name, body ) {
		return fetch( endpoint( name ), {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		} ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'HTTP ' + response.status );
			}
			return response.json();
		} );
	}

	function emit( target, name, detail, cancelable ) {
		var event = new CustomEvent( 'oneclickorder:' + name, { bubbles: true, cancelable: !! cancelable, detail: detail || {} } );
		return target.dispatchEvent( event );
	}

	/* ------------------------------------------------------------------ *
	 * What the shopper picked on the product page (qty, options, group). *
	 * ------------------------------------------------------------------ */

	function pageCartForm( from ) {
		var scope = ( from && from.closest( '.product' ) ) || document;
		return scope.querySelector( 'form.cart' ) || document.querySelector( 'form.cart' );
	}

	function pageSelection( from ) {
		var form = pageCartForm( from );
		var data = { qty: 1, attributes: {}, group: {} };
		if ( ! form ) {
			return data;
		}
		var qty = form.querySelector( 'input.qty, input[name="quantity"]' );
		if ( qty && qty.value ) {
			data.qty = Math.max( 1, parseInt( qty.value, 10 ) || 1 );
		}
		form.querySelectorAll( '[name^="attribute_"]' ).forEach( function ( field ) {
			data.attributes[ field.name ] = field.value;
		} );
		form.querySelectorAll( 'input[name^="quantity["]' ).forEach( function ( input ) {
			var match = input.name.match( /quantity\[(\d+)\]/ );
			if ( match ) {
				data.group[ match[ 1 ] ] = Math.max( 0, parseInt( input.value, 10 ) || 0 );
			}
		} );
		return data;
	}

	function appendSelection( body, selection ) {
		body.append( 'oco[qty]', selection.qty );
		Object.keys( selection.attributes ).forEach( function ( key ) {
			body.append( 'oco[attributes][' + key + ']', selection.attributes[ key ] );
		} );
		Object.keys( selection.group ).forEach( function ( key ) {
			body.append( 'oco[group][' + key + ']', selection.group[ key ] );
		} );
	}

	/* ----------------------------- *
	 * Popup                         *
	 * ----------------------------- */

	function getModal() {
		if ( ! modal ) {
			modal = document.querySelector( '[data-oco-modal]' );
		}
		return modal;
	}

	function openModal() {
		var m = getModal();
		if ( ! m ) {
			return false;
		}
		lastFocus = document.activeElement;
		m.hidden = false;
		document.documentElement.classList.add( 'oco-lock' );
		// Let the browser paint before the fade-in class.
		window.requestAnimationFrame( function () {
			m.classList.add( 'is-open' );
		} );
		m.querySelector( '.oco-modal__dialog' ).focus();
		return true;
	}

	function closeModal() {
		var m = getModal();
		if ( ! m || m.hidden ) {
			return;
		}
		m.classList.remove( 'is-open' );
		m.hidden = true;
		document.documentElement.classList.remove( 'oco-lock' );
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
		emit( document, 'close', { productId: modalProduct } );
	}

	function setModalContent( html ) {
		var content = getModal().querySelector( '[data-oco-modal-content]' );
		content.innerHTML = html;
		return content;
	}

	function loading() {
		var bar = '<span class="oco-skeleton__bar"></span>';
		return '<div class="oco-skeleton" role="status" aria-label="' + escapeHtml( i18n.loading || '' ) + '">'
			+ '<div class="oco-skeleton__head"><span class="oco-skeleton__bar oco-skeleton__img"></span><div class="oco-skeleton__lines">'
			+ '<span class="oco-skeleton__bar" style="width:70%"></span><span class="oco-skeleton__bar" style="width:35%"></span></div></div>'
			+ '<span class="oco-skeleton__bar" style="width:30%;margin-top:22px"></span>'
			+ '<span class="oco-skeleton__bar oco-skeleton__field"></span><span class="oco-skeleton__bar oco-skeleton__field"></span>'
			+ '<span class="oco-skeleton__bar oco-skeleton__field"></span>' + bar.replace( 'bar"', 'bar" style="width:45%;margin-top:22px"' )
			+ '</div>';
	}

	function escapeHtml( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text;
		return div.innerHTML;
	}

	function openFor( button ) {
		var productId = parseInt( button.getAttribute( 'data-product-id' ), 10 );
		var context = button.getAttribute( 'data-context' ) || '';
		var selection = context === 'product' || context === 'sticky' ? pageSelection( button ) : { qty: 1, attributes: {}, group: {} };

		if ( ! openModal() ) {
			return false;
		}
		emit( document, 'open', { productId: productId, context: context } );

		var current = getModal().querySelector( 'form[data-oco-form]' );
		if ( current && modalProduct === productId && ! current.classList.contains( 'is-done' ) ) {
			applySelection( current, selection );
			focusFirst( current );
			return true;
		}

		modalProduct = productId;
		setModalContent( loading() );

		var body = new FormData();
		body.append( 'oco[product_id]', productId );
		appendSelection( body, selection );

		post( 'oneclickorder_form', body ).then( function ( data ) {
			if ( ! data || ! data.ok ) {
				setModalContent( '<div class="oco-form oco-form--popup"><div class="oco-form__head"><span></span><button type="button" class="oco-close" data-oco-close aria-label="×">&times;</button></div><div class="oco-form__body"><p class="oco-message">' + escapeHtml( ( data && data.message ) || i18n.error ) + '</p></div></div>' );
				return;
			}
			var content = setModalContent( data.html );
			var form = content.querySelector( 'form[data-oco-form]' );
			getModal().querySelector( '.oco-modal__dialog' ).setAttribute( 'aria-labelledby', form.id + '-title' );
			initForm( form, { fresh: true } );
			focusFirst( form );
		} ).catch( function () {
			setModalContent( '<div class="oco-form oco-form--popup"><div class="oco-form__head"><span></span><button type="button" class="oco-close" data-oco-close aria-label="×">&times;</button></div><div class="oco-form__body"><p class="oco-message">' + escapeHtml( i18n.error || '' ) + '</p></div></div>' );
		} );
		return true;
	}

	function applySelection( form, selection ) {
		var qty = form.querySelector( 'input[name="oco[qty]"]' );
		if ( qty && qty.type !== 'hidden' ) {
			qty.value = selection.qty;
		}
		Object.keys( selection.attributes ).forEach( function ( key ) {
			var value = selection.attributes[ key ];
			if ( ! value ) {
				return;
			}
			form.querySelectorAll( '[name="oco[attributes][' + key + ']"]' ).forEach( function ( field ) {
				if ( field.type === 'radio' ) {
					field.checked = field.value === value;
				} else {
					field.value = value;
				}
			} );
		} );
		if ( form._oco ) {
			form._oco.refreshChoices();
		}
		Object.keys( selection.group ).forEach( function ( key ) {
			var input = form.querySelector( '[name="oco[group][' + key + ']"]' );
			if ( input ) {
				input.value = selection.group[ key ];
			}
		} );
		if ( form._oco ) {
			form._oco.quote();
		}
	}

	function focusFirst( form ) {
		var target = form.querySelector( '.oco-fields input:not([type=hidden]), .oco-fields select, .oco-fields textarea' );
		if ( target ) {
			window.setTimeout( function () {
				target.focus( { preventScroll: true } );
			}, 60 );
		}
	}

	function trapFocus( event ) {
		var m = getModal();
		if ( ! m || m.hidden || event.key !== 'Tab' ) {
			return;
		}
		var items = Array.prototype.filter.call(
			m.querySelectorAll( 'a[href], button:not([disabled]), input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])' ),
			function ( el ) {
				return el.offsetParent !== null && ! el.closest( '.oco-hp' );
			}
		);
		if ( ! items.length ) {
			return;
		}
		var first = items[ 0 ];
		var last = items[ items.length - 1 ];
		if ( event.shiftKey && document.activeElement === first ) {
			last.focus();
			event.preventDefault();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			first.focus();
			event.preventDefault();
		}
	}

	/* ----------------------------- *
	 * Form                          *
	 * ----------------------------- */

	function initForm( form, options ) {
		if ( form._oco ) {
			return form._oco;
		}
		options = options || {};
		var seq = 0;
		var timer = null;
		var sessionReady = !! options.fresh;
		var sync = form.getAttribute( 'data-oco-sync' ) === 'page';
		var submit = form.querySelector( '[data-oco-submit]' );
		var submitText = form.querySelector( '[data-oco-submit-text]' );
		var message = form.querySelector( '[data-oco-message]' );
		var blocked = false;
		var busy = false;

		function syncFromPage() {
			if ( ! sync ) {
				return;
			}
			var selection = pageSelection( form );
			form.querySelectorAll( '[data-oco-synced-extra]' ).forEach( function ( el ) {
				el.remove();
			} );
			var qty = form.querySelector( 'input[name="oco[qty]"]' );
			if ( qty ) {
				qty.value = selection.qty;
			}
			function hidden( name, value ) {
				var input = document.createElement( 'input' );
				input.type = 'hidden';
				input.name = name;
				input.value = value;
				input.setAttribute( 'data-oco-synced-extra', '' );
				form.appendChild( input );
			}
			Object.keys( selection.attributes ).forEach( function ( key ) {
				hidden( 'oco[attributes][' + key + ']', selection.attributes[ key ] );
			} );
			Object.keys( selection.group ).forEach( function ( key ) {
				hidden( 'oco[group][' + key + ']', selection.group[ key ] );
			} );
		}

		// Two sources of messages: placing the order (stays until the next try) and live totals.
		var placeMessage = '';
		var quoteMessage = '';
		var quoteNeedsChoice = false;

		function renderMessage() {
			if ( ! message ) {
				return;
			}
			var text = placeMessage || quoteMessage;
			message.textContent = text;
			message.hidden = ! text;
			// "Please choose a size" is guidance, not an error.
			message.classList.toggle( 'is-info', ! placeMessage && quoteNeedsChoice );
		}

		function showMessage( text ) {
			placeMessage = text || '';
			renderMessage();
		}

		function clearErrors() {
			form.querySelectorAll( '.oco-field--error' ).forEach( function ( field ) {
				field.classList.remove( 'oco-field--error' );
				var control = field.querySelector( 'input, select, textarea' );
				if ( control ) {
					control.removeAttribute( 'aria-invalid' );
				}
				var error = field.querySelector( '.oco-field__error' );
				if ( error ) {
					error.hidden = true;
					error.textContent = '';
				}
			} );
			showMessage( '' );
		}

		function fieldError( key, text ) {
			var field = form.querySelector( '[data-oco-field="' + key + '"]' );
			if ( ! field ) {
				return false;
			}
			field.classList.add( 'oco-field--error' );
			var control = field.querySelector( 'input, select, textarea' );
			var error = field.querySelector( '.oco-field__error' );
			if ( control ) {
				control.setAttribute( 'aria-invalid', 'true' );
				if ( error ) {
					control.setAttribute( 'aria-describedby', error.id );
				}
			}
			if ( error ) {
				error.textContent = text;
				error.hidden = false;
			}
			return true;
		}

		function showErrors( errors, fallback ) {
			clearErrors();
			var general = [];
			Object.keys( errors || {} ).forEach( function ( key ) {
				// "We do not deliver here" is already shown in the delivery section; point there instead of repeating it.
				var none = key === 'shipping' ? form.querySelector( '.oco-shipping__none' ) : null;
				if ( none ) {
					none.scrollIntoView( { block: 'center', behavior: 'smooth' } );
					return;
				}
				if ( ! fieldError( key, errors[ key ] ) ) {
					general.push( errors[ key ] );
				}
			} );
			if ( ! general.length && ! Object.keys( errors || {} ).length && fallback ) {
				general.push( fallback );
			}
			showMessage( general.join( ' ' ) );
			var first = form.querySelector( '.oco-field--error input, .oco-field--error select, .oco-field--error textarea' );
			if ( first ) {
				first.focus();
			} else if ( general.length && message ) {
				message.scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
			}
		}

		function setStates( states ) {
			var wrap = form.querySelector( '[data-oco-field="state"]' );
			if ( ! wrap || states === undefined ) {
				return;
			}
			var current = wrap.querySelector( '[data-oco-state]' );
			var value = current ? current.value : '';
			var isSelect = current && current.tagName === 'SELECT';
			if ( states && states.length ) {
				var select = isSelect ? current : document.createElement( 'select' );
				if ( ! isSelect ) {
					copyAttributes( current, select );
					current.replaceWith( select );
				}
				var known = false;
				var html = '<option value="">' + escapeHtml( i18n.choose || '' ) + '</option>';
				states.forEach( function ( state ) {
					if ( state.value === value ) {
						known = true;
					}
					html += '<option value="' + escapeHtml( state.value ) + '">' + escapeHtml( state.label ) + '</option>';
				} );
				if ( select.getAttribute( 'data-oco-options' ) !== JSON.stringify( states ) ) {
					select.innerHTML = html;
					select.setAttribute( 'data-oco-options', JSON.stringify( states ) );
				}
				select.value = known ? value : '';
			} else if ( isSelect ) {
				var input = document.createElement( 'input' );
				copyAttributes( current, input );
				input.type = 'text';
				input.value = '';
				current.replaceWith( input );
			}
		}

		function copyAttributes( from, to ) {
			[ 'id', 'name', 'autocomplete', 'required', 'aria-required', 'data-oco-state' ].forEach( function ( attr ) {
				if ( from.hasAttribute( attr ) ) {
					to.setAttribute( attr, from.getAttribute( attr ) );
				}
			} );
		}

		function applyQuote( data ) {
			if ( data.html ) {
				var shipping = form.querySelector( '[data-oco-shipping]' );
				if ( shipping && shipping.innerHTML !== data.html.shipping ) {
					shipping.innerHTML = data.html.shipping;
					refreshChoices();
				}
				var totals = form.querySelector( '[data-oco-totals]' );
				if ( totals ) {
					totals.innerHTML = data.html.totals;
				}
				if ( submitText ) {
					submitText.textContent = data.html.submit;
				}
			}
			var line = data.lines && data.lines.length === 1 ? data.lines[ 0 ] : null;
			if ( line && form.getAttribute( 'data-product-type' ) !== 'grouped' ) {
				var price = form.querySelector( '[data-oco-price]' );
				var meta = form.querySelector( '[data-oco-meta]' );
				var image = form.querySelector( '[data-oco-image]' );
				var qty = form.querySelector( 'input[name="oco[qty]"]:not([type=hidden])' );
				if ( price ) {
					price.innerHTML = line.price;
				}
				if ( meta ) {
					meta.textContent = line.meta;
				}
				if ( image && line.image ) {
					image.src = line.image;
				}
				if ( qty && line.max > 0 ) {
					qty.max = line.max;
				} else if ( qty ) {
					qty.removeAttribute( 'max' );
				}
			}
			setStates( data.states );

			blocked = ! data.ok && ( !! data.needs_options || ! data.lines || ! data.lines.length || ! data.total );
			submit.disabled = blocked || busy;
			quoteMessage = ! data.ok && data.message ? data.message : '';
			quoteNeedsChoice = !! data.needs_options;
			renderMessage();
			emit( form, 'quote', { form: form, data: data } );
		}

		function quote() {
			syncFromPage();
			var id = ++seq;
			var body = new FormData( form );
			body.delete( '_ocononce' );
			// Totals never need files (a receipt photo would be uploaded on every change).
			Array.from( body.keys() ).forEach( function ( key ) {
				if ( body.get( key ) instanceof File ) {
					body.delete( key );
				}
			} );
			body.append( 'form_id', form.id );
			form.classList.add( 'is-updating' );
			return post( 'oneclickorder_quote', body ).then( function ( data ) {
				if ( id === seq ) {
					applyQuote( data );
				}
			} ).catch( function () {
				// Totals stay as they were; placing the order checks everything again.
			} ).then( function () {
				if ( id === seq ) {
					form.classList.remove( 'is-updating' );
				}
			} );
		}

		function quoteSoon( delay ) {
			window.clearTimeout( timer );
			timer = window.setTimeout( quote, delay || 0 );
		}

		function refreshSession() {
			return post( 'oneclickorder_session', new FormData() ).then( function ( data ) {
				if ( data && data.ok ) {
					form.querySelector( '[name="_ocononce"]' ).value = data.nonce;
					form.querySelector( '[data-oco-token]' ).value = data.token;
					sessionReady = true;
				}
			} );
		}

		function checkRequired() {
			var errors = {};
			form.querySelectorAll( '.oco-fields [required]' ).forEach( function ( control ) {
				if ( String( control.value || '' ).trim() === '' ) {
					var field = control.closest( '[data-oco-field]' );
					var label = field ? field.querySelector( '.oco-field__label' ) : null;
					var name = label ? label.childNodes[ 0 ].textContent.trim() : '';
					errors[ field ? field.getAttribute( 'data-oco-field' ) : control.name ] = ( i18n.required || '%s is required.' ).replace( '%s', name );
				}
			} );
			return errors;
		}

		function setBusy( on ) {
			busy = on;
			submit.disabled = on || blocked;
			form.classList.toggle( 'is-placing', on );
			if ( on ) {
				submitText.setAttribute( 'data-text', submitText.textContent );
				submitText.textContent = i18n.placing || '';
			} else if ( submitText.getAttribute( 'data-text' ) ) {
				submitText.textContent = submitText.getAttribute( 'data-text' );
			}
		}

		function place( retried ) {
			syncFromPage();
			var body = new FormData( form );
			return post( 'oneclickorder_place', body ).then( function ( result ) {
				if ( result && result.ok && result.redirect ) {
					form.classList.remove( 'is-placing' );
					form.classList.add( 'is-done' );
					submitText.textContent = i18n.placed || '';
					emit( form, 'placed', { form: form, result: result } );
					window.setTimeout( function () {
						window.location.href = result.redirect;
					}, 450 );
					return;
				}
				if ( result && result.errors && result.errors.refresh && ! retried ) {
					return refreshSession().then( function () {
						return place( true );
					} );
				}
				setBusy( false );
				showErrors( ( result && result.errors ) || {}, ( result && result.message ) || i18n.error );
			} ).catch( function () {
				setBusy( false );
				showErrors( {}, i18n.error );
			} );
		}

		// Option chips: show the chosen value and grey out combinations that cannot be bought.
		var options = form.querySelector( '[data-oco-variations]' );
		var combos = null;
		if ( options ) {
			try {
				combos = JSON.parse( options.getAttribute( 'data-oco-variations' ) || '[]' );
			} catch ( e ) {
				combos = null;
			}
		}

		function chosenAttributes() {
			var chosen = {};
			form.querySelectorAll( '[data-oco-attr]' ).forEach( function ( group ) {
				var key = group.getAttribute( 'data-oco-attr' );
				var checked = group.querySelector( 'input:checked' );
				var select = group.querySelector( 'select' );
				chosen[ key ] = checked ? checked.value : ( select ? select.value : '' );
			} );
			return chosen;
		}

		function possible( chosen, key, value ) {
			return combos.some( function ( combo ) {
				return Object.keys( chosen ).every( function ( other ) {
					var want = other === key ? value : chosen[ other ];
					return ! want || ! combo[ other ] || combo[ other ] === want;
				} );
			} );
		}

		function refreshChoices() {
			form.querySelectorAll( '[data-oco-attr]' ).forEach( function ( group ) {
				var checked = group.querySelector( 'input:checked' );
				var label = group.querySelector( '[data-oco-attr-value]' );
				if ( label ) {
					label.textContent = checked ? checked.getAttribute( 'data-label' ) : '';
				}
			} );
			if ( combos && combos.length ) {
				var chosen = chosenAttributes();
				form.querySelectorAll( '[data-oco-attr]' ).forEach( function ( group ) {
					var key = group.getAttribute( 'data-oco-attr' );
					group.querySelectorAll( 'input[type=radio]' ).forEach( function ( radio ) {
						radio.disabled = ! radio.checked && ! possible( chosen, key, radio.value );
					} );
				} );
			}
			form.querySelectorAll( '.oco-card' ).forEach( function ( card ) {
				var input = card.querySelector( 'input' );
				card.classList.toggle( 'is-selected', !! ( input && input.checked ) );
			} );
		}

		// Quick checks while typing, before the server's own checks.
		function softCheck( control ) {
			var field = control.closest( '[data-oco-field]' );
			var value = String( control.value || '' ).trim();
			if ( ! field || ! value ) {
				return;
			}
			var key = field.getAttribute( 'data-oco-field' );
			if ( control.type === 'email' && ! /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test( value ) ) {
				fieldError( key, i18n.email || '' );
			} else if ( control.type === 'tel' && value.replace( /\D/g, '' ).length < 6 ) {
				fieldError( key, i18n.phone || '' );
			}
		}

		form.addEventListener( 'focusout', function ( event ) {
			if ( event.target.matches && event.target.matches( '.oco-fields input' ) ) {
				softCheck( event.target );
			}
		} );

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			if ( busy ) {
				return;
			}
			var errors = checkRequired();
			if ( Object.keys( errors ).length ) {
				showErrors( errors );
				return;
			}
			if ( ! emit( form, 'beforesubmit', { form: form }, true ) ) {
				return;
			}
			clearErrors();
			setBusy( true );
			( sessionReady ? Promise.resolve() : refreshSession() ).then( function () {
				return place( false );
			} ).catch( function () {
				setBusy( false );
				showErrors( {}, i18n.error );
			} );
		} );

		form.addEventListener( 'click', function ( event ) {
			var step = event.target.closest( '[data-oco-step]' );
			if ( ! step ) {
				return;
			}
			var input = step.parentNode.querySelector( 'input' );
			var min = parseInt( input.min, 10 );
			var max = parseInt( input.max, 10 );
			var value = ( parseInt( input.value, 10 ) || 0 ) + parseInt( step.getAttribute( 'data-oco-step' ), 10 );
			if ( ! isNaN( min ) ) {
				value = Math.max( min, value );
			}
			if ( ! isNaN( max ) && max > 0 ) {
				value = Math.min( max, value );
			}
			if ( String( value ) !== input.value ) {
				input.value = value;
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		} );

		form.addEventListener( 'change', function ( event ) {
			var target = event.target;
			var name = target.name || '';
			if ( /^oco\[(attributes|payment_method|shipping_method)\]/.test( name ) ) {
				refreshChoices();
			}
			if ( name.indexOf( 'oco[payment_method]' ) === 0 ) {
				form.querySelectorAll( '[data-oco-pay-detail]' ).forEach( function ( detail ) {
					detail.hidden = detail.getAttribute( 'data-oco-pay-detail' ) !== target.value;
				} );
			}
			if ( /^oco\[(qty|attributes|group|shipping_method|payment_method)/.test( name ) || /^oco\[fields\]\[(country|state|postcode|city)\]/.test( name ) ) {
				quoteSoon( 0 );
			}
			var field = target.closest( '.oco-field--error' );
			if ( field && String( target.value || '' ).trim() !== '' ) {
				field.classList.remove( 'oco-field--error' );
				target.removeAttribute( 'aria-invalid' );
				var error = field.querySelector( '.oco-field__error' );
				if ( error ) {
					error.hidden = true;
				}
			}
		} );

		form.addEventListener( 'input', function ( event ) {
			if ( /^oco\[fields\]\[postcode\]/.test( event.target.name || '' ) ) {
				quoteSoon( 700 );
			}
		} );

		if ( ! sessionReady ) {
			form.addEventListener( 'focusin', function once() {
				form.removeEventListener( 'focusin', once );
				refreshSession();
			} );
		}

		if ( sync ) {
			var cartForm = pageCartForm( form );
			if ( cartForm ) {
				cartForm.addEventListener( 'change', function () {
					quoteSoon( 50 );
				} );
				if ( window.jQuery ) {
					window.jQuery( cartForm ).on( 'found_variation reset_data', function () {
						quoteSoon( 50 );
					} );
				}
			}
			quoteSoon( 0 );
		}

		// WooCommerce order source tracking ("Origin" in the orders list): fill its inputs in our form too.
		function fillAttribution() {
			var api = window.wc_order_attribution;
			if ( ! api || typeof api.getAttributionData !== 'function' ) {
				return;
			}
			form.querySelectorAll( 'wc-order-attribution-inputs' ).forEach( function ( el ) {
				el.values = api.getAttributionData();
			} );
		}
		fillAttribution();
		form.addEventListener( 'oneclickorder:beforesubmit', fillAttribution );

		refreshChoices();
		form._oco = { quote: quote, refreshChoices: refreshChoices };
		emit( form, 'ready', { form: form } );
		return form._oco;
	}

	/* ----------------------------- *
	 * Start                         *
	 * ----------------------------- */

	document.addEventListener( 'click', function ( event ) {
		var close = event.target.closest( '[data-oco-close]' );
		if ( close ) {
			event.preventDefault();
			closeModal();
			return;
		}
		var button = event.target.closest( '[data-oco-open]' );
		if ( ! button || event.ctrlKey || event.metaKey || event.shiftKey || event.button > 0 ) {
			return;
		}
		if ( getModal() ) {
			event.preventDefault();
			openFor( button );
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Escape' ) {
			closeModal();
		}
		trapFocus( event );
	} );

	function start() {
		document.querySelectorAll( 'form[data-oco-form]' ).forEach( function ( form ) {
			if ( ! form.closest( '[data-oco-modal]' ) ) {
				initForm( form );
			}
		} );
		// "Preview on a product" link in the settings opens the popup straight away.
		if ( window.location.hash === '#oco-open' ) {
			var first = document.querySelector( '[data-oco-open]' );
			if ( first && getModal() ) {
				openFor( first );
			}
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}

	window.oneclickorderApi = { open: openFor, close: closeModal, initForm: initForm };
}() );
