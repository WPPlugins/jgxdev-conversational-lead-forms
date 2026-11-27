<?php
/**
 * Form configuration schema, defaults and sanitization.
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * Single source of truth for a form's configuration.
 */
class Form_Config {

	const META_KEY = '_jgxlead_config';

	const FIELD_TYPES = array(
		'short_text',
		'long_text',
		'email',
		'phone',
		'number',
		'select',
		'choice',
		'multi_choice',
		'yes_no',
		'date',
		'consent',
	);

	const OPTION_TYPES = array( 'select', 'choice', 'multi_choice' );

	const META_FIELDS = array( 'submission_id', 'form_id', 'form_title', 'submitted_at', 'page_url' );

	/**
	 * Default configuration for a new form.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'fields'       => array(
				array(
					'id'          => 'f_name',
					'key'         => 'name',
					'type'        => 'short_text',
					'label'       => __( 'What is your name?', 'jgxdev-conversational-lead-forms' ),
					'description' => '',
					'placeholder' => __( 'Type your answer here...', 'jgxdev-conversational-lead-forms' ),
					'required'    => true,
					'options'     => array(),
				),
				array(
					'id'          => 'f_email',
					'key'         => 'email',
					'type'        => 'email',
					'label'       => __( 'What is your email address?', 'jgxdev-conversational-lead-forms' ),
					'description' => __( 'We will use it to contact you.', 'jgxdev-conversational-lead-forms' ),
					'placeholder' => 'name@example.com',
					'required'    => true,
					'options'     => array(),
				),
				array(
					'id'          => 'f_message',
					'key'         => 'message',
					'type'        => 'long_text',
					'label'       => __( 'How can we help you?', 'jgxdev-conversational-lead-forms' ),
					'description' => '',
					'placeholder' => __( 'Type your answer here...', 'jgxdev-conversational-lead-forms' ),
					'required'    => false,
					'options'     => array(),
				),
			),
			'welcome'      => array(
				'enabled' => false,
				'title'   => __( 'Hi there!', 'jgxdev-conversational-lead-forms' ),
				'text'    => __( 'It only takes a minute.', 'jgxdev-conversational-lead-forms' ),
				'button'  => __( 'Start', 'jgxdev-conversational-lead-forms' ),
			),
			'submit_label' => __( 'Submit', 'jgxdev-conversational-lead-forms' ),
			'after_submit' => array(
				'mode'         => 'message',
				/* translators: Keep the {name} placeholder untranslated. */
				'message'      => __( 'Thank you, {name}! We have received your message.', 'jgxdev-conversational-lead-forms' ),
				'redirect_url' => '',
				'delay'        => 0,
			),
			'emails'       => array(
				'admin'  => array(
					'enabled'        => true,
					'to'             => '',
					/* translators: Keep the {form_title} placeholder untranslated. */
					'subject'        => __( 'New lead from {form_title}', 'jgxdev-conversational-lead-forms' ),
					'body'           => '{all_fields}',
					'reply_to_field' => 'email',
				),
				'client' => array(
					'enabled'     => false,
					'email_field' => 'email',
					'subject'     => __( 'We received your message', 'jgxdev-conversational-lead-forms' ),
					/* translators: Keep the {name} placeholder untranslated. */
					'body'        => __( 'Hi {name}, thanks for reaching out. This is a copy of your answers:', 'jgxdev-conversational-lead-forms' ) . "\n\n{all_fields}\n\n{site_name}",
				),
			),
			'webhook'      => array(
				'enabled' => false,
				'url'     => '',
				'secret'  => '',
				'fields'  => array(),
			),
			'appearance'   => array(
				'layout'           => 'inline',
				'primary_color'    => '#3b5bdb',
				'background_color' => '#ffffff',
				'text_color'       => '#1f2937',
				'min_height'       => 420,
			),
		);
	}

	/**
	 * Returns the stored configuration merged with defaults.
	 *
	 * @param int $form_id Form post ID.
	 * @return array
	 */
	public static function get( $form_id ) {
		$raw = get_post_meta( (int) $form_id, self::META_KEY, true );
		if ( ! is_string( $raw ) || '' === $raw ) {
			return self::defaults();
		}
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			return self::defaults();
		}
		return self::sanitize( $decoded );
	}

	/**
	 * Stores a configuration after sanitizing it.
	 *
	 * @param int   $form_id Form post ID.
	 * @param array $config  Raw configuration.
	 */
	public static function save( $form_id, array $config ) {
		$clean = self::sanitize( $config );
		update_post_meta( (int) $form_id, self::META_KEY, wp_slash( wp_json_encode( $clean ) ) );
	}

	/**
	 * Sanitizes a full configuration array.
	 *
	 * @param array $input Raw configuration.
	 * @return array
	 */
	public static function sanitize( array $input ) {
		$defaults = self::defaults();
		$out      = array();

		$out['fields'] = array();
		$used_keys     = array();
		$fields        = isset( $input['fields'] ) && is_array( $input['fields'] ) ? $input['fields'] : $defaults['fields'];
		foreach ( array_values( $fields ) as $index => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$clean = self::sanitize_field( $field, $index );
			// A question without text cannot be shown to visitors.
			if ( '' === $clean['label'] ) {
				continue;
			}
			$base = $clean['key'];
			$n    = 2;
			while ( in_array( $clean['key'], $used_keys, true ) || in_array( $clean['key'], self::META_FIELDS, true ) ) {
				$clean['key'] = $base . '_' . $n;
				++$n;
			}
			$used_keys[]     = $clean['key'];
			$out['fields'][] = $clean;
		}

		$welcome        = self::section( $input, 'welcome', $defaults );
		$out['welcome'] = array(
			'enabled' => ! empty( $welcome['enabled'] ),
			'title'   => sanitize_text_field( $welcome['title'] ),
			'text'    => sanitize_textarea_field( $welcome['text'] ),
			'button'  => sanitize_text_field( $welcome['button'] ),
		);

		$out['submit_label'] = isset( $input['submit_label'] ) ? sanitize_text_field( $input['submit_label'] ) : $defaults['submit_label'];

		$after               = self::section( $input, 'after_submit', $defaults );
		$out['after_submit'] = array(
			'mode'         => 'redirect' === $after['mode'] ? 'redirect' : 'message',
			'message'      => wp_kses_post( $after['message'] ),
			'redirect_url' => esc_url_raw( $after['redirect_url'], array( 'http', 'https' ) ),
			'delay'        => min( 30, absint( $after['delay'] ) ),
		);

		$emails        = isset( $input['emails'] ) && is_array( $input['emails'] ) ? $input['emails'] : array();
		$admin         = wp_parse_args( isset( $emails['admin'] ) && is_array( $emails['admin'] ) ? $emails['admin'] : array(), $defaults['emails']['admin'] );
		$client        = wp_parse_args( isset( $emails['client'] ) && is_array( $emails['client'] ) ? $emails['client'] : array(), $defaults['emails']['client'] );
		$out['emails'] = array(
			'admin'  => array(
				'enabled'        => ! empty( $admin['enabled'] ),
				'to'             => self::sanitize_email_list( $admin['to'] ),
				'subject'        => self::sanitize_subject( $admin['subject'] ),
				'body'           => wp_kses_post( $admin['body'] ),
				'reply_to_field' => sanitize_key( $admin['reply_to_field'] ),
			),
			'client' => array(
				'enabled'     => ! empty( $client['enabled'] ),
				'email_field' => sanitize_key( $client['email_field'] ),
				'subject'     => self::sanitize_subject( $client['subject'] ),
				'body'        => wp_kses_post( $client['body'] ),
			),
		);

		$webhook        = self::section( $input, 'webhook', $defaults );
		$allowed        = array_merge( $used_keys, self::META_FIELDS );
		$hook_fields    = is_array( $webhook['fields'] ) ? array_map( 'sanitize_key', $webhook['fields'] ) : array();
		$out['webhook'] = array(
			'enabled' => ! empty( $webhook['enabled'] ),
			'url'     => esc_url_raw( $webhook['url'], array( 'http', 'https' ) ),
			'secret'  => sanitize_text_field( $webhook['secret'] ),
			'fields'  => array_values( array_intersect( $hook_fields, $allowed ) ),
		);

		$appearance        = self::section( $input, 'appearance', $defaults );
		$out['appearance'] = array(
			'layout'           => 'fullscreen' === $appearance['layout'] ? 'fullscreen' : 'inline',
			'primary_color'    => self::color( $appearance['primary_color'], $defaults['appearance']['primary_color'] ),
			'background_color' => self::color( $appearance['background_color'], $defaults['appearance']['background_color'] ),
			'text_color'       => self::color( $appearance['text_color'], $defaults['appearance']['text_color'] ),
			'min_height'       => max( 200, min( 1200, absint( $appearance['min_height'] ) ) ),
		);

		return $out;
	}

	/**
	 * Sanitizes a single field definition.
	 *
	 * @param array $field Raw field.
	 * @param int   $index Position, used for fallbacks.
	 * @return array
	 */
	public static function sanitize_field( array $field, $index ) {
		$type  = isset( $field['type'] ) && in_array( $field['type'], self::FIELD_TYPES, true ) ? $field['type'] : 'short_text';
		$label = isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '';
		$key   = isset( $field['key'] ) ? sanitize_key( $field['key'] ) : '';
		if ( '' === $key ) {
			$key = sanitize_key( str_replace( '-', '_', sanitize_title( $label ) ) );
		}
		if ( '' === $key ) {
			$key = 'field_' . ( (int) $index + 1 );
		}
		$id = isset( $field['id'] ) ? sanitize_key( $field['id'] ) : '';

		$options = array();
		if ( in_array( $type, self::OPTION_TYPES, true ) && isset( $field['options'] ) && is_array( $field['options'] ) ) {
			foreach ( $field['options'] as $option ) {
				$option = sanitize_text_field( (string) $option );
				if ( '' !== $option ) {
					$options[] = $option;
				}
			}
			$options = array_values( array_unique( $options ) );
		}

		return array(
			'id'          => '' !== $id ? $id : 'f_' . $key,
			'key'         => $key,
			'type'        => $type,
			'label'       => $label,
			'description' => isset( $field['description'] ) ? sanitize_textarea_field( $field['description'] ) : '',
			'placeholder' => isset( $field['placeholder'] ) ? sanitize_text_field( $field['placeholder'] ) : '',
			'required'    => ! empty( $field['required'] ),
			'options'     => $options,
		);
	}

	/**
	 * Returns field definitions indexed by key.
	 *
	 * @param array $config Sanitized configuration.
	 * @return array<string,array>
	 */
	public static function fields_by_key( array $config ) {
		$out = array();
		foreach ( $config['fields'] as $field ) {
			$out[ $field['key'] ] = $field;
		}
		return $out;
	}

	/**
	 * Merges a sub-array with its defaults.
	 *
	 * @param array  $input    Raw config.
	 * @param string $name     Section name.
	 * @param array  $defaults Defaults.
	 * @return array
	 */
	private static function section( array $input, $name, array $defaults ) {
		$value = isset( $input[ $name ] ) && is_array( $input[ $name ] ) ? $input[ $name ] : array();
		return wp_parse_args( $value, $defaults[ $name ] );
	}

	/**
	 * Keeps only valid addresses from a comma separated list.
	 *
	 * @param string $value Raw list.
	 * @return string
	 */
	private static function sanitize_email_list( $value ) {
		$emails = array_filter( array_map( 'sanitize_email', explode( ',', (string) $value ) ), 'is_email' );
		return implode( ', ', $emails );
	}

	/**
	 * Strips line breaks to prevent header injection.
	 *
	 * @param string $value Raw subject.
	 * @return string
	 */
	private static function sanitize_subject( $value ) {
		return sanitize_text_field( str_replace( array( "\r", "\n" ), ' ', (string) $value ) );
	}

	/**
	 * Sanitizes a hex color with fallback.
	 *
	 * @param string $value    Raw color.
	 * @param string $fallback Fallback color.
	 * @return string
	 */
	private static function color( $value, $fallback ) {
		$color = sanitize_hex_color( (string) $value );
		return $color ? $color : $fallback;
	}
}
