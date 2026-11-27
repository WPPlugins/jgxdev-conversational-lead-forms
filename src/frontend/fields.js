/**
 * Field controls for the conversational form.
 */

const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

export function isEmpty( value ) {
	if ( Array.isArray( value ) ) {
		return value.length === 0;
	}
	return (
		value === undefined || value === null || String( value ).trim() === ''
	);
}

function textInput( field, id, onChange ) {
	const types = {
		email: 'email',
		phone: 'tel',
		number: 'text',
		date: 'date',
	};
	const input = document.createElement( 'input' );
	input.type = types[ field.type ] || 'text';
	input.id = id;
	input.className = 'jgxlead-input';
	input.placeholder = field.placeholder || '';
	if ( field.type === 'number' ) {
		input.inputMode = 'decimal';
	}
	if ( field.type === 'email' ) {
		input.autocomplete = 'email';
	}
	if ( field.type === 'phone' ) {
		input.autocomplete = 'tel';
	}
	input.required = !! field.required;
	input.addEventListener( 'input', () => onChange( input.value.trim() ) );
	return { node: input, focus: () => input.focus() };
}

function textArea( field, id, onChange ) {
	const area = document.createElement( 'textarea' );
	area.id = id;
	area.className = 'jgxlead-input jgxlead-input--area';
	area.rows = 1;
	area.placeholder = field.placeholder || '';
	area.required = !! field.required;
	area.addEventListener( 'input', () => {
		area.style.height = 'auto';
		area.style.height = `${ Math.min( area.scrollHeight, 240 ) }px`;
		onChange( area.value.trim() );
	} );
	return { node: area, focus: () => area.focus() };
}

function selectInput( field, id, i18n, onChange ) {
	const select = document.createElement( 'select' );
	select.id = id;
	select.className = 'jgxlead-input jgxlead-select';
	const placeholder = document.createElement( 'option' );
	placeholder.value = '';
	placeholder.textContent = field.placeholder || i18n.choose;
	select.appendChild( placeholder );
	field.options.forEach( ( option ) => {
		const opt = document.createElement( 'option' );
		opt.value = option;
		opt.textContent = option;
		select.appendChild( opt );
	} );
	select.addEventListener( 'change', () => onChange( select.value ) );
	return { node: select, focus: () => select.focus() };
}

/**
 * Typeform-like option cards with keyboard letters.
 *
 * @param {Array}    choices  [{ value, label, key }]
 * @param {boolean}  multiple Allow several values.
 * @param {string}   id       DOM id for the group.
 * @param {Function} onChange Change callback.
 * @param {Function} onPick   Called after a single choice is picked.
 * @param {string}   hint     Helper text.
 */
function choiceCards( choices, multiple, id, onChange, onPick, hint ) {
	const wrap = document.createElement( 'div' );
	wrap.className = 'jgxlead-choices';
	wrap.id = id;
	wrap.setAttribute( 'role', multiple ? 'group' : 'radiogroup' );
	if ( hint ) {
		const help = document.createElement( 'p' );
		help.className = 'jgxlead-choices__hint';
		help.textContent = hint;
		wrap.appendChild( help );
	}
	const selected = new Set();
	const buttons = choices.map( ( choice ) => {
		const btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'jgxlead-choice';
		btn.setAttribute( multiple ? 'aria-pressed' : 'aria-checked', 'false' );
		if ( ! multiple ) {
			btn.setAttribute( 'role', 'radio' );
		}
		const key = document.createElement( 'span' );
		key.className = 'jgxlead-choice__key';
		key.textContent = choice.key;
		const label = document.createElement( 'span' );
		label.className = 'jgxlead-choice__label';
		label.textContent = choice.label;
		btn.append( key, label );
		btn.addEventListener( 'click', () => toggle( choice.value ) );
		wrap.appendChild( btn );
		return btn;
	} );

	function render() {
		choices.forEach( ( choice, i ) => {
			const on = selected.has( choice.value );
			buttons[ i ].classList.toggle( 'is-selected', on );
			buttons[ i ].setAttribute(
				multiple ? 'aria-pressed' : 'aria-checked',
				on ? 'true' : 'false'
			);
		} );
	}

	function toggle( value ) {
		if ( multiple ) {
			if ( selected.has( value ) ) {
				selected.delete( value );
			} else {
				selected.add( value );
			}
			render();
			onChange( Array.from( selected ) );
			return;
		}
		const wasSelected = selected.has( value );
		selected.clear();
		if ( ! wasSelected ) {
			selected.add( value );
		}
		render();
		onChange( wasSelected ? '' : value );
		if ( ! wasSelected && onPick ) {
			onPick();
		}
	}

	return {
		node: wrap,
		focus: () => buttons[ 0 ] && buttons[ 0 ].focus(),
		onKey: ( key ) => {
			const upper = String( key ).toUpperCase();
			const match = choices.find( ( c ) => c.key === upper );
			if ( match ) {
				toggle( match.value );
				return true;
			}
			return false;
		},
	};
}

export function createField( field, id, i18n, { onChange, onAutoAdvance } ) {
	switch ( field.type ) {
		case 'long_text':
			return textArea( field, id, onChange );
		case 'select':
			return selectInput( field, id, i18n, onChange );
		case 'choice':
		case 'multi_choice': {
			const multiple = field.type === 'multi_choice';
			const choices = field.options.map( ( option, i ) => ( {
				value: option,
				label: option,
				key: LETTERS[ i ] || String( i + 1 ),
			} ) );
			return choiceCards(
				choices,
				multiple,
				id,
				onChange,
				multiple ? null : onAutoAdvance,
				multiple ? i18n.chooseMany : ''
			);
		}
		case 'yes_no':
			return choiceCards(
				[
					{ value: 'yes', label: i18n.yes, key: 'Y' },
					{ value: 'no', label: i18n.no, key: 'N' },
				],
				false,
				id,
				onChange,
				onAutoAdvance,
				''
			);
		case 'consent':
			return choiceCards(
				[
					{
						value: 'yes',
						label: field.placeholder || i18n.accept,
						key: 'A',
					},
				],
				false,
				id,
				onChange,
				null,
				''
			);
		default:
			return textInput( field, id, onChange );
	}
}
