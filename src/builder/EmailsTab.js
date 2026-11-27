/**
 * Emails tab: admin notification and client confirmation.
 */
import {
	Card,
	CardBody,
	CardHeader,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import PlaceholderHelp from './PlaceholderHelp';
import { ADMIN_EMAIL } from './fieldTypes';

export default function EmailsTab( { config, onChange } ) {
	const { emails, fields } = config;
	const set = ( who, values ) =>
		onChange( { ...emails, [ who ]: { ...emails[ who ], ...values } } );
	const emailFields = fields.filter( ( f ) => f.type === 'email' && f.key );
	const emailOptions = [
		{
			value: '',
			label: __( '- None -', 'jgxdev-conversational-lead-forms' ),
		},
		...emailFields.map( ( f ) => ( {
			value: f.key,
			label: f.label || f.key,
		} ) ),
	];

	return (
		<div className="jgxlead-builder__panel">
			<Card size="small">
				<CardHeader>
					<strong>
						{ __(
							'Admin notification',
							'jgxdev-conversational-lead-forms'
						) }
					</strong>
				</CardHeader>
				<CardBody>
					<ToggleControl
						label={ __(
							'Email me when a new submission arrives',
							'jgxdev-conversational-lead-forms'
						) }
						checked={ !! emails.admin.enabled }
						onChange={ ( enabled ) => set( 'admin', { enabled } ) }
						__nextHasNoMarginBottom
					/>
					{ emails.admin.enabled && (
						<div className="jgxlead-builder__nested">
							<TextControl
								label={ __(
									'Send to',
									'jgxdev-conversational-lead-forms'
								) }
								help={ __(
									'Comma separated. Leave empty to use the site admin email.',
									'jgxdev-conversational-lead-forms'
								) }
								placeholder={ ADMIN_EMAIL }
								value={ emails.admin.to }
								onChange={ ( to ) => set( 'admin', { to } ) }
								__nextHasNoMarginBottom
							/>
							<SelectControl
								label={ __(
									'Reply-To (answer used as reply address)',
									'jgxdev-conversational-lead-forms'
								) }
								value={ emails.admin.reply_to_field }
								options={ emailOptions }
								onChange={ ( v ) =>
									set( 'admin', { reply_to_field: v } )
								}
								__nextHasNoMarginBottom
							/>
							<TextControl
								label={ __(
									'Subject',
									'jgxdev-conversational-lead-forms'
								) }
								value={ emails.admin.subject }
								onChange={ ( subject ) =>
									set( 'admin', { subject } )
								}
								__nextHasNoMarginBottom
							/>
							<TextareaControl
								label={ __(
									'Body',
									'jgxdev-conversational-lead-forms'
								) }
								value={ emails.admin.body }
								rows={ 6 }
								onChange={ ( body ) =>
									set( 'admin', { body } )
								}
								__nextHasNoMarginBottom
							/>
						</div>
					) }
				</CardBody>
			</Card>

			<Card size="small">
				<CardHeader>
					<strong>
						{ __(
							'Confirmation to the client',
							'jgxdev-conversational-lead-forms'
						) }
					</strong>
				</CardHeader>
				<CardBody>
					<ToggleControl
						label={ __(
							'Send a confirmation email to the person who filled the form',
							'jgxdev-conversational-lead-forms'
						) }
						checked={ !! emails.client.enabled }
						onChange={ ( enabled ) => set( 'client', { enabled } ) }
						__nextHasNoMarginBottom
					/>
					{ emails.client.enabled && (
						<div className="jgxlead-builder__nested">
							{ ! emailFields.length && (
								<p className="jgxlead-builder__warning">
									{ __(
										'Add an Email question first.',
										'jgxdev-conversational-lead-forms'
									) }
								</p>
							) }
							<SelectControl
								label={ __(
									'Recipient (email question)',
									'jgxdev-conversational-lead-forms'
								) }
								value={ emails.client.email_field }
								options={ emailOptions }
								onChange={ ( v ) =>
									set( 'client', { email_field: v } )
								}
								__nextHasNoMarginBottom
							/>
							<TextControl
								label={ __(
									'Subject',
									'jgxdev-conversational-lead-forms'
								) }
								value={ emails.client.subject }
								onChange={ ( subject ) =>
									set( 'client', { subject } )
								}
								__nextHasNoMarginBottom
							/>
							<TextareaControl
								label={ __(
									'Body',
									'jgxdev-conversational-lead-forms'
								) }
								value={ emails.client.body }
								rows={ 6 }
								onChange={ ( body ) =>
									set( 'client', { body } )
								}
								__nextHasNoMarginBottom
							/>
						</div>
					) }
				</CardBody>
			</Card>
			<PlaceholderHelp fields={ fields } />
		</div>
	);
}
