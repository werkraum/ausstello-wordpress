// JSX klassisch ueber createElement: react-jsx-runtime gibt es erst ab WordPress 6.6
import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { BlockIcon, InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, Placeholder, RangeControl, ToggleControl, Notice, Spinner } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

import PresetControl from './components/PresetControl';
import useOptions from './components/useOptions';
import { ausstelloIcon } from './icon';

/** Vorauswahl-Arten: Schluessel aus /optionen, Namensteil der Attribute, Beschriftung */
export const PRESET_TYPES = [
	{ key: 'locations', name: 'Locations', label: __( 'Orte', 'ausstello' ) },
	{ key: 'tags', name: 'Tags', label: __( 'Tags', 'ausstello' ) },
	{ key: 'primary_category', name: 'PrimaryCategory', label: __( 'Hauptkategorien', 'ausstello' ) },
	{ key: 'secondary_category', name: 'SecondaryCategory', label: __( 'Nebenkategorien', 'ausstello' ) },
];

function PresetPanels( { attributes, setAttributes } ) {
	const options = useOptions();

	if ( options === null ) {
		return (
			<PanelBody title={ __( 'Vorauswahl', 'ausstello' ) }>
				<Spinner />
			</PanelBody>
		);
	}

	return (
		<>
			{ ! options.available && (
				<Notice status="warning" isDismissible={ false }>
					{ __( 'Die Auswahl ist gerade nicht verfügbar (ausstello-Backend nicht erreichbar). Gespeicherte Einstellungen bleiben erhalten.', 'ausstello' ) }
				</Notice>
			) }
			{ PRESET_TYPES.map( ( type ) => (
				<PresetControl
					key={ type.key }
					label={ type.label }
					name={ type.name }
					options={ options[ type.key ] || [] }
					attributes={ attributes }
					setAttributes={ setAttributes }
				/>
			) ) }
		</>
	);
}

/**
 * Vorschau ohne Interaktion: Links, Filterformular und Blaettern reagieren im
 * Editor nicht, ein Klick waehlt nur den Block aus.
 */
function Preview( { name, attributes } ) {
	return (
		<div { ...useBlockProps() }>
			<div style={ { pointerEvents: 'none' } } inert="">
				<ServerSideRender block={ name } attributes={ attributes } />
			</div>
		</div>
	);
}

export function ListEdit( { name, attributes, setAttributes } ) {
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Darstellung', 'ausstello' ) }>
					<RangeControl
						label={ __( 'Termine pro Seite', 'ausstello' ) }
						min={ 10 }
						max={ 50 }
						value={ attributes.perPage }
						onChange={ ( perPage ) => setAttributes( { perPage: perPage ?? 10 } ) }
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Filterleiste ausblenden', 'ausstello' ) }
						checked={ attributes.hideFilterbar }
						onChange={ ( hideFilterbar ) => setAttributes( { hideFilterbar } ) }
						__nextHasNoMarginBottom
					/>
				</PanelBody>
				<PresetPanels attributes={ attributes } setAttributes={ setAttributes } />
			</InspectorControls>
			<Preview name={ name } attributes={ attributes } />
		</>
	);
}

export function TeaserEdit( { name, attributes, setAttributes } ) {
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Darstellung', 'ausstello' ) }>
					<RangeControl
						label={ __( 'Anzahl', 'ausstello' ) }
						min={ 1 }
						max={ 24 }
						value={ attributes.perPage }
						onChange={ ( perPage ) => setAttributes( { perPage: perPage ?? 3 } ) }
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
				</PanelBody>
				<PresetPanels attributes={ attributes } setAttributes={ setAttributes } />
			</InspectorControls>
			<Preview name={ name } attributes={ attributes } />
		</>
	);
}

export function DetailEdit() {
	return (
		<div { ...useBlockProps() }>
			<Placeholder
				icon={ <BlockIcon icon={ ausstelloIcon } /> }
				label={ __( 'ausstello Detail-Seite', 'ausstello' ) }
				instructions={ __( 'Hier erscheint der Termin, der über die Adresse dieser Seite aufgerufen wird (…/<termin>). Ohne Termin in der Adresse ist die Seite ein 404.', 'ausstello' ) }
			/>
		</div>
	);
}
