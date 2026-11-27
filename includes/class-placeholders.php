<?php
/**
 * Placeholder replacement for messages and emails.
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * Replaces {tokens} with submission values.
 */
class Placeholders {

	/**
	 * Formats a stored value for display.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function format_value( $value ) {
		if ( is_array( $value ) ) {
			return implode( ', ', array_map( 'strval', $value ) );
		}
		return (string) $value;
	}

	/**
	 * Label => value list of the answers in form order.
	 *
	 * @param array $submission Submission row.
	 * @param array $config     Form configuration.
	 * @return array<int,array{key:string,label:string,value:string}>
	 */
	public static function rows( array $submission, array $config ) {
		$rows  = array();
		$known = array();
		foreach ( $config['fields'] as $field ) {
			$known[] = $field['key'];
			$rows[]  = array(
				'key'   => $field['key'],
				'label' => $field['label'] ? $field['label'] : $field['key'],
				'value' => self::format_value( isset( $submission['data'][ $field['key'] ] ) ? $submission['data'][ $field['key'] ] : '' ),
			);
		}
		// Keep answers for fields that were removed from the form later.
		foreach ( $submission['data'] as $key => $value ) {
			if ( ! in_array( (string) $key, $known, true ) ) {
				$rows[] = array(
					'key'   => (string) $key,
					'label' => (string) $key,
					'value' => self::format_value( $value ),
				);
			}
		}
		return $rows;
	}

	/**
	 * Replaces placeholders in a template.
	 *
	 * @param string $template   Template.
	 * @param array  $submission Submission row.
	 * @param array  $config     Form configuration.
	 * @param string $context    'html' escapes values, 'text' leaves them plain.
	 * @return string
	 */
	public static function replace( $template, array $submission, array $config, $context = 'html' ) {
		$html = 'html' === $context;
		$map  = array();

		foreach ( $submission['data'] as $key => $value ) {
			$formatted               = self::format_value( $value );
			$map[ '{' . $key . '}' ] = $html ? esc_html( $formatted ) : $formatted;
		}

		$form_id    = isset( $submission['form_id'] ) ? (int) $submission['form_id'] : 0;
		$form_title = get_the_title( $form_id );
		$site_name  = get_bloginfo( 'name' );

		$map['{form_title}']    = $html ? esc_html( $form_title ) : $form_title;
		$map['{site_name}']     = $html ? esc_html( $site_name ) : $site_name;
		$map['{submission_id}'] = isset( $submission['id'] ) ? (string) $submission['id'] : '';
		$map['{all_fields}']    = self::all_fields( $submission, $config, $context );

		return strtr( (string) $template, $map );
	}

	/**
	 * Renders every answer as a table (html) or list (text).
	 *
	 * @param array  $submission Submission row.
	 * @param array  $config     Form configuration.
	 * @param string $context    'html' or 'text'.
	 * @return string
	 */
	public static function all_fields( array $submission, array $config, $context = 'html' ) {
		$rows = self::rows( $submission, $config );
		if ( 'html' !== $context ) {
			$lines = array();
			foreach ( $rows as $row ) {
				$lines[] = $row['label'] . ': ' . $row['value'];
			}
			return implode( "\n", $lines );
		}
		$out = '<table cellpadding="8" cellspacing="0" border="0" style="border-collapse:collapse;width:100%;max-width:600px;">';
		foreach ( $rows as $row ) {
			$out .= '<tr><td style="border-bottom:1px solid #e5e7eb;font-weight:600;vertical-align:top;width:40%;">' . esc_html( $row['label'] ) . '</td>';
			$out .= '<td style="border-bottom:1px solid #e5e7eb;vertical-align:top;">' . nl2br( esc_html( $row['value'] ) ) . '</td></tr>';
		}
		return $out . '</table>';
	}
}
