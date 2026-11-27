/**
 * Lists the available placeholders.
 */
import { __ } from '@wordpress/i18n';

export default function PlaceholderHelp( { fields = [] } ) {
	const tokens = [
		...fields.filter( ( f ) => f.key ).map( ( f ) => `{${ f.key }}` ),
		'{all_fields}',
		'{form_title}',
		'{site_name}',
		'{submission_id}',
	];
	return (
		<p className="jgxlead-builder__help">
			{ __(
				'Available placeholders:',
				'jgxdev-conversational-lead-forms'
			) }{ ' ' }
			{ tokens.map( ( token ) => (
				<code key={ token }>{ token }</code>
			) ) }
		</p>
	);
}
