/**
 * One Click Order — settings screen: tabs, rows that depend on other choices, unsaved-changes hint.
 */
( function () {
	'use strict';

	var form = document.querySelector( '[data-oco-settings]' );
	if ( ! form ) {
		return;
	}
	document.documentElement.classList.add( 'oco-js' );

	var tabs = Array.prototype.slice.call( document.querySelectorAll( '[data-oco-tab]' ) );
	var panels = Array.prototype.slice.call( document.querySelectorAll( '[data-oco-panel]' ) );
	var current = form.querySelector( '[data-oco-current-tab]' );
	var bar = form.querySelector( '[data-oco-savebar]' );
	var dirty = false;

	function activate( id, focus ) {
		if ( ! tabs.some( function ( tab ) {
			return tab.getAttribute( 'data-oco-tab' ) === id;
		} ) ) {
			id = tabs.length ? tabs[ 0 ].getAttribute( 'data-oco-tab' ) : '';
		}
		tabs.forEach( function ( tab ) {
			var on = tab.getAttribute( 'data-oco-tab' ) === id;
			tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			tab.tabIndex = on ? 0 : -1;
			if ( on && focus ) {
				tab.focus();
			}
		} );
		panels.forEach( function ( panel ) {
			panel.hidden = panel.getAttribute( 'data-oco-panel' ) !== id;
		} );
		if ( current ) {
			current.value = id;
		}
		// Tabs that only show information (like Pro) do not need a save button.
		var panel = document.querySelector( '[data-oco-panel="' + id + '"]' );
		if ( bar ) {
			bar.hidden = !! ( panel && ! panel.querySelector( 'input:not([type=hidden]), select, textarea' ) );
		}
	}

	tabs.forEach( function ( tab, index ) {
		tab.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			var id = tab.getAttribute( 'data-oco-tab' );
			activate( id );
			if ( window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + id );
			}
		} );
		tab.addEventListener( 'keydown', function ( event ) {
			var next = null;
			if ( event.key === 'ArrowRight' ) {
				next = tabs[ ( index + 1 ) % tabs.length ];
			} else if ( event.key === 'ArrowLeft' ) {
				next = tabs[ ( index - 1 + tabs.length ) % tabs.length ];
			}
			if ( next ) {
				event.preventDefault();
				next.click();
				next.focus();
			}
		} );
	} );

	activate( window.location.hash.replace( '#', '' ) );
	window.addEventListener( 'hashchange', function () {
		activate( window.location.hash.replace( '#', '' ) );
	} );

	// Rows shown only for a given choice: data-oco-show-when="key=value".
	function watchedValue( key ) {
		var checked = form.querySelector( '[data-oco-watch="' + key + '"]:checked' );
		return checked ? checked.value : '';
	}

	function applyConditions() {
		form.querySelectorAll( '[data-oco-show-when]' ).forEach( function ( row ) {
			var rule = row.getAttribute( 'data-oco-show-when' ).split( '=' );
			row.hidden = watchedValue( rule[ 0 ] ) !== rule[ 1 ];
		} );
		form.querySelectorAll( '[data-oco-show-when-not]' ).forEach( function ( row ) {
			var rule = row.getAttribute( 'data-oco-show-when-not' ).split( '=' );
			row.hidden = watchedValue( rule[ 0 ] ) === rule[ 1 ];
		} );
		form.querySelectorAll( '[data-oco-field-show]' ).forEach( function ( show ) {
			var required = show.closest( 'tr' ).querySelector( '[data-oco-field-required]' );
			if ( required ) {
				required.disabled = ! show.checked;
			}
		} );
	}

	form.addEventListener( 'change', applyConditions );
	applyConditions();

	// Unsaved changes.
	var hint = document.createElement( 'span' );
	hint.className = 'oco-savebar__dirty';
	hint.hidden = true;
	hint.textContent = ( window.oneclickorderAdmin && window.oneclickorderAdmin.unsaved ) || 'You have unsaved changes.';
	if ( bar ) {
		bar.appendChild( hint );
	}

	function markDirty() {
		dirty = true;
		hint.hidden = false;
	}
	form.addEventListener( 'input', markDirty );
	form.addEventListener( 'change', markDirty );
	form.addEventListener( 'submit', function () {
		dirty = false;
	} );
	window.addEventListener( 'beforeunload', function ( event ) {
		if ( dirty ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );
}() );
