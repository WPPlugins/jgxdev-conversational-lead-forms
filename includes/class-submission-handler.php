<?php
/**
 * Validates and processes incoming submissions.
 *
 * @package JGXLead
 */

namespace JGXLead;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Turns raw answers into a stored submission.
 */
class Submission_Handler {

	const MIN_SECONDS = 3;

	/**
	 * Builds the anti-spam token embedded in the rendered form.
	 *
	 * @param int $form_id Form ID.
	 * @return string
	 */
	public static function make_token( $form_id ) {
		$ts = time();
		return $ts . '.' . wp_hash( 'jgxlead|' . (int) $form_id . '|' . $ts );
	}

	/**
	 * Processes a submission end to end.
	 *
	 * @param int   $form_id Form ID.
	 * @param array $payload Request body: answers, token, hp, page_url.
	 * @return array|WP_Error Response data.
	 */
	public static function handle( $form_id, array $payload ) {
		$form = get_post( $form_id );
		if ( ! $form || Form_Post_Type::POST_TYPE !== $form->post_type || 'publish' !== $form->post_status ) {
			return new WP_Error( 'jgxlead_not_found', __( 'This form is not available.', 'jgxdev-conversational-lead-forms' ), array( 'status' => 404 ) );
		}

		$spam = self::check_spam( $form_id, $payload );
		if ( is_wp_error( $spam ) ) {
			return $spam;
		}

		$config  = Form_Config::get( $form_id );
		$answers = isset( $payload['answers'] ) && is_array( $payload['answers'] ) ? $payload['answers'] : array();
		$data    = self::validate( $config, $answers );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		/**
		 * Filters the validated answers before they are stored.
		 * Return a WP_Error to reject the submission.
		 *
		 * @param array $data    Answers keyed by field key.
		 * @param int   $form_id Form ID.
		 * @param array $config  Form configuration.
		 */
		$data = apply_filters( 'jgxlead_before_save_submission', $data, $form_id, $config );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$page_url   = isset( $payload['page_url'] ) ? esc_url_raw( (string) $payload['page_url'] ) : '';
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		$submission_id = Submissions_Repo::insert(
			array(
				'form_id'    => $form_id,
				'data'       => $data,
				'page_url'   => $page_url,
				'ip_hash'    => self::ip_hash(),
				'user_agent' => $user_agent,
			)
		);
		if ( ! $submission_id ) {
			return new WP_Error( 'jgxlead_db', __( 'Your answers could not be saved. Please try again.', 'jgxdev-conversational-lead-forms' ), array( 'status' => 500 ) );
		}

		self::bump_rate_limit( $form_id );

		// Emails and webhook run in the background (WP-Cron) so the visitor gets an instant response.
		Mailer::queue( $submission_id, $config );
		Webhook::queue( $submission_id, $config );
		spawn_cron();

		$submission = Submissions_Repo::get( $submission_id );

		/**
		 * Fires after a submission is stored and notifications are dispatched.
		 *
		 * @param array $submission Submission row.
		 * @param array $config     Form configuration.
		 */
		do_action( 'jgxlead_submission_created', $submission, $config );

		$after = $config['after_submit'];
		if ( 'redirect' === $after['mode'] && $after['redirect_url'] ) {
			return array(
				'success'      => true,
				'mode'         => 'redirect',
				'redirect_url' => $after['redirect_url'],
				'delay'        => $after['delay'],
			);
		}

		return array(
			'success' => true,
			'mode'    => 'message',
			'message' => wp_kses_post( wpautop( Placeholders::replace( $after['message'], $submission, $config, 'html' ) ) ),
		);
	}

	/**
	 * Validates answers against the form definition.
	 *
	 * @param array $config  Form configuration.
	 * @param array $answers Raw answers keyed by field key.
	 * @return array|WP_Error
	 */
	public static function validate( array $config, array $answers ) {
		$data   = array();
		$errors = array();

		foreach ( $config['fields'] as $field ) {
			$key   = $field['key'];
			$raw   = isset( $answers[ $key ] ) ? $answers[ $key ] : '';
			$value = self::sanitize_value( $field, $raw );

			$empty = is_array( $value ) ? ! $value : '' === $value;
			if ( $empty ) {
				if ( $field['required'] ) {
					$errors[ $key ] = __( 'Please fill this in.', 'jgxdev-conversational-lead-forms' );
				}
				$data[ $key ] = $value;
				continue;
			}

			$error = self::type_error( $field, $value );
			if ( $error ) {
				$errors[ $key ] = $error;
			} elseif ( 'email' === $field['type'] ) {
				$value = sanitize_email( $value );
			}
			$data[ $key ] = $value;
		}

		if ( $errors ) {
			return new WP_Error(
				'jgxlead_invalid',
				__( 'Please review your answers.', 'jgxdev-conversational-lead-forms' ),
				array(
					'status' => 422,
					'fields' => $errors,
				)
			);
		}
		return $data;
	}

	/**
	 * Sanitizes a raw answer according to the field type.
	 *
	 * @param array $field Field definition.
	 * @param mixed $raw   Raw value.
	 * @return string|array
	 */
	private static function sanitize_value( array $field, $raw ) {
		switch ( $field['type'] ) {
			case 'multi_choice':
				$raw = is_array( $raw ) ? array_filter( $raw, 'is_scalar' ) : array();
				return array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', $raw ) ), 'strlen' ) );
			case 'long_text':
				return is_scalar( $raw ) ? sanitize_textarea_field( (string) $raw ) : '';
			case 'consent':
				return ( true === $raw || '1' === $raw || 1 === $raw || 'yes' === $raw ) ? 'yes' : '';
			default:
				return is_scalar( $raw ) ? sanitize_text_field( (string) $raw ) : '';
		}
	}

	/**
	 * Returns a type specific validation error message, if any.
	 *
	 * @param array        $field Field definition.
	 * @param string|array $value Sanitized value.
	 * @return string
	 */
	private static function type_error( array $field, $value ) {
		switch ( $field['type'] ) {
			case 'email':
				return is_email( $value ) ? '' : __( 'Please enter a valid email address.', 'jgxdev-conversational-lead-forms' );
			case 'phone':
				return preg_match( '/^[0-9 +().\-]{6,20}$/', $value ) ? '' : __( 'Please enter a valid phone number.', 'jgxdev-conversational-lead-forms' );
			case 'number':
				return is_numeric( $value ) ? '' : __( 'Please enter a number.', 'jgxdev-conversational-lead-forms' );
			case 'date':
				$date = \DateTime::createFromFormat( 'Y-m-d', $value );
				return ( $date && $date->format( 'Y-m-d' ) === $value ) ? '' : __( 'Please enter a valid date.', 'jgxdev-conversational-lead-forms' );
			case 'yes_no':
				return in_array( $value, array( 'yes', 'no' ), true ) ? '' : __( 'Please choose an option.', 'jgxdev-conversational-lead-forms' );
			case 'select':
			case 'choice':
				return in_array( $value, $field['options'], true ) ? '' : __( 'Please choose a valid option.', 'jgxdev-conversational-lead-forms' );
			case 'multi_choice':
				return array_diff( $value, $field['options'] ) ? __( 'Please choose valid options.', 'jgxdev-conversational-lead-forms' ) : '';
			case 'long_text':
				return strlen( $value ) > 10000 ? __( 'This answer is too long.', 'jgxdev-conversational-lead-forms' ) : '';
			default:
				return strlen( $value ) > 1000 ? __( 'This answer is too long.', 'jgxdev-conversational-lead-forms' ) : '';
		}
	}

	/**
	 * Honeypot, signed time trap and rate limit.
	 *
	 * @param int   $form_id Form ID.
	 * @param array $payload Request body.
	 * @return true|WP_Error
	 */
	private static function check_spam( $form_id, array $payload ) {
		$generic = new WP_Error( 'jgxlead_spam', __( 'Your submission could not be accepted. Please reload the page and try again.', 'jgxdev-conversational-lead-forms' ), array( 'status' => 400 ) );

		if ( ! empty( $payload['hp'] ) ) {
			return self::reject( $form_id, 'honeypot', $generic );
		}

		$token = isset( $payload['token'] ) ? (string) $payload['token'] : '';
		$parts = explode( '.', $token, 2 );
		if ( 2 !== count( $parts ) ) {
			return self::reject( $form_id, 'missing_token', $generic );
		}
		if ( ! hash_equals( wp_hash( 'jgxlead|' . (int) $form_id . '|' . (int) $parts[0] ), $parts[1] ) ) {
			return self::reject( $form_id, 'bad_signature', $generic, array( 'token_age' => time() - (int) $parts[0] ) );
		}

		/**
		 * Filters the minimum seconds between page render and submission.
		 *
		 * @param int $seconds Default 3.
		 */
		$min = (int) apply_filters( 'jgxlead_min_seconds', self::MIN_SECONDS );
		$age = time() - (int) $parts[0];
		if ( $age < $min ) {
			return self::reject( $form_id, 'too_fast', $generic, array( 'token_age' => $age ) );
		}

		/**
		 * Filters the max submissions per visitor and form in 10 minutes. 0 disables it.
		 *
		 * @param int $limit Default 10.
		 */
		$limit = (int) apply_filters( 'jgxlead_rate_limit', 10 );
		if ( $limit > 0 && (int) get_transient( self::rate_key( $form_id ) ) >= $limit ) {
			return new WP_Error( 'jgxlead_rate_limited', __( 'Too many submissions. Please wait a few minutes and try again.', 'jgxdev-conversational-lead-forms' ), array( 'status' => 429 ) );
		}

		return true;
	}

	/**
	 * Reports why a submission failed the spam checks, then returns the generic error.
	 *
	 * The visitor always sees the same message; the reason is only exposed to
	 * site owners through the `jgxlead_spam_rejected` action and, when debug
	 * logging is on, the PHP error log.
	 *
	 * @param int      $form_id Form ID.
	 * @param string   $reason  honeypot, missing_token, bad_signature or too_fast.
	 * @param WP_Error $error   Error returned to the visitor.
	 * @param array    $context Extra details (e.g. token_age in seconds).
	 * @return WP_Error
	 */
	private static function reject( $form_id, $reason, WP_Error $error, array $context = array() ) {
		/**
		 * Fires when a submission is rejected by the spam checks.
		 *
		 * @param string $reason  honeypot, missing_token, bad_signature or too_fast.
		 * @param int    $form_id Form ID.
		 * @param array  $context Extra details (e.g. token_age in seconds).
		 */
		do_action( 'jgxlead_spam_rejected', $reason, $form_id, $context );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			$details = isset( $context['token_age'] ) ? sprintf( ', token age %ds', (int) $context['token_age'] ) : '';
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Only when the site owner enabled debug logging.
			error_log( sprintf( 'JGXDev Conversational Lead Forms: submission to form %d rejected (%s%s).', (int) $form_id, $reason, $details ) );
		}

		return $error;
	}

	/**
	 * Increments the per-visitor counter.
	 *
	 * @param int $form_id Form ID.
	 */
	private static function bump_rate_limit( $form_id ) {
		$key = self::rate_key( $form_id );
		set_transient( $key, (int) get_transient( $key ) + 1, 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * Transient key for the rate limit.
	 *
	 * @param int $form_id Form ID.
	 * @return string
	 */
	private static function rate_key( $form_id ) {
		return 'jgxlead_rl_' . (int) $form_id . '_' . substr( self::ip_hash(), 0, 20 );
	}

	/**
	 * Salted hash of the visitor IP (the raw IP is never stored).
	 *
	 * @return string
	 */
	public static function ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	}
}
