/**
 * JGXDev Conversational Lead Forms builder: mounts the React app inside the form edit screen.
 */
import { createRoot } from '@wordpress/element';
import App from './App';
import './style.scss';

function mount() {
	const root = document.getElementById( 'jgxlead-builder-root' );
	const input = document.getElementById( 'jgxlead-config' );
	if ( ! root || ! input ) {
		return;
	}
	let initial;
	try {
		initial = JSON.parse( input.value );
	} catch ( e ) {
		initial = null;
	}
	createRoot( root ).render( <App initial={ initial } input={ input } /> );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', mount );
} else {
	mount();
}
