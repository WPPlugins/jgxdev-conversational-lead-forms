<?php
/**
 * Outgoing webhooks.
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * Sends submissions to the URL configured on each form.
 */
class Webhook {

	const CRON_HOOK    = 'jgxlead_send_webhook';
	const MAX_ATTEMPTS = 3;

	/**
	 * Schedules the webhook for a new submission.
	 *
	 * The caller is expected to call spawn_cron() once everything is queued.
	 *
	 * @param int   $submission_id Submission ID.
	 * @param array $config        Form configuration.
	 */
	public static function queue( $submission_id, array $config ) {
		if ( ! $config['webhook']['enabled'] || ! $config['webhook']['url'] ) {
			Submissions_Repo::update( $submission_id, array( 'webhook_status' => 'disabled' ) );
			return;
		}
		Submissions_Repo::update( $submission_id, array( 'webhook_status' => 'pending' ) );
		wp_schedule_single_event( time(), self::CRON_HOOK, array( (int) $submission_id ) );
	}

	/**
	 * Cron callback: sends and reschedules on failure.
	 *
	 * @param int $submission_id Submission ID.
	 */
	public static function process( $submission_id ) {
		$result = self::send( $submission_id );
		if ( null === $result || $result['ok'] ) {
			return;
		}
		$submission = Submissions_Repo::get( $submission_id );
		$attempts   = $submission ? (int) $submission['webhook_attempts'] : self::MAX_ATTEMPTS;
		if ( $attempts < self::MAX_ATTEMPTS ) {
			wp_schedule_single_event( time() + ( MINUTE_IN_SECONDS * $attempts * $attempts ), self::CRON_HOOK, array( (int) $submission_id ) );
		}
	}

	/**
	 * Sends the webhook for a stored submission right now and logs the result.
	 *
	 * @param int $submission_id Submission ID.
	 * @return array|null { ok: bool, code: int, message: string } or null when not applicable.
	 */
	public static function send( $submission_id ) {
		$submission = Submissions_Repo::get( $submission_id );
		if ( ! $submission ) {
			return null;
		}
		$config = Form_Config::get( $submission['form_id'] );
		if ( empty( $config['webhook']['enabled'] ) || ! $config['webhook']['url'] ) {
			Submissions_Repo::update( $submission_id, array( 'webhook_status' => 'disabled' ) );
			return null;
		}

		$payload = self::build_payload( $submission, $config );
		$result  = self::post( $config['webhook']['url'], $payload, $config['webhook']['secret'] );

		Submissions_Repo::update(
			$submission_id,
			array(
				'webhook_status'   => $result['ok'] ? 'sent' : 'failed',
				'webhook_code'     => $result['code'],
				'webhook_attempts' => (int) $submission['webhook_attempts'] + 1,
				'webhook_last_at'  => current_time( 'mysql', true ),
				'webhook_response' => substr( $result['message'], 0, 2000 ),
			)
		);

		return $result;
	}

	/**
	 * Builds the JSON payload with the selected fields only.
	 *
	 * @param array $submission Submission row.
	 * @param array $config     Form configuration.
	 * @return array
	 */
	public static function build_payload( array $submission, array $config ) {
		$meta = array(
			'submission_id' => (int) $submission['id'],
			'form_id'       => (int) $submission['form_id'],
			'form_title'    => get_the_title( (int) $submission['form_id'] ),
			'submitted_at'  => mysql_to_rfc3339( $submission['created_at'] ),
			'page_url'      => $submission['page_url'],
		);
		$all  = array_merge( $submission['data'], $meta );

		$selected = $config['webhook']['fields'];
		$payload  = array();
		if ( $selected ) {
			foreach ( $selected as $key ) {
				$payload[ $key ] = array_key_exists( $key, $all ) ? $all[ $key ] : '';
			}
		} else {
			$payload = $all;
		}

		/**
		 * Filters the webhook payload.
		 *
		 * @param array $payload    Data to send.
		 * @param array $submission Submission row.
		 * @param array $config     Form configuration.
		 */
		return apply_filters( 'jgxlead_webhook_payload', $payload, $submission, $config );
	}

	/**
	 * Sample payload for the "Send test" button.
	 *
	 * @param array $config  Form configuration (unsaved values allowed).
	 * @param int   $form_id Form ID.
	 * @return array
	 */
	public static function sample_payload( array $config, $form_id ) {
		$data = array();
		foreach ( $config['fields'] as $field ) {
			$data[ $field['key'] ] = 'multi_choice' === $field['type'] ? array_slice( $field['options'], 0, 2 ) : ( $field['options'] ? $field['options'][0] : 'Test ' . $field['label'] );
			if ( 'email' === $field['type'] ) {
				$data[ $field['key'] ] = 'test@example.com';
			}
		}
		$submission = array(
			'id'         => 0,
			'form_id'    => (int) $form_id,
			'created_at' => current_time( 'mysql', true ),
			'page_url'   => home_url( '/' ),
			'data'       => $data,
		);
		return self::build_payload( $submission, $config );
	}

	/**
	 * Performs the HTTP request.
	 *
	 * @param string $url     Endpoint.
	 * @param array  $payload Data.
	 * @param string $secret  Optional signing secret.
	 * @return array { ok: bool, code: int, message: string }
	 */
	public static function post( $url, array $payload, $secret = '' ) {
		$body    = wp_json_encode( $payload );
		$headers = array(
			'Content-Type'    => 'application/json; charset=utf-8',
			'X-JGXLead-Event' => 'submission.created',
		);
		if ( '' !== $secret ) {
			$headers['X-JGXLead-Signature'] = 'sha256=' . hash_hmac( 'sha256', $body, $secret );
		}

		$response = wp_safe_remote_post(
			$url,
			array(
				'timeout'    => 10,
				'headers'    => $headers,
				'body'       => $body,
				'user-agent' => 'JGXLead/' . JGXLEAD_VERSION . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'      => false,
				'code'    => 0,
				'message' => $response->get_error_message(),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		return array(
			'ok'      => $code >= 200 && $code < 300,
			'code'    => $code,
			'message' => (string) wp_remote_retrieve_body( $response ),
		);
	}
}
