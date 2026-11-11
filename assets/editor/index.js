/**
 * Editor fuer die drei ausstello-Bloecke. Gerendert wird serverseitig
 * (render_callback), hier nur Seitenleiste und Vorschau.
 */
import { registerBlockType, updateCategory } from '@wordpress/blocks';

import liste from '../../blocks/liste/block.json';
import teaser from '../../blocks/teaser/block.json';
import detail from '../../blocks/detail/block.json';
import { ListEdit, TeaserEdit, DetailEdit } from './edit';
import { ausstelloIcon } from './icon';

const save = () => null;

registerBlockType( liste, { edit: ListEdit, save, icon: ausstelloIcon } );
registerBlockType( teaser, { edit: TeaserEdit, save, icon: ausstelloIcon } );
registerBlockType( detail, { edit: DetailEdit, save, icon: ausstelloIcon } );
updateCategory( 'ausstello', { icon: ausstelloIcon } );
