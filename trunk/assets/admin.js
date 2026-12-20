( function () {
	'use strict';

	function legacyCopy( text ) {
		var area = document.createElement( 'textarea' );
		area.value = text;
		area.setAttribute( 'readonly', '' );
		area.style.position = 'fixed';
		area.style.top = '-1000px';
		area.style.opacity = '0';
		document.body.appendChild( area );
		area.focus();
		area.select();

		var copied = false;
		try {
			copied = document.execCommand( 'copy' );
		} catch ( error ) {
			copied = false;
		}

		document.body.removeChild( area );
		return copied;
	}

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text ).catch( function () {
				if ( ! legacyCopy( text ) ) {
					throw new Error( 'copy-failed' );
				}
			} );
		}

		if ( legacyCopy( text ) ) {
			return Promise.resolve();
		}

		return Promise.reject( new Error( 'copy-failed' ) );
	}

	function focusOpener( modal ) {
		var opener = modal._wcsowcOpener || null;
		modal._wcsowcOpener = null;

		if ( opener && typeof opener.focus === 'function' && document.contains( opener ) ) {
			opener.focus();
		}
	}

	function openModal( modal, opener ) {
		if ( modal.open ) {
			return;
		}

		modal._wcsowcOpener = opener || null;

		if ( typeof modal.showModal === 'function' ) {
			modal.showModal();
		} else {
			modal.setAttribute( 'open', '' );
		}
	}

	function closeModal( modal ) {
		if ( typeof modal.close === 'function' ) {
			modal.close();
		} else {
			modal.removeAttribute( 'open' );
		}

		focusOpener( modal );
	}

	function setupModal( modal ) {
		var copyStatus = modal.querySelector( '.wcsowc-copy-status' );
		var copiedLabel = modal.getAttribute( 'data-copied-label' ) || 'Copiado!';
		var copyErrorLabel = modal.getAttribute( 'data-copy-error-label' ) || '';

		modal.addEventListener( 'click', function ( event ) {
			if ( event.target === modal ) {
				closeModal( modal );
			}
		} );

		modal.addEventListener( 'close', function () {
			focusOpener( modal );
		} );

		modal.querySelectorAll( '.wcsowc-modal-close' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				closeModal( modal );
			} );
		} );

		modal.querySelectorAll( '.wcsowc-copy-button' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var targetId = button.getAttribute( 'data-copy-target' );
				var target = targetId ? document.getElementById( targetId ) : null;

				if ( ! target || ! copyStatus ) {
					return;
				}

				var originalLabel = button.getAttribute( 'data-original-label' ) || button.textContent;
				button.setAttribute( 'data-original-label', originalLabel );
				copyStatus.classList.remove( 'is-error' );

				copyText( target.value ).then( function () {
					button.textContent = copiedLabel;
					copyStatus.textContent = copiedLabel;

					window.setTimeout( function () {
						button.textContent = originalLabel;
						copyStatus.textContent = '';
					}, 2000 );
				} ).catch( function () {
					button.textContent = originalLabel;
					copyStatus.textContent = copyErrorLabel;
					copyStatus.classList.add( 'is-error' );
					target.focus();
					target.select();
				} );
			} );
		} );
	}

	function setupModals() {
		document.querySelectorAll( '.wcsowc-modal' ).forEach( setupModal );

		document.addEventListener( 'click', function ( event ) {
			var opener = event.target && typeof event.target.closest === 'function'
				? event.target.closest( '.wcsowc-pix-open' )
				: null;

			if ( ! opener ) {
				return;
			}

			var modalId = opener.getAttribute( 'aria-controls' );
			var modal = modalId ? document.getElementById( modalId ) : null;

			if ( ! modal ) {
				return;
			}

			event.preventDefault();
			openModal( modal, opener );
		} );
	}

	function setupNotice( notice ) {
		var isDismissing = false;

		function showDismissError() {
			var error = notice.querySelector( '.wcsowc-notice-error' );
			if ( ! error ) {
				error = document.createElement( 'span' );
				error.className = 'wcsowc-notice-error';
				error.setAttribute( 'role', 'alert' );
				notice.appendChild( error );
			}
			error.textContent = notice.getAttribute( 'data-dismiss-error-label' ) || '';
		}

		function dismissNotice( trigger ) {
			if ( isDismissing ) {
				return;
			}

			var ajaxUrl = notice.getAttribute( 'data-ajax-url' );
			var nonce = notice.getAttribute( 'data-nonce' );

			if ( ! ajaxUrl || ! nonce || typeof window.fetch !== 'function' || typeof window.FormData !== 'function' ) {
				showDismissError();
				return;
			}

			isDismissing = true;

			var dismissButton = notice.querySelector( '.wcsowc-donation-dismiss' );
			if ( dismissButton ) {
				dismissButton.disabled = true;
			}
			if ( trigger ) {
				trigger.disabled = true;
			}

			var body = new FormData();
			body.append( 'action', 'wcsowc_dismiss_donation_notice' );
			body.append( 'nonce', nonce );

			window.fetch( ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: body
			} ).then( function ( response ) {
				return response.json();
			} ).then( function ( payload ) {
				if ( ! payload || ! payload.success ) {
					throw new Error( 'dismiss-failed' );
				}

				notice.style.transition = 'opacity 0.2s ease';
				notice.style.opacity = '0';

				window.setTimeout( function () {
					if ( notice.parentNode ) {
						notice.parentNode.removeChild( notice );
					}
				}, 200 );
			} ).catch( function () {
				isDismissing = false;
				if ( dismissButton ) {
					dismissButton.disabled = false;
				}
				if ( trigger ) {
					trigger.disabled = false;
				}
				showDismissError();
			} );
		}

		notice.addEventListener( 'click', function ( event ) {
			var trigger = event.target.closest( '.notice-dismiss, .wcsowc-donation-dismiss' );

			if ( ! trigger || ! notice.contains( trigger ) ) {
				return;
			}

			event.preventDefault();
			event.stopPropagation();
			dismissNotice( trigger );
		}, true );
	}

	function init() {
		setupModals();
		document.querySelectorAll( '.wcsowc-donation-notice' ).forEach( setupNotice );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
