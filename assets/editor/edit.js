// JSX klassisch ueber createElement: react-jsx-runtime gibt es erst ab WordPress 6.6
import { createElement, Fragment, useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { BlockIcon, useBlockProps } from '@wordpress/block-editor';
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
 * Das Ausgabe-Skript des Backends im Dokument der Vorschau (meist das Editor-iframe),
 * damit die Filterleiste aussieht wie auf der Seite (Aufklappfelder statt nativer
 * Listen). Adressen aus EditorAssets (window.ausstelloEditor.modules); ohne sie
 * (Editor-Vorschau im ausstello-Design aus, Backend nicht erreichbar) bleibt es beim
 * Zustand ohne JS. Jedes Modul nur einmal je Dokument; nach jedem Neuzeichnen der
 * Vorschau richtet ausstello:scan das neue HTML ein (je Wurzel nur einmal).
 *
 * @param {HTMLElement|null} container Vorschau-Container
 */
function useBackendScript( container ) {
	useEffect( () => {
		const modules = window.ausstelloEditor?.modules ?? [];
		if ( ! container || modules.length === 0 ) {
			return undefined;
		}
		const doc = container.ownerDocument;
		modules.forEach( ( src ) => {
			if ( [ ...doc.querySelectorAll( 'script[data-ausstello-preview]' ) ].some( ( script ) => script.src === src ) ) {
				return;
			}
			const script = doc.createElement( 'script' );
			script.type = 'module';
			script.src = src;
			script.dataset.ausstelloPreview = '';
			doc.head.appendChild( script );
		} );

		const view = doc.defaultView;
		let frame = 0;
		const scan = () => {
			view.cancelAnimationFrame( frame );
			frame = view.requestAnimationFrame( () => doc.dispatchEvent( new view.Event( 'ausstello:scan' ) ) );
		};
		const observer = new view.MutationObserver( scan );
		observer.observe( container, { childList: true, subtree: true } );
		scan();

		return () => {
			observer.disconnect();
			view.cancelAnimationFrame( frame );
		};
	}, [ container ] );
}

/**
 * Vorschau ohne Interaktion: Links, Filterformular, Aufklappfelder und Blaettern
 * reagieren im Editor nicht (inert, keine Zeigerereignisse), ein Klick waehlt nur
 * den Block aus.
 */
function Preview( { name, attributes } ) {
	const [ container, setContainer ] = useState( null );
	useBackendScript( container );

	return (
		<div { ...useBlockProps() }>
			<div ref={ setContainer } style={ { pointerEvents: 'none' } } inert="">
				<ServerSideRender block={ name } attributes={ attributes } />
			</div>
		</div>
	);
}

/**
 * Seitenleiste der Liste. Gerendert ueber withInspectorFirst (index.js), nicht im
 * Edit, damit sie vor den Panels von Themes und Plugins steht.
 */
export function ListInspector( { attributes, setAttributes } ) {
	return (
		<>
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
		</>
	);
}

/** Seitenleiste der Teaser-Liste, siehe ListInspector. */
export function TeaserInspector( { attributes, setAttributes } ) {
	return (
		<>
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
		</>
	);
}

export function ListEdit( { name, attributes } ) {
	return <Preview name={ name } attributes={ attributes } />;
}

export function TeaserEdit( { name, attributes } ) {
	return <Preview name={ name } attributes={ attributes } />;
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
