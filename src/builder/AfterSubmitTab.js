/**
 * After submit tab: inline message or redirect.
 */
import {
	RadioControl,
	RangeControl,
	TextControl,
	TextareaControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import PlaceholderHelp from './PlaceholderHelp';

export default function AfterSubmitTab( { value, fields, onChange } ) {
	return (
		<div className="jgxlead-builder__panel">
			<RadioControl
				label={ __(
					'When the form is submitted',
					'jgxdev-conversational-lead-forms'
				) }
				selected={ value.mode }
				options={ [
					{
						value: 'message',
						label: __(
							'Show a message (no page reload)',
							'jgxdev-conversational-lead-forms'
						),
					},
					{
						value: 'redirect',
						label: __(
							'Redirect to a URL',
							'jgxdev-conversational-lead-forms'
						),
					},
				] }
				onChange={ ( mode ) => onChange( { mode } ) }
			/>
			{ value.mode === 'message' ? (
				<>
					<TextareaControl
						label={ __(
							'Message',
							'jgxdev-conversational-lead-forms'
						) }
						help={ __(
							'Basic HTML is allowed.',
							'jgxdev-conversational-lead-forms'
						) }
						value={ value.message }
						rows={ 4 }
						onChange={ ( message ) => onChange( { message } ) }
						__nextHasNoMarginBottom
					/>
					<PlaceholderHelp fields={ fields } />
				</>
			) : (
				<>
					<TextControl
						type="url"
						label={ __(
							'Redirect URL',
							'jgxdev-conversational-lead-forms'
						) }
						placeholder="https://"
						value={ value.redirect_url }
						onChange={ ( redirectUrl ) =>
							onChange( { redirect_url: redirectUrl } )
						}
						__nextHasNoMarginBottom
					/>
					<RangeControl
						label={ __(
							'Delay before redirecting (seconds)',
							'jgxdev-conversational-lead-forms'
						) }
						value={ value.delay }
						min={ 0 }
						max={ 30 }
						onChange={ ( delay ) =>
							onChange( { delay: delay || 0 } )
						}
						__nextHasNoMarginBottom
					/>
				</>
			) }
		</div>
	);
}
