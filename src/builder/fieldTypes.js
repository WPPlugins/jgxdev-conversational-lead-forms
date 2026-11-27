/**
 * Field type labels and helpers.
 */
import { __ } from '@wordpress/i18n';

export const FIELD_TYPE_LABELS = {
	short_text: __( 'Short text', 'jgxdev-conversational-lead-forms' ),
	long_text: __( 'Long text', 'jgxdev-conversational-lead-forms' ),
	email: __( 'Email', 'jgxdev-conversational-lead-forms' ),
	phone: __( 'Phone', 'jgxdev-conversational-lead-forms' ),
	number: __( 'Number', 'jgxdev-conversational-lead-forms' ),
	select: __( 'Dropdown', 'jgxdev-conversational-lead-forms' ),
	choice: __( 'Single choice', 'jgxdev-conversational-lead-forms' ),
	multi_choice: __( 'Multiple choice', 'jgxdev-conversational-lead-forms' ),
	yes_no: __( 'Yes / No', 'jgxdev-conversational-lead-forms' ),
	date: __( 'Date', 'jgxdev-conversational-lead-forms' ),
	consent: __( 'Consent', 'jgxdev-conversational-lead-forms' ),
};

const settings = window.jgxleadBuilder || {};

export const FIELD_TYPES =
	settings.fieldTypes || Object.keys( FIELD_TYPE_LABELS );
export const OPTION_TYPES = settings.optionTypes || [
	'select',
	'choice',
	'multi_choice',
];
export const META_FIELDS = settings.metaFields || [];
export const FORM_ID = settings.formId || 0;
export const ADMIN_EMAIL = settings.adminEmail || '';

export function slugify( text ) {
	return String( text )
		.normalize( 'NFD' )
		.replace( /[\u0300-\u036f]/g, '' )
		.toLowerCase()
		.replace( /[^a-z0-9]+/g, '_' )
		.replace( /^_+|_+$/g, '' )
		.slice( 0, 40 );
}

export function uid() {
	return 'f_' + Math.random().toString( 36 ).slice( 2, 10 );
}

export function newField( type ) {
	return {
		id: uid(),
		key: '',
		type,
		label: '',
		description: '',
		placeholder: '',
		required: false,
		options: OPTION_TYPES.includes( type )
			? [
					__( 'Option 1', 'jgxdev-conversational-lead-forms' ),
					__( 'Option 2', 'jgxdev-conversational-lead-forms' ),
			  ]
			: [],
		autoKey: true,
	};
}
