import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';

/** Einmal je Editor-Sitzung laden, alle Bloecke teilen sich die Antwort. */
let request = null;

const UNAVAILABLE = {
	available: false,
	locations: [],
	tags: [],
	primary_category: [],
	secondary_category: [],
};

/**
 * Werte fuer die Vorauswahl aus ausstello/v1/optionen; null, solange sie laden.
 */
export default function useOptions() {
	const [ options, setOptions ] = useState( null );

	useEffect( () => {
		let active = true;
		if ( request === null ) {
			request = apiFetch( { path: '/ausstello/v1/optionen' } ).catch( () => {
				request = null;
				return UNAVAILABLE;
			} );
		}
		request.then( ( result ) => active && setOptions( result ) );
		return () => {
			active = false;
		};
	}, [] );

	return options;
}
