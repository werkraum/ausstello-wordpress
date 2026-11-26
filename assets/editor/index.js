/**
 * Editor fuer die drei ausstello-Bloecke. Gerendert wird serverseitig
 * (render_callback), hier nur Seitenleiste und Vorschau.
 */
import { createElement, Fragment } from '@wordpress/element';
import { registerBlockType, updateCategory } from '@wordpress/blocks';
import { InspectorControls } from '@wordpress/block-editor';
import { createHigherOrderComponent } from '@wordpress/compose';
import { addFilter } from '@wordpress/hooks';

import liste from '../../blocks/liste/block.json';
import teaser from '../../blocks/teaser/block.json';
import detail from '../../blocks/detail/block.json';
import { ListEdit, TeaserEdit, DetailEdit, ListInspector, TeaserInspector } from './edit';
import { ausstelloIcon } from './icon';

const save = () => null;

registerBlockType( liste, { edit: ListEdit, save, icon: ausstelloIcon } );
registerBlockType( teaser, { edit: TeaserEdit, save, icon: ausstelloIcon } );
registerBlockType( detail, { edit: DetailEdit, save, icon: ausstelloIcon } );
updateCategory( 'ausstello', { icon: ausstelloIcon } );

const INSPECTORS = {
	[ liste.name ]: ListInspector,
	[ teaser.name ]: TeaserInspector,
};

/**
 * Die ausstello-Einstellungen stehen oben in der Seitenleiste und bleiben beisammen,
 * auch wenn Themes oder Plugins eigene Panels an jeden Block haengen:
 *
 * - Die Panels der Seitenleiste erscheinen in der Reihenfolge, in der sie eingehaengt
 *   werden. Dieser Filter liegt (hohe Prioritaet) aussen um alle anderen und haengt
 *   unsere Panels vor dem Block ein, also vor denen der anderen Filter.
 * - Alles steckt in einem Element: Panels, die erst spaeter dazukommen (Vorauswahl
 *   nach dem Laden der Optionen), haengt WordPress sonst ans Ende der Seitenleiste,
 *   hinter fremde Panels.
 *
 * Gruppen wie „Erweitert“ setzt WordPress selbst darunter.
 */
const withInspectorFirst = createHigherOrderComponent(
	( BlockEdit ) => ( props ) => {
		const Inspector = INSPECTORS[ props.name ];
		if ( ! Inspector ) {
			return <BlockEdit { ...props } />;
		}
		return (
			<>
				<InspectorControls>
					<div className="ausstello-inspector">
						<Inspector attributes={ props.attributes } setAttributes={ props.setAttributes } />
					</div>
				</InspectorControls>
				<BlockEdit { ...props } />
			</>
		);
	},
	'withAusstelloInspectorFirst'
);

addFilter( 'editor.BlockEdit', 'ausstello/inspector-first', withInspectorFirst, 1000000 );
