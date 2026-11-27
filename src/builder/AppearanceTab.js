/**
 * Appearance tab.
 */
import {
	RangeControl,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

export default function AppearanceTab( { value, onChange } ) {
	const colors = [
		[
			'primary_color',
			__( 'Accent color', 'jgxdev-conversational-lead-forms' ),
		],
		[
			'background_color',
			__( 'Background color', 'jgxdev-conversational-lead-forms' ),
		],
		[
			'text_color',
			__( 'Text color', 'jgxdev-conversational-lead-forms' ),
		],
	];
	return (
		<div className="jgxlead-builder__panel">
			<SelectControl
				label={ __( 'Layout', 'jgxdev-conversational-lead-forms' ) }
				value={ value.layout }
				options={ [
					{
						value: 'inline',
						label: __(
							'Inline (fits its container)',
							'jgxdev-conversational-lead-forms'
						),
					},
					{
						value: 'fullscreen',
						label: __(
							'Full screen height',
							'jgxdev-conversational-lead-forms'
						),
					},
				] }
				onChange={ ( layout ) => onChange( { layout } ) }
				__nextHasNoMarginBottom
			/>
			<div className="jgxlead-builder__colors">
				{ colors.map( ( [ key, label ] ) => (
					<TextControl
						key={ key }
						type="color"
						label={ label }
						value={ value[ key ] }
						onChange={ ( color ) => onChange( { [ key ]: color } ) }
						__nextHasNoMarginBottom
					/>
				) ) }
			</div>
			<RangeControl
				label={ __(
					'Minimum height (px)',
					'jgxdev-conversational-lead-forms'
				) }
				value={ value.min_height }
				min={ 200 }
				max={ 1200 }
				step={ 10 }
				onChange={ ( minHeight ) =>
					onChange( { min_height: minHeight || 420 } )
				}
				__nextHasNoMarginBottom
			/>
		</div>
	);
}
