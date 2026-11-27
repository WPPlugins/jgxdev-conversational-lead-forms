/**
 * Webhook tab: URL, signing secret, field selection and test.
 */
import { useState } from '@wordpress/element';
import {
	Button,
	CheckboxControl,
	Notice,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { __, sprintf } from '@wordpress/i18n';
import { FORM_ID, META_FIELDS } from './fieldTypes';

const META_LABELS = {
	submission_id: __( 'Submission ID', 'jgxdev-conversational-lead-forms' ),
	form_id: __( 'Form ID', 'jgxdev-conversational-lead-forms' ),
	form_title: __( 'Form title', 'jgxdev-conversational-lead-forms' ),
	submitted_at: __(
		'Submitted at (ISO 8601)',
		'jgxdev-conversational-lead-forms'
	),
	page_url: __( 'Page URL', 'jgxdev-conversational-lead-forms' ),
};

function randomSecret() {
	const bytes = new Uint8Array( 24 );
	window.crypto.getRandomValues( bytes );
	return Array.from( bytes, ( b ) =>
		b.toString( 16 ).padStart( 2, '0' )
	).join( '' );
}

export default function WebhookTab( { config, onChange } ) {
	const { webhook, fields } = config;
	const [ testing, setTesting ] = useState( false );
	const [ result, setResult ] = useState( null );

	const selected = new Set( webhook.fields );
	const toggleField = ( key, checked ) => {
		const next = new Set( selected );
		if ( checked ) {
			next.add( key );
		} else {
			next.delete( key );
		}
		onChange( { fields: Array.from( next ) } );
	};

	const test = () => {
		setTesting( true );
		setResult( null );
		apiFetch( {
			path: `/jgxlead/v1/forms/${ FORM_ID }/webhook-test`,
			method: 'POST',
			data: { config },
		} )
			.then( ( res ) => setResult( res ) )
			.catch( ( err ) =>
				setResult( { ok: false, code: 0, response: err.message || '' } )
			)
			.finally( () => setTesting( false ) );
	};

	const options = [
		...fields
			.filter( ( f ) => f.key )
			.map( ( f ) => ( {
				key: f.key,
				label: `${ f.label || f.key } ({${ f.key }})`,
			} ) ),
		...META_FIELDS.map( ( key ) => ( {
			key,
			label: META_LABELS[ key ] || key,
		} ) ),
	];

	return (
		<div className="jgxlead-builder__panel">
			<ToggleControl
				label={ __(
					'Send new submissions to a webhook',
					'jgxdev-conversational-lead-forms'
				) }
				checked={ !! webhook.enabled }
				onChange={ ( enabled ) => onChange( { enabled } ) }
				__nextHasNoMarginBottom
			/>
			{ webhook.enabled && (
				<div className="jgxlead-builder__nested">
					<TextControl
						type="url"
						label={ __(
							'Webhook URL',
							'jgxdev-conversational-lead-forms'
						) }
						help={ __(
							'A JSON POST request is sent to this URL for every new submission (works with Zapier, Make, n8n, etc.).',
							'jgxdev-conversational-lead-forms'
						) }
						placeholder="https://"
						value={ webhook.url }
						onChange={ ( url ) => onChange( { url } ) }
						__nextHasNoMarginBottom
					/>
					<div className="jgxlead-builder__row jgxlead-builder__row--end">
						<TextControl
							label={ __(
								'Signing secret (optional)',
								'jgxdev-conversational-lead-forms'
							) }
							help={ __(
								'When set, requests include an X-JGXLead-Signature header: sha256=HMAC of the body.',
								'jgxdev-conversational-lead-forms'
							) }
							value={ webhook.secret }
							onChange={ ( secret ) => onChange( { secret } ) }
							__nextHasNoMarginBottom
						/>
						<Button
							variant="secondary"
							onClick={ () =>
								onChange( { secret: randomSecret() } )
							}
						>
							{ __(
								'Generate',
								'jgxdev-conversational-lead-forms'
							) }
						</Button>
					</div>

					<fieldset className="jgxlead-builder__checklist">
						<legend>
							{ __(
								'Fields to send',
								'jgxdev-conversational-lead-forms'
							) }
						</legend>
						<p className="jgxlead-builder__help">
							{ __(
								'If none are selected, all answers and metadata are sent.',
								'jgxdev-conversational-lead-forms'
							) }
						</p>
						{ options.map( ( option ) => (
							<CheckboxControl
								key={ option.key }
								label={ option.label }
								checked={ selected.has( option.key ) }
								onChange={ ( checked ) =>
									toggleField( option.key, checked )
								}
								__nextHasNoMarginBottom
							/>
						) ) }
					</fieldset>

					<Button
						variant="secondary"
						isBusy={ testing }
						disabled={ testing || ! webhook.url }
						onClick={ test }
					>
						{ __(
							'Send test request',
							'jgxdev-conversational-lead-forms'
						) }
					</Button>
					{ result && (
						<Notice
							status={ result.ok ? 'success' : 'error' }
							isDismissible={ false }
							className="jgxlead-builder__result"
						>
							{ result.ok
								? sprintf(
										/* translators: %d: HTTP status code. */ __(
											'Delivered (HTTP %d).',
											'jgxdev-conversational-lead-forms'
										),
										result.code
								  )
								: sprintf(
										/* translators: 1: HTTP status code, 2: error message. */ __(
											'Failed (HTTP %1$d): %2$s',
											'jgxdev-conversational-lead-forms'
										),
										result.code,
										result.response
								  ) }
							{ result.payload && (
								<pre>
									{ JSON.stringify(
										result.payload,
										null,
										2
									) }
								</pre>
							) }
						</Notice>
					) }
				</div>
			) }
		</div>
	);
}
