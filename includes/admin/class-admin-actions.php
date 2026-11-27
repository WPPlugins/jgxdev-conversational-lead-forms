<?php
/**
 * Admin actions: resend, delete, export.
 *
 * @package JGXLead
 */

namespace JGXLead\Admin;

use JGXLead\Form_Config;
use JGXLead\Mailer;
use JGXLead\Placeholders;
use JGXLead\Plugin;
use JGXLead\Submissions_Repo;
use JGXLead\Webhook;

defined( 'ABSPATH' ) || exit;

/**
 * Handles nonce-protected admin-post requests.
 */
class Admin_Actions {

	const ACTION = 'jgxlead_action';

	/**
	 * Registers the hooks.
	 */
	public static function register() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_bulk_delete' ) );
	}

	/**
	 * Nonce-protected URL for an action.
	 *
	 * @param string $task Task name.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $task, array $args = array() ) {
		$url = add_query_arg(
			array_merge(
				array(
					'action' => self::ACTION,
					'task'   => $task,
				),
				$args
			),
			admin_url( 'admin-post.php' )
		);
		return wp_nonce_url( $url, self::ACTION . '_' . $task );
	}

	/**
	 * Dispatches an admin-post request.
	 */
	public static function handle() {
		$task = isset( $_GET['task'] ) ? sanitize_key( $_GET['task'] ) : '';
		check_admin_referer( self::ACTION . '_' . $task );
		if ( ! current_user_can( Plugin::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'jgxdev-conversational-lead-forms' ), 403 );
		}

		$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$back = wp_get_referer() ? wp_get_referer() : add_query_arg( 'page', Admin::MENU_SLUG, admin_url( 'admin.php' ) );
		$back = remove_query_arg( 'jgxlead_notice', $back );

		switch ( $task ) {
			case 'resend_email':
				$notice = self::resend_email( $id );
				break;
			case 'resend_webhook':
				$notice = self::resend_webhook( $id );
				break;
			case 'delete':
				Submissions_Repo::delete( array( $id ) );
				$notice = 'deleted';
				$back   = add_query_arg( 'page', Admin::MENU_SLUG, admin_url( 'admin.php' ) );
				break;
			case 'export':
				self::export( isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0 );
				exit;
			default:
				$notice = '';
		}

		wp_safe_redirect( add_query_arg( 'jgxlead_notice', $notice, $back ) );
		exit;
	}

	/**
	 * Re-sends the admin notification.
	 *
	 * @param int $id Submission ID.
	 * @return string Notice key.
	 */
	private static function resend_email( $id ) {
		$submission = Submissions_Repo::get( $id );
		if ( ! $submission ) {
			return '';
		}
		$status = Mailer::send_admin( $submission, Form_Config::get( (int) $submission['form_id'] ) );
		return 'email_' . $status;
	}

	/**
	 * Re-sends the webhook synchronously.
	 *
	 * @param int $id Submission ID.
	 * @return string Notice key.
	 */
	private static function resend_webhook( $id ) {
		$result = Webhook::send( $id );
		if ( null === $result ) {
			return 'webhook_none';
		}
		return $result['ok'] ? 'webhook_sent' : 'webhook_failed';
	}

	/**
	 * Handles the list table bulk delete.
	 */
	public static function maybe_bulk_delete() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce checked below before acting.
		if ( ! isset( $_GET['page'], $_GET['ids'] ) || Admin::MENU_SLUG !== $_GET['page'] ) {
			return;
		}
		$action  = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
		$action2 = isset( $_GET['action2'] ) ? sanitize_key( $_GET['action2'] ) : '';
		if ( 'delete' !== $action && 'delete' !== $action2 ) {
			return;
		}
		// phpcs:enable
		check_admin_referer( 'bulk-submissions' );
		if ( ! current_user_can( Plugin::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'jgxdev-conversational-lead-forms' ), 403 );
		}
		$ids = array_map( 'absint', (array) wp_unslash( $_GET['ids'] ) );
		Submissions_Repo::delete( $ids );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'           => Admin::MENU_SLUG,
					'jgxlead_notice' => 'deleted',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Streams all submissions of a form as CSV.
	 *
	 * @param int $form_id Form ID.
	 */
	private static function export( $form_id ) {
		$config  = Form_Config::get( $form_id );
		$headers = array( 'id', __( 'Date (UTC)', 'jgxdev-conversational-lead-forms' ), __( 'Page', 'jgxdev-conversational-lead-forms' ) );
		foreach ( $config['fields'] as $field ) {
			$headers[] = $field['label'] ? $field['label'] : $field['key'];
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=jgxlead-' . $form_id . '-' . gmdate( 'Y-m-d' ) . '.csv' );

		// UTF-8 BOM so spreadsheet apps detect the encoding.
		echo "\xEF\xBB\xBF" . self::csv_line( $headers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML.

		$page = 1;
		do {
			$result = Submissions_Repo::query(
				array(
					'form_id'  => $form_id,
					'per_page' => 200,
					'page'     => $page,
					'order'    => 'ASC',
				)
			);
			foreach ( $result['items'] as $item ) {
				$line = array( $item['id'], $item['created_at'], $item['page_url'] );
				foreach ( $config['fields'] as $field ) {
					$line[] = Placeholders::format_value( isset( $item['data'][ $field['key'] ] ) ? $item['data'][ $field['key'] ] : '' );
				}
				echo self::csv_line( $line ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML.
			}
			++$page;
			$fetched = count( $result['items'] );
		} while ( 200 === $fetched );
	}

	/**
	 * Builds one CSV line, neutralising spreadsheet formulas.
	 *
	 * @param array $cells Cells.
	 * @return string
	 */
	private static function csv_line( array $cells ) {
		$out = array();
		foreach ( $cells as $cell ) {
			$cell = (string) $cell;
			if ( '' !== $cell && in_array( $cell[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
				$cell = "'" . $cell;
			}
			$out[] = '"' . str_replace( '"', '""', $cell ) . '"';
		}
		return implode( ',', $out ) . "\r\n";
	}
}
