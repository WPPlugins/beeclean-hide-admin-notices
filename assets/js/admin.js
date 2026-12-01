/**
 * BeeClean admin behaviour.
 *
 * Adds confirmation prompts to the destructive links on the BeeClean screens.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var strings = window.beecleanL10n || {};

		function confirmOn( selector, message ) {
			var links = document.querySelectorAll( selector );
			var index;

			if ( ! message ) {
				return;
			}

			for ( index = 0; index < links.length; index++ ) {
				links[ index ].addEventListener( 'click', function ( event ) {
					if ( ! window.confirm( message ) ) {
						event.preventDefault();
					}
				} );
			}
		}

		confirmOn( '.beeclean-clear', strings.confirmClear );
		confirmOn( '.beeclean-delete', strings.confirmDelete );
	} );
}() );
