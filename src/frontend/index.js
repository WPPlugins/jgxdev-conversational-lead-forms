/**
 * JGXDev Conversational Lead Forms front end: conversational, one-question-at-a-time forms.
 */
import './style.scss';
import { createField, isEmpty } from './fields';

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const PHONE_RE = /^[0-9 +().-]{6,20}$/;

function el( tag, className, text ) {
	const node = document.createElement( tag );
	if ( className ) {
		node.className = className;
	}
	if ( text !== undefined ) {
		node.textContent = text;
	}
	return node;
}

class JGXLeadForm {
	constructor( root ) {
		this.root = root;
		this.config = JSON.parse( root.dataset.jgxlead );
		this.i18n = this.config.i18n;
		this.answers = {};
		this.steps = [];
		this.index = 0;
		this.busy = false;
		this.build();
	}

	build() {
		const { config } = this;
		this.root.textContent = '';

		this.shell = el( 'div', 'jgxlead-shell' );
		this.progress = el( 'div', 'jgxlead-progress' );
		this.progressBar = el( 'div', 'jgxlead-progress__bar' );
		this.progress.appendChild( this.progressBar );
		this.progress.setAttribute( 'role', 'progressbar' );
		this.progress.setAttribute( 'aria-valuemin', '0' );
		this.progress.setAttribute( 'aria-valuemax', '100' );

		this.stage = el( 'div', 'jgxlead-stage' );
		this.stage.setAttribute( 'aria-live', 'polite' );

		// Honeypot. The name must not look like a real field ("website", "email"…)
		// or browser autofill / password managers fill it and the server rejects
		// the submission. Hidden with display:none so autofill skips it entirely.
		this.honeypot = el( 'input', 'jgxlead-hp' );
		this.honeypot.type = 'text';
		this.honeypot.name = 'jgxlead_hp';
		this.honeypot.tabIndex = -1;
		this.honeypot.setAttribute( 'autocomplete', 'off' );
		this.honeypot.setAttribute( 'aria-hidden', 'true' );
		this.honeypot.setAttribute( 'data-lpignore', 'true' ); // LastPass
		this.honeypot.setAttribute( 'data-1p-ignore', '' ); // 1Password
		this.honeypot.setAttribute( 'data-bwignore', '' ); // Bitwarden
		this.honeypot.setAttribute( 'data-form-type', 'other' ); // Dashlane
		// Inline, so a stale/cached stylesheet or a theme rule can't make it autofillable.
		this.honeypot.style.setProperty( 'display', 'none', 'important' );

		if ( config.welcome && config.welcome.enabled ) {
			this.steps.push( this.buildWelcome() );
		}
		config.fields.forEach( ( field, i ) => {
			this.steps.push( this.buildQuestion( field, i ) );
		} );
		this.steps.forEach( ( step ) => this.stage.appendChild( step.node ) );

		this.nav = this.buildNav();
		this.shell.append( this.progress, this.stage, this.nav, this.honeypot );
		this.root.appendChild( this.shell );

		this.root.addEventListener( 'keydown', ( e ) => this.onKeyDown( e ) );
		this.show( 0, 'none' );
	}

	buildWelcome() {
		const { welcome } = this.config;
		const node = el( 'section', 'jgxlead-step jgxlead-step--welcome' );
		node.appendChild( el( 'h2', 'jgxlead-title', welcome.title ) );
		if ( welcome.text ) {
			node.appendChild( el( 'p', 'jgxlead-desc', welcome.text ) );
		}
		const actions = el( 'div', 'jgxlead-actions' );
		const button = el(
			'button',
			'jgxlead-button',
			welcome.button || this.i18n.next
		);
		button.type = 'button';
		button.addEventListener( 'click', () => this.next() );
		actions.append(
			button,
			el( 'span', 'jgxlead-hint', this.i18n.pressEnter )
		);
		node.appendChild( actions );
		return { node, focus: () => button.focus(), welcome: true };
	}

	buildQuestion( field, i ) {
		const isLast = i === this.config.fields.length - 1;
		const node = el( 'section', 'jgxlead-step' );
		const id = `${ this.root.id }-${ field.key }`;

		const label = el( 'label', 'jgxlead-title' );
		label.htmlFor = id;
		label.appendChild( el( 'span', 'jgxlead-counter', `${ i + 1 } →` ) );
		label.appendChild( document.createTextNode( field.label ) );
		if ( field.required ) {
			label.appendChild( el( 'span', 'jgxlead-required', ' *' ) );
		}
		node.appendChild( label );
		if ( field.description ) {
			node.appendChild( el( 'p', 'jgxlead-desc', field.description ) );
		}

		const control = createField( field, id, this.i18n, {
			onChange: ( value ) => {
				this.answers[ field.key ] = value;
				this.clearError( step );
				this.updateProgress();
			},
			onAutoAdvance: () => setTimeout( () => this.next(), 280 ),
		} );
		node.appendChild( control.node );

		const error = el( 'div', 'jgxlead-error' );
		error.setAttribute( 'role', 'alert' );
		node.appendChild( error );

		const actions = el( 'div', 'jgxlead-actions' );
		const button = el(
			'button',
			'jgxlead-button',
			isLast ? this.config.submitLabel : this.i18n.ok
		);
		button.type = 'button';
		button.addEventListener( 'click', () => this.next() );
		const hint = el(
			'span',
			'jgxlead-hint',
			field.type === 'long_text'
				? this.i18n.shiftEnter
				: this.i18n.pressEnter
		);
		actions.append( button, hint );
		node.appendChild( actions );

		const step = {
			node,
			field,
			control,
			error,
			button,
			focus: () => control.focus(),
		};
		return step;
	}

	buildNav() {
		const nav = el( 'div', 'jgxlead-nav' );
		this.prevBtn = el(
			'button',
			'jgxlead-nav__btn jgxlead-nav__btn--prev'
		);
		this.prevBtn.type = 'button';
		this.prevBtn.setAttribute( 'aria-label', this.i18n.back );
		this.prevBtn.addEventListener( 'click', () => this.prev() );
		this.nextBtn = el(
			'button',
			'jgxlead-nav__btn jgxlead-nav__btn--next'
		);
		this.nextBtn.type = 'button';
		this.nextBtn.setAttribute( 'aria-label', this.i18n.next );
		this.nextBtn.addEventListener( 'click', () => this.next() );
		nav.append( this.prevBtn, this.nextBtn );
		return nav;
	}

	show( index, direction = 'down' ) {
		const current = this.steps[ this.index ];
		const target = this.steps[ index ];
		if ( ! target ) {
			return;
		}
		if ( current && current !== target ) {
			current.node.classList.remove( 'is-active' );
			current.node.classList.add(
				direction === 'up' ? 'is-leaving-down' : 'is-leaving-up'
			);
			setTimeout(
				() =>
					current.node.classList.remove(
						'is-leaving-up',
						'is-leaving-down'
					),
				400
			);
		}
		target.node.classList.remove( 'is-leaving-up', 'is-leaving-down' );
		target.node.classList.add(
			'is-active',
			direction === 'up' ? 'from-up' : 'from-down'
		);
		setTimeout(
			() => target.node.classList.remove( 'from-up', 'from-down' ),
			400
		);
		this.index = index;
		this.prevBtn.disabled = index === 0;
		this.nextBtn.disabled = index === this.steps.length - 1;
		this.updateProgress();
		if ( direction !== 'none' ) {
			setTimeout( () => target.focus(), 50 );
		}
	}

	next() {
		if ( this.busy ) {
			return;
		}
		const step = this.steps[ this.index ];
		if ( step.field ) {
			const message = this.validate( step );
			if ( message ) {
				this.setError( step, message );
				return;
			}
		}
		if ( this.index === this.steps.length - 1 ) {
			this.submit();
			return;
		}
		this.show( this.index + 1, 'down' );
	}

	prev() {
		if ( this.index > 0 && ! this.busy ) {
			this.show( this.index - 1, 'up' );
		}
	}

	validate( step ) {
		const { field } = step;
		const value = this.answers[ field.key ];
		const { i18n } = this;
		if ( isEmpty( value ) ) {
			return field.required ? i18n.required : '';
		}
		if ( field.type === 'email' && ! EMAIL_RE.test( value ) ) {
			return i18n.invalidEmail;
		}
		if ( field.type === 'phone' && ! PHONE_RE.test( value ) ) {
			return i18n.invalidPhone;
		}
		if ( field.type === 'number' && Number.isNaN( Number( value ) ) ) {
			return i18n.invalidNum;
		}
		return '';
	}

	setError( step, message ) {
		step.error.textContent = message;
		step.node.classList.add( 'has-error' );
		step.focus();
	}

	clearError( step ) {
		if ( step && step.error ) {
			step.error.textContent = '';
			step.node.classList.remove( 'has-error' );
		}
	}

	updateProgress() {
		const fields = this.config.fields;
		const answered = fields.filter(
			( f ) => ! isEmpty( this.answers[ f.key ] )
		).length;
		const pct = fields.length
			? Math.round( ( answered / fields.length ) * 100 )
			: 0;
		this.progressBar.style.width = `${ pct }%`;
		this.progress.setAttribute( 'aria-valuenow', String( pct ) );
		this.progress.setAttribute(
			'aria-valuetext',
			this.i18n.progress
				.replace( '%1$d', answered )
				.replace( '%2$d', fields.length )
		);
	}

	onKeyDown( e ) {
		const step = this.steps[ this.index ];
		if ( ! step || this.busy ) {
			return;
		}
		const tag = e.target.tagName;
		if ( e.key === 'Enter' ) {
			if ( tag === 'TEXTAREA' && e.shiftKey ) {
				return;
			}
			// Navigation arrows keep their native click; on answer cards Enter means "OK".
			if (
				tag === 'BUTTON' &&
				e.target.classList.contains( 'jgxlead-nav__btn' )
			) {
				return;
			}
			if ( tag === 'SELECT' && e.altKey ) {
				return;
			}
			e.preventDefault();
			this.next();
			return;
		}
		if (
			step.control &&
			step.control.onKey &&
			tag !== 'INPUT' &&
			tag !== 'TEXTAREA' &&
			tag !== 'SELECT' &&
			! e.ctrlKey &&
			! e.metaKey &&
			! e.altKey
		) {
			if ( step.control.onKey( e.key ) ) {
				e.preventDefault();
			}
		}
	}

	async submit() {
		const step = this.steps[ this.index ];
		this.busy = true;
		this.root.classList.add( 'is-busy' );
		step.button.disabled = true;
		step.button.textContent = this.i18n.sending;

		let data = null;
		let ok = false;
		try {
			const response = await window.fetch( this.config.endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( {
					answers: this.answers,
					token: this.config.token,
					hp: this.honeypot.value,
					page_url: window.location.href,
				} ),
			} );
			data = await response.json();
			ok = response.ok && data && data.success;
		} catch ( err ) {
			data = null;
		}

		this.busy = false;
		this.root.classList.remove( 'is-busy' );
		step.button.disabled = false;
		step.button.textContent = this.config.submitLabel;

		if ( ok ) {
			this.finish( data );
			return;
		}

		const fieldErrors = data && data.data && data.data.fields;
		if ( fieldErrors ) {
			const firstIndex = this.steps.findIndex(
				( s ) => s.field && fieldErrors[ s.field.key ]
			);
			if ( firstIndex > -1 ) {
				this.show(
					firstIndex,
					firstIndex < this.index ? 'up' : 'down'
				);
				this.setError(
					this.steps[ firstIndex ],
					fieldErrors[ this.steps[ firstIndex ].field.key ]
				);
				return;
			}
		}
		this.setError( step, ( data && data.message ) || this.i18n.error );
	}

	finish( data ) {
		const end = el( 'section', 'jgxlead-step jgxlead-step--end' );
		const body = el( 'div', 'jgxlead-end-message' );
		if ( data.mode === 'redirect' ) {
			body.textContent = this.i18n.redirecting;
			const delay = Math.max( 0, parseInt( data.delay, 10 ) || 0 ) * 1000;
			setTimeout( () => {
				window.location.assign( data.redirect_url );
			}, delay );
		} else {
			// The message is sanitized server-side with wp_kses_post().
			body.innerHTML = data.message;
		}
		end.appendChild( body );
		this.stage.appendChild( end );
		this.steps.push( { node: end, focus: () => body.focus() } );
		body.tabIndex = -1;
		this.progressBar.style.width = '100%';
		this.nav.hidden = true;
		this.show( this.steps.length - 1, 'down' );
		this.root.classList.add( 'is-complete' );
	}
}

function initAll( context = document ) {
	context.querySelectorAll( '[data-jgxlead]' ).forEach( ( root ) => {
		if ( root.dataset.flReady ) {
			return;
		}
		root.dataset.flReady = '1';
		try {
			new JGXLeadForm( root ); // eslint-disable-line no-new
		} catch ( err ) {
			root.dataset.flReady = '';
		}
	} );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', () => initAll() );
} else {
	initAll();
}

// Elementor editor and popups render widgets after page load.
if ( window.jQuery ) {
	window.jQuery( window ).on( 'elementor/frontend/init', () => {
		window.elementorFrontend.hooks.addAction(
			'frontend/element_ready/jgxlead.default',
			( $scope ) => initAll( $scope[ 0 ] )
		);
	} );
}
