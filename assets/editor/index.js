/**
 * Editor fuer die drei ausstello-Bloecke. Gerendert wird serverseitig
 * (render_callback), hier nur Seitenleiste und Vorschau.
 */
import { registerBlockType } from '@wordpress/blocks';

import liste from '../../blocks/liste/block.json';
import teaser from '../../blocks/teaser/block.json';
import detail from '../../blocks/detail/block.json';
import { ListEdit, TeaserEdit, DetailEdit } from './edit';

const save = () => null;

registerBlockType( liste, { edit: ListEdit, save } );
registerBlockType( teaser, { edit: TeaserEdit, save } );
registerBlockType( detail, { edit: DetailEdit, save } );
