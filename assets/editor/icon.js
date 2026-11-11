/**
 * Das ausstello-Zeichen (kleines "a" aus der Schrift des Backends, Rethink Sans 800,
 * wie im Backend-Menue und im Favicon) - gleicher Pfad wie assets/icon.svg (dort mit mehr Rand fuers Admin-Menue).
 */
import { createElement } from '@wordpress/element';
import { SVG, Path } from '@wordpress/primitives';

export const BRAND_COLOR = '#8AD610';

export const ausstelloSvg = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 560 560">
		<Path
			transform="matrix(1 0 0 -1 2 528)"
			d="M180 -12Q137 -12 100.0 5.5Q63 23 40.5 56.5Q18 90 18 138Q18 193 47.0 227.5Q76 262 124.5 278.0Q173 294 231 294H343Q343 320 334.0 340.0Q325 360 307.0 371.5Q289 383 262 383Q234 383 211.0 371.0Q188 359 182 330H33Q37 385 70.0 424.5Q103 464 154.5 486.0Q206 508 265 508Q334 508 386.5 482.5Q439 457 468.0 409.5Q497 362 497 295V168Q497 146 503.5 134.0Q510 122 538 122V0Q490 0 458.0 6.0Q426 12 404.0 28.5Q382 45 364 77Q331 33 286.0 10.5Q241 -12 180 -12ZM234 106Q263 106 287.5 118.5Q312 131 327.0 154.0Q342 177 342 206V212H247Q227 212 210.0 206.5Q193 201 183.0 189.5Q173 178 173 158Q173 129 192.0 117.5Q211 106 234 106Z"
		/>
	</SVG>
);

/** Fuer registerBlockType: Zeichen in der Markenfarbe */
export const ausstelloIcon = { src: ausstelloSvg, foreground: BRAND_COLOR };
