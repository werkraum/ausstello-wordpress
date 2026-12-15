/**
 * Einstellungsseite: Zugangsdaten (Basic Auth) erst nach dem Haken zeigen, beliebig
 * viele „Weitere ausstello-Seiten“ vor dem Speichern anlegen und entfernen.
 * Ohne JavaScript bleibt alles sichtbar und es gibt eine leere Zeile wie bisher.
 * Ohne Build-Schritt, ohne Abhaengigkeiten.
 */
( function () {
	document.querySelectorAll( '[data-ausstello-toggle]' ).forEach( ( checkbox ) => {
		const target = document.getElementById( checkbox.dataset.ausstelloToggle );
		if ( ! target ) {
			return;
		}
		const update = () => {
			target.hidden = ! checkbox.checked;
		};
		checkbox.addEventListener( 'change', update );
		update();
	} );

	const rows = document.querySelector( '.ausstello-extra-rows' );
	const template = document.querySelector( '.ausstello-extra-template' );
	const add = document.querySelector( '.ausstello-extra-add' );
	if ( ! rows || ! template || ! add ) {
		return;
	}

	// Neue Zeilen bekommen eine Nummer, die es noch nicht gibt; der Server nummeriert neu.
	let next = rows.querySelectorAll( '.ausstello-extra-row' ).length;
	const showRemove = ( row ) => {
		const button = row.querySelector( '.ausstello-extra-remove' );
		if ( button ) {
			button.hidden = false;
		}
	};

	rows.querySelectorAll( '.ausstello-extra-row' ).forEach( showRemove );
	add.hidden = false;

	add.addEventListener( 'click', () => {
		const html = template.innerHTML.replaceAll( '__i__', String( next++ ) );
		const holder = document.createElement( 'div' );
		holder.innerHTML = html;
		const row = holder.firstElementChild;
		showRemove( row );
		rows.appendChild( row );
		row.querySelector( 'select' ).focus();
	} );

	rows.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '.ausstello-extra-remove' );
		if ( ! button ) {
			return;
		}
		button.closest( '.ausstello-extra-row' ).remove();
		if ( ! rows.querySelector( '.ausstello-extra-row' ) ) {
			add.click();
		}
		add.focus();
	} );
} )();
