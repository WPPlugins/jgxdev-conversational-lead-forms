<?php
/**
 * Personal data exporter and eraser.
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks into the WordPress privacy tools.
 */
class Privacy {

	/**
	 * Registers the hooks.
	 */
	public static function register() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_content' ) );
	}

	/**
	 * Adds the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['jgxlead'] = array(
			'exporter_friendly_name' => __( 'JGXDev Conversational Lead Forms submissions', 'jgxdev-conversational-lead-forms' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Adds the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['jgxlead'] = array(
			'eraser_friendly_name' => __( 'JGXDev Conversational Lead Forms submissions', 'jgxdev-conversational-lead-forms' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Exports submissions containing the email address.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array
	 */
	public static function export( $email, $page = 1 ) {
		$rows  = Submissions_Repo::find_by_email( $email, 50, (int) $page );
		$items = array();
		foreach ( $rows as $row ) {
			$data = array(
				array(
					'name'  => __( 'Form', 'jgxdev-conversational-lead-forms' ),
					'value' => get_the_title( (int) $row['form_id'] ),
				),
				array(
					'name'  => __( 'Date', 'jgxdev-conversational-lead-forms' ),
					'value' => $row['created_at'],
				),
			);
			foreach ( Placeholders::rows( $row, Form_Config::get( (int) $row['form_id'] ) ) as $answer ) {
				$data[] = array(
					'name'  => $answer['label'],
					'value' => $answer['value'],
				);
			}
			$items[] = array(
				'group_id'    => 'jgxlead',
				'group_label' => __( 'Form submissions', 'jgxdev-conversational-lead-forms' ),
				'item_id'     => 'jgxlead-' . $row['id'],
				'data'        => $data,
			);
		}
		return array(
			'data' => $items,
			'done' => count( $rows ) < 50,
		);
	}

	/**
	 * Deletes submissions containing the email address.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function erase( $email ) {
		$rows    = Submissions_Repo::find_by_email( $email, 50, 1 );
		$removed = Submissions_Repo::delete( wp_list_pluck( $rows, 'id' ) );
		return array(
			'items_removed'  => $removed > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $rows ) < 50,
		);
	}

	/**
	 * Suggested privacy policy text.
	 */
	public static function policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = '<p>' . esc_html__( 'When you submit a form on this site, we store your answers, the page you submitted from, your browser user agent and a one-way hash of your IP address. Your answers may be emailed to the site administrators and, if configured, sent to a third-party service through a webhook.', 'jgxdev-conversational-lead-forms' ) . '</p>';
		wp_add_privacy_policy_content( 'JGXDev Conversational Lead Forms', wp_kses_post( $content ) );
	}
}
