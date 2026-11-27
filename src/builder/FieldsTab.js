/**
 * Questions tab: ordered list of fields plus welcome screen.
 */
import { useState } from '@wordpress/element';
import {
	Button,
	Card,
	CardBody,
	CardHeader,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import {
	FIELD_TYPES,
	FIELD_TYPE_LABELS,
	OPTION_TYPES,
	newField,
	slugify,
	uid,
} from './fieldTypes';

function FieldEditor( { field, onChange } ) {
	const set = ( values ) => onChange( { ...field, ...values } );
	const hasOptions = OPTION_TYPES.includes( field.type );

	return (
		<div className="jgxlead-builder__field-body">
			<div className="jgxlead-builder__row">
				<SelectControl
					label={ __( 'Type', 'jgxdev-conversational-lead-forms' ) }
					value={ field.type }
					options={ FIELD_TYPES.map( ( t ) => ( {
						value: t,
						label: FIELD_TYPE_LABELS[ t ] || t,
					} ) ) }
					onChange={ ( type ) =>
						set( {
							type,
							options:
								OPTION_TYPES.includes( type ) &&
								! field.options.length
									? [
											__(
												'Option 1',
												'jgxdev-conversational-lead-forms'
											),
									  ]
									: field.options,
						} )
					}
					__nextHasNoMarginBottom
				/>
				<TextControl
					label={ __(
						'Field key',
						'jgxdev-conversational-lead-forms'
					) }
					help={ __(
						'Used in placeholders like {key}, the webhook and CSV export.',
						'jgxdev-conversational-lead-forms'
					) }
					value={ field.key }
					onChange={ ( key ) =>
						set( { key: slugify( key ), autoKey: false } )
					}
					__nextHasNoMarginBottom
				/>
			</div>
			<TextControl
				label={ __( 'Question', 'jgxdev-conversational-lead-forms' ) }
				value={ field.label }
				onChange={ ( label ) =>
					set(
						field.autoKey
							? { label, key: slugify( label ) }
							: { label }
					)
				}
				__nextHasNoMarginBottom
			/>
			<TextareaControl
				label={ __(
					'Description (optional)',
					'jgxdev-conversational-lead-forms'
				) }
				value={ field.description }
				rows={ 2 }
				onChange={ ( description ) => set( { description } ) }
				__nextHasNoMarginBottom
			/>
			{ ! [ 'choice', 'multi_choice', 'yes_no' ].includes(
				field.type
			) && (
				<TextControl
					label={
						field.type === 'consent'
							? __(
									'Consent text',
									'jgxdev-conversational-lead-forms'
							  )
							: __(
									'Placeholder',
									'jgxdev-conversational-lead-forms'
							  )
					}
					value={ field.placeholder }
					onChange={ ( placeholder ) => set( { placeholder } ) }
					__nextHasNoMarginBottom
				/>
			) }
			{ hasOptions && (
				<TextareaControl
					label={ __(
						'Options (one per line)',
						'jgxdev-conversational-lead-forms'
					) }
					value={ field.options.join( '\n' ) }
					rows={ Math.max( 3, field.options.length + 1 ) }
					onChange={ ( text ) =>
						set( { options: text.split( '\n' ) } )
					}
					__nextHasNoMarginBottom
				/>
			) }
			<ToggleControl
				label={ __( 'Required', 'jgxdev-conversational-lead-forms' ) }
				checked={ !! field.required }
				onChange={ ( required ) => set( { required } ) }
				__nextHasNoMarginBottom
			/>
		</div>
	);
}

export default function FieldsTab( {
	config,
	onFields,
	onWelcome,
	onSubmitLabel,
} ) {
	const { fields, welcome } = config;
	const [ openId, setOpenId ] = useState( fields.length ? null : '' );
	const [ newType, setNewType ] = useState( 'short_text' );

	const replace = ( index, field ) =>
		onFields( fields.map( ( f, i ) => ( i === index ? field : f ) ) );
	const remove = ( index ) =>
		onFields( fields.filter( ( f, i ) => i !== index ) );
	const move = ( index, delta ) => {
		const target = index + delta;
		if ( target < 0 || target >= fields.length ) {
			return;
		}
		const next = [ ...fields ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		onFields( next );
	};
	const duplicate = ( index ) => {
		const copy = {
			...fields[ index ],
			id: uid(),
			key: fields[ index ].key + '_copy',
			autoKey: false,
		};
		const next = [ ...fields ];
		next.splice( index + 1, 0, copy );
		onFields( next );
		setOpenId( copy.id );
	};
	const add = () => {
		const field = newField( newType );
		onFields( [ ...fields, field ] );
		setOpenId( field.id );
	};

	return (
		<div className="jgxlead-builder__panel">
			<Card className="jgxlead-builder__welcome" size="small">
				<CardBody>
					<ToggleControl
						label={ __(
							'Show a welcome screen',
							'jgxdev-conversational-lead-forms'
						) }
						checked={ !! welcome.enabled }
						onChange={ ( enabled ) => onWelcome( { enabled } ) }
						__nextHasNoMarginBottom
					/>
					{ welcome.enabled && (
						<div className="jgxlead-builder__nested">
							<TextControl
								label={ __(
									'Title',
									'jgxdev-conversational-lead-forms'
								) }
								value={ welcome.title }
								onChange={ ( title ) => onWelcome( { title } ) }
								__nextHasNoMarginBottom
							/>
							<TextareaControl
								label={ __(
									'Text',
									'jgxdev-conversational-lead-forms'
								) }
								value={ welcome.text }
								rows={ 2 }
								onChange={ ( text ) => onWelcome( { text } ) }
								__nextHasNoMarginBottom
							/>
							<TextControl
								label={ __(
									'Button label',
									'jgxdev-conversational-lead-forms'
								) }
								value={ welcome.button }
								onChange={ ( button ) =>
									onWelcome( { button } )
								}
								__nextHasNoMarginBottom
							/>
						</div>
					) }
				</CardBody>
			</Card>

			<ol className="jgxlead-builder__fields">
				{ fields.map( ( field, index ) => {
					const open = openId === field.id;
					return (
						<li
							key={ field.id }
							className={ open ? 'is-open' : '' }
						>
							<Card size="small">
								<CardHeader className="jgxlead-builder__field-header">
									<button
										type="button"
										className="jgxlead-builder__field-toggle"
										aria-expanded={ open }
										onClick={ () =>
											setOpenId( open ? null : field.id )
										}
									>
										<span className="jgxlead-builder__badge">
											{ index + 1 }
										</span>
										<span className="jgxlead-builder__field-title">
											{ field.label ||
												__(
													'(untitled question)',
													'jgxdev-conversational-lead-forms'
												) }
										</span>
										<span className="jgxlead-builder__field-meta">
											{ FIELD_TYPE_LABELS[ field.type ] }
											{ field.required
												? ' · ' +
												  __(
														'required',
														'jgxdev-conversational-lead-forms'
												  )
												: '' }
										</span>
									</button>
									<div className="jgxlead-builder__field-actions">
										<Button
											size="small"
											icon="arrow-up-alt2"
											label={ __(
												'Move up',
												'jgxdev-conversational-lead-forms'
											) }
											disabled={ index === 0 }
											onClick={ () => move( index, -1 ) }
										/>
										<Button
											size="small"
											icon="arrow-down-alt2"
											label={ __(
												'Move down',
												'jgxdev-conversational-lead-forms'
											) }
											disabled={
												index === fields.length - 1
											}
											onClick={ () => move( index, 1 ) }
										/>
										<Button
											size="small"
											icon="admin-page"
											label={ __(
												'Duplicate',
												'jgxdev-conversational-lead-forms'
											) }
											onClick={ () => duplicate( index ) }
										/>
										<Button
											size="small"
											icon="trash"
											isDestructive
											label={ sprintf(
												/* translators: %d: question number. */ __(
													'Delete question %d',
													'jgxdev-conversational-lead-forms'
												),
												index + 1
											) }
											onClick={ () => remove( index ) }
										/>
									</div>
								</CardHeader>
								{ open && (
									<CardBody>
										<FieldEditor
											field={ field }
											onChange={ ( f ) =>
												replace( index, f )
											}
										/>
									</CardBody>
								) }
							</Card>
						</li>
					);
				} ) }
			</ol>

			<div className="jgxlead-builder__add">
				<SelectControl
					label={ __(
						'New question type',
						'jgxdev-conversational-lead-forms'
					) }
					hideLabelFromVision
					value={ newType }
					options={ FIELD_TYPES.map( ( t ) => ( {
						value: t,
						label: FIELD_TYPE_LABELS[ t ] || t,
					} ) ) }
					onChange={ setNewType }
					__nextHasNoMarginBottom
				/>
				<Button variant="secondary" icon="plus" onClick={ add }>
					{ __( 'Add question', 'jgxdev-conversational-lead-forms' ) }
				</Button>
			</div>

			<TextControl
				label={ __(
					'Submit button label',
					'jgxdev-conversational-lead-forms'
				) }
				value={ config.submit_label }
				onChange={ onSubmitLabel }
				__nextHasNoMarginBottom
			/>
		</div>
	);
}
