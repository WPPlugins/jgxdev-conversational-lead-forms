/**
 * Builder root component.
 */
import { useEffect, useState } from '@wordpress/element';
import { TabPanel } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import FieldsTab from './FieldsTab';
import AfterSubmitTab from './AfterSubmitTab';
import EmailsTab from './EmailsTab';
import WebhookTab from './WebhookTab';
import AppearanceTab from './AppearanceTab';

export default function App( { initial, input } ) {
	const [ config, setConfig ] = useState( initial );

	// Keep the hidden input in sync so the native "Update" button saves it.
	useEffect( () => {
		input.value = JSON.stringify( config );
	}, [ config, input ] );

	if ( ! config ) {
		return (
			<p>
				{ __(
					'The form configuration could not be loaded.',
					'jgxdev-conversational-lead-forms'
				) }
			</p>
		);
	}

	const update = ( section, value ) =>
		setConfig( ( prev ) => ( { ...prev, [ section ]: value } ) );
	const patch = ( section, values ) =>
		setConfig( ( prev ) => ( {
			...prev,
			[ section ]: { ...prev[ section ], ...values },
		} ) );

	const tabs = [
		{
			name: 'fields',
			title: __( 'Questions', 'jgxdev-conversational-lead-forms' ),
		},
		{
			name: 'after',
			title: __( 'After submit', 'jgxdev-conversational-lead-forms' ),
		},
		{
			name: 'emails',
			title: __( 'Emails', 'jgxdev-conversational-lead-forms' ),
		},
		{
			name: 'webhook',
			title: __( 'Webhook', 'jgxdev-conversational-lead-forms' ),
		},
		{
			name: 'appearance',
			title: __( 'Appearance', 'jgxdev-conversational-lead-forms' ),
		},
	];

	return (
		<div className="jgxlead-builder">
			<TabPanel className="jgxlead-builder__tabs" tabs={ tabs }>
				{ ( tab ) => {
					switch ( tab.name ) {
						case 'after':
							return (
								<AfterSubmitTab
									value={ config.after_submit }
									fields={ config.fields }
									onChange={ ( v ) =>
										patch( 'after_submit', v )
									}
								/>
							);
						case 'emails':
							return (
								<EmailsTab
									config={ config }
									onChange={ ( v ) => update( 'emails', v ) }
								/>
							);
						case 'webhook':
							return (
								<WebhookTab
									config={ config }
									onChange={ ( v ) => patch( 'webhook', v ) }
								/>
							);
						case 'appearance':
							return (
								<AppearanceTab
									value={ config.appearance }
									onChange={ ( v ) =>
										patch( 'appearance', v )
									}
								/>
							);
						default:
							return (
								<FieldsTab
									config={ config }
									onFields={ ( v ) => update( 'fields', v ) }
									onWelcome={ ( v ) => patch( 'welcome', v ) }
									onSubmitLabel={ ( v ) =>
										update( 'submit_label', v )
									}
								/>
							);
					}
				} }
			</TabPanel>
		</div>
	);
}
