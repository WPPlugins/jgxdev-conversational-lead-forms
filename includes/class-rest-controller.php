<?php
/**
 * REST API routes.
 *
 * @package JGXLead
 */

namespace JGXLead;

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Public submit endpoint and admin webhook test endpoint.
 */
class Rest_Controller {

	const NAMESPACE_V1 = 'jgxlead/v1';

	/**
	 * Registers the routes.
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/forms/(?P<id>\d+)/submit',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'submit' ),
				// Public endpoint: protected by a signed token, honeypot and rate limit.
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/forms/(?P<id>\d+)/webhook-test',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'webhook_test' ),
				'permission_callback' => static function () {
					return current_user_can( Plugin::capability() );
				},
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Handles a public submission.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function submit( WP_REST_Request $request ) {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'jgxlead_bad_request', __( 'Invalid request.', 'jgxdev-conversational-lead-forms' ), array( 'status' => 400 ) );
		}
		$result = Submission_Handler::handle( (int) $request['id'], $body );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return new WP_REST_Response( $result, 201 );
	}

	/**
	 * Sends a sample payload using the (possibly unsaved) builder settings.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function webhook_test( WP_REST_Request $request ) {
		$form_id = (int) $request['id'];
		$raw     = $request->get_param( 'config' );
		$config  = is_array( $raw ) ? Form_Config::sanitize( $raw ) : Form_Config::get( $form_id );
		if ( ! $config['webhook']['url'] ) {
			return new WP_Error( 'jgxlead_no_url', __( 'Enter a valid webhook URL first.', 'jgxdev-conversational-lead-forms' ), array( 'status' => 400 ) );
		}
		$payload = Webhook::sample_payload( $config, $form_id );
		$result  = Webhook::post( $config['webhook']['url'], $payload, $config['webhook']['secret'] );

		return new WP_REST_Response(
			array(
				'ok'       => $result['ok'],
				'code'     => $result['code'],
				'response' => substr( $result['message'], 0, 500 ),
				'payload'  => $payload,
			)
		);
	}
}
