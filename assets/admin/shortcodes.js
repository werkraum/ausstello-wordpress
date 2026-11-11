/**
 * Shortcode-Generator: Felder je Art ein- und ausblenden, Shortcodes kopieren.
 * Ohne Build-Schritt, ohne Abhaengigkeiten.
 */
( function () {
	const form = document.querySelector( '.ausstello-generator' );

	const update = () => {
		const checked = form.querySelector( 'input[name="type"]:checked' );
		const type = checked ? checked.value : 'list';
		form.querySelectorAll( '[data-ausstello-for]' ).forEach( ( el ) => {
			const visible = el.dataset.ausstelloFor.split( ' ' ).includes( type );
			el.hidden = ! visible;
			el.querySelectorAll( 'input' ).forEach( ( input ) => {
				// Nur Felder der gewaehlten Art gehen mit (zwei Felder per_page)
				if ( input.closest( '[data-ausstello-for]' ) === el ) {
					input.disabled = ! visible;
				}
			} );
		} );
	};

	if ( form ) {
		form.addEventListener( 'change', ( event ) => {
			if ( event.target.name === 'type' ) {
				update();
			}
		} );
		update();
	}

	document.addEventListener( 'click', async ( event ) => {
		const button = event.target.closest( '[data-ausstello-copy]' );
		if ( ! button ) {
			return;
		}
		const field = document.getElementById( button.dataset.ausstelloCopy );
		const label = button.textContent;
		try {
			await navigator.clipboard.writeText( field.value );
		} catch ( e ) {
			// Ohne Clipboard-API (z. B. ohne HTTPS): markieren und Kopierbefehl
			field.select();
			document.execCommand( 'copy' );
		}
		button.textContent = 'Kopiert';
		setTimeout( () => ( button.textContent = label ), 1500 );
	} );
} )();
