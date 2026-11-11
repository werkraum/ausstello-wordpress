// JSX klassisch ueber createElement: react-jsx-runtime gibt es erst ab WordPress 6.6
import { createElement, Fragment } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { CheckboxControl, PanelBody, ToggleControl } from '@wordpress/components';

/**
 * Mehrfachauswahl als Checkboxen; Orte unter ihrem Bereich eingerueckt (depth).
 * Ids, die es im Backend nicht (mehr) gibt, bleiben gespeichert und werden
 * angezeigt, damit sie sich abwaehlen lassen.
 */
function IdList( { label, options, selected, onChange } ) {
	const known = new Set( options.map( ( option ) => option.id ) );
	const unknown = selected.filter( ( id ) => ! known.has( id ) );
	const toggle = ( id, checked ) =>
		onChange( checked ? [ ...selected, id ] : selected.filter( ( value ) => value !== id ) );

	return (
		<fieldset className="ausstello-preset-list" style={ { margin: '0 0 1.5em', padding: 0, border: 0 } }>
			<legend style={ { fontWeight: 600, marginBottom: '0.5em', textTransform: 'uppercase', fontSize: '11px' } }>{ label }</legend>
			<div style={ { maxHeight: '14em', overflowY: 'auto' } }>
				{ options.map( ( option ) => (
					<div key={ option.id } style={ { paddingLeft: `${ option.depth * 1.25 }em` } }>
						<CheckboxControl
							label={ option.name }
							checked={ selected.includes( option.id ) }
							onChange={ ( checked ) => toggle( option.id, checked ) }
							__nextHasNoMarginBottom
						/>
					</div>
				) ) }
				{ unknown.map( ( id ) => (
					<CheckboxControl
						key={ id }
						label={ sprintf( __( 'Unbekannt (Id %d)', 'ausstello' ), id ) }
						checked
						onChange={ () => toggle( id, false ) }
						__nextHasNoMarginBottom
					/>
				) ) }
			</div>
		</fieldset>
	);
}

/**
 * Vorauswahl einer Art: "nur diese", "alle müssen zutreffen", "ausschließen".
 */
export default function PresetControl( { label, name, options, attributes, setAttributes } ) {
	const ids = attributes[ `preset${ name }` ] || [];
	const exclude = attributes[ `exclude${ name }` ] || [];
	const count = ids.length + exclude.length;

	return (
		<PanelBody
			title={ count > 0 ? sprintf( __( 'Vorauswahl: %1$s (%2$d)', 'ausstello' ), label, count ) : sprintf( __( 'Vorauswahl: %s', 'ausstello' ), label ) }
			initialOpen={ false }
		>
			{ options.length === 0 && ids.length + exclude.length === 0 ? (
				<p>{ __( 'Keine Werte vorhanden.', 'ausstello' ) }</p>
			) : (
				<>
					<IdList
						label={ __( 'Nur diese', 'ausstello' ) }
						options={ options }
						selected={ ids }
						onChange={ ( value ) => setAttributes( { [ `preset${ name }` ]: value } ) }
					/>
					{ ids.length > 1 && (
						<ToggleControl
							label={ __( 'Alle müssen zutreffen', 'ausstello' ) }
							help={ __( 'Aus: Termine mit mindestens einem der Werte. An: nur Termine mit allen.', 'ausstello' ) }
							checked={ attributes[ `preset${ name }And` ] }
							onChange={ ( value ) => setAttributes( { [ `preset${ name }And` ]: value } ) }
							__nextHasNoMarginBottom
						/>
					) }
					<hr style={ { margin: '0 0 1.25em' } } />
					<IdList
						label={ __( 'Ausschließen', 'ausstello' ) }
						options={ options }
						selected={ exclude }
						onChange={ ( value ) => setAttributes( { [ `exclude${ name }` ]: value } ) }
					/>
				</>
			) }
		</PanelBody>
	);
}
