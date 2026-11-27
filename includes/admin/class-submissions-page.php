<?php
/**
 * Submissions screen (list and detail).
 *
 * @package JGXLead
 */

namespace JGXLead\Admin;

use JGXLead\Form_Config;
use JGXLead\Placeholders;
use JGXLead\Plugin;
use JGXLead\Submissions_Repo;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the Submissions admin page.
 */
class Submissions_Page {

	/**
	 * URL of the detail view.
	 *
	 * @param int $id Submission ID.
	 * @return string
	 */
	public static function view_url( $id ) {
		return add_query_arg(
			array(
				'page'   => Admin::MENU_SLUG,
				'action' => 'view',
				'id'     => (int) $id,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Page callback.
	 */
	public static function render() {
		if ( ! current_user_can( Plugin::capability() ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Navigation only.
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
		$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		// phpcs:enable

		echo '<div class="wrap">';
		self::notices();
		if ( 'view' === $action && $id ) {
			self::render_detail( $id );
		} else {
			self::render_list();
		}
		echo '</div>';
	}

	/**
	 * List view.
	 */
	private static function render_list() {
		$table = new Submissions_Table();
		$table->prepare_items();
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Submissions', 'jgxdev-conversational-lead-forms' ) . '</h1>';
		echo '<hr class="wp-header-end" />';
		echo '<form method="get">';
		printf( '<input type="hidden" name="page" value="%s" />', esc_attr( Admin::MENU_SLUG ) );
		$table->search_box( __( 'Search submissions', 'jgxdev-conversational-lead-forms' ), 'jgxlead-search' );
		$table->display();
		echo '</form>';
	}

	/**
	 * Detail view.
	 *
	 * @param int $id Submission ID.
	 */
	private static function render_detail( $id ) {
		$submission = Submissions_Repo::get( $id );
		$back       = add_query_arg( 'page', Admin::MENU_SLUG, admin_url( 'admin.php' ) );
		if ( ! $submission ) {
			echo '<h1>' . esc_html__( 'Submission not found', 'jgxdev-conversational-lead-forms' ) . '</h1>';
			printf( '<p><a href="%s">%s</a></p>', esc_url( $back ), esc_html__( 'Back to submissions', 'jgxdev-conversational-lead-forms' ) );
			return;
		}
		$config = Form_Config::get( (int) $submission['form_id'] );
		$date   = get_date_from_gmt( $submission['created_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );

		/* translators: %d: submission ID. */
		echo '<h1 class="wp-heading-inline">' . esc_html( sprintf( __( 'Submission #%d', 'jgxdev-conversational-lead-forms' ), $id ) ) . '</h1> ';
		printf( '<a class="page-title-action" href="%s">%s</a>', esc_url( $back ), esc_html__( 'Back to submissions', 'jgxdev-conversational-lead-forms' ) );
		echo '<hr class="wp-header-end" />';

		echo '<div id="poststuff"><div id="post-body" class="metabox-holder columns-2"><div id="post-body-content">';
		echo '<div class="postbox"><div class="postbox-header"><h2>' . esc_html__( 'Answers', 'jgxdev-conversational-lead-forms' ) . '</h2></div><div class="inside">';
		echo '<table class="widefat striped"><tbody>';
		foreach ( Placeholders::rows( $submission, $config ) as $row ) {
			printf( '<tr><th style="width:30%%">%s</th><td>%s</td></tr>', esc_html( $row['label'] ), nl2br( esc_html( $row['value'] ) ) );
		}
		echo '</tbody></table></div></div></div>';

		$attempts = (int) $submission['webhook_attempts'];
		$webhook  = self::status_badge( $submission['webhook_status'], $submission['webhook_code'] ? (string) $submission['webhook_code'] : '' );
		if ( $attempts ) {
			/* translators: %d: number of attempts. */
			$webhook .= ' ' . esc_html( sprintf( _n( '%d attempt', '%d attempts', $attempts, 'jgxdev-conversational-lead-forms' ), $attempts ) );
		}
		$page = $submission['page_url'] ? sprintf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $submission['page_url'] ), esc_html( $submission['page_url'] ) ) : '-';

		$details = array(
			array( __( 'Form', 'jgxdev-conversational-lead-forms' ), esc_html( get_the_title( (int) $submission['form_id'] ) ) ),
			array( __( 'Date', 'jgxdev-conversational-lead-forms' ), esc_html( $date ) ),
			array( __( 'Page', 'jgxdev-conversational-lead-forms' ), $page ),
			array( __( 'Admin email', 'jgxdev-conversational-lead-forms' ), self::status_badge( $submission['admin_email_status'] ) ),
			array( __( 'Client email', 'jgxdev-conversational-lead-forms' ), self::status_badge( $submission['client_email_status'] ) ),
			array( __( 'Webhook', 'jgxdev-conversational-lead-forms' ), $webhook ),
		);

		echo '<div id="postbox-container-1" class="postbox-container"><div class="postbox"><div class="postbox-header"><h2>' . esc_html__( 'Details', 'jgxdev-conversational-lead-forms' ) . '</h2></div><div class="inside">';
		echo '<ul>';
		foreach ( $details as $detail ) {
			echo '<li><strong>' . esc_html( $detail[0] ) . ':</strong> ' . wp_kses_post( $detail[1] ) . '</li>';
		}
		echo '</ul>';
		if ( ! empty( $submission['webhook_response'] ) ) {
			echo '<p><strong>' . esc_html__( 'Last webhook response', 'jgxdev-conversational-lead-forms' ) . '</strong></p>';
			echo '<pre style="white-space:pre-wrap;max-height:160px;overflow:auto;background:#f6f7f7;padding:8px;">' . esc_html( $submission['webhook_response'] ) . '</pre>';
		}
		echo '<p>';
		printf( '<a class="button button-primary" href="%s">%s</a> ', esc_url( Admin_Actions::url( 'resend_email', array( 'id' => $id ) ) ), esc_html__( 'Resend admin email', 'jgxdev-conversational-lead-forms' ) );
		printf( '<a class="button" href="%s">%s</a>', esc_url( Admin_Actions::url( 'resend_webhook', array( 'id' => $id ) ) ), esc_html__( 'Resend webhook', 'jgxdev-conversational-lead-forms' ) );
		echo '</p><p>';
		printf( '<a class="submitdelete" style="color:#b32d2e" href="%s">%s</a>', esc_url( Admin_Actions::url( 'delete', array( 'id' => $id ) ) ), esc_html__( 'Delete submission', 'jgxdev-conversational-lead-forms' ) );
		echo '</p></div></div></div></div></div>';
	}

	/**
	 * Small colored status label.
	 *
	 * @param string $status Status key.
	 * @param string $prefix Optional text shown before the status.
	 * @return string Safe HTML.
	 */
	public static function status_badge( $status, $prefix = '' ) {
		$labels = array(
			'sent'     => array( __( 'Sent', 'jgxdev-conversational-lead-forms' ), '#00a32a' ),
			'failed'   => array( __( 'Failed', 'jgxdev-conversational-lead-forms' ), '#d63638' ),
			'pending'  => array( __( 'Pending', 'jgxdev-conversational-lead-forms' ), '#dba617' ),
			'disabled' => array( __( 'Off', 'jgxdev-conversational-lead-forms' ), '#8c8f94' ),
		);
		$label  = isset( $labels[ $status ] ) ? $labels[ $status ] : array( '-', '#8c8f94' );
		$text   = $prefix ? $prefix . ': ' . $label[0] : $label[0];
		return sprintf( '<span style="display:inline-block;padding:1px 8px;border-radius:10px;font-size:12px;color:#fff;background:%1$s">%2$s</span>', esc_attr( $label[1] ), esc_html( $text ) );
	}

	/**
	 * Result notices after actions.
	 */
	private static function notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$notice = isset( $_GET['jgxlead_notice'] ) ? sanitize_key( $_GET['jgxlead_notice'] ) : '';
		$map    = array(
			'email_sent'     => array( 'success', __( 'Admin email sent.', 'jgxdev-conversational-lead-forms' ) ),
			'email_failed'   => array( 'error', __( 'The admin email could not be sent. Check your mail configuration.', 'jgxdev-conversational-lead-forms' ) ),
			'email_disabled' => array( 'warning', __( 'The admin email is disabled for this form.', 'jgxdev-conversational-lead-forms' ) ),
			'webhook_sent'   => array( 'success', __( 'Webhook delivered.', 'jgxdev-conversational-lead-forms' ) ),
			'webhook_failed' => array( 'error', __( 'The webhook request failed. See the submission details.', 'jgxdev-conversational-lead-forms' ) ),
			'webhook_none'   => array( 'warning', __( 'This form has no webhook URL.', 'jgxdev-conversational-lead-forms' ) ),
			'deleted'        => array( 'success', __( 'Submissions deleted.', 'jgxdev-conversational-lead-forms' ) ),
		);
		if ( isset( $map[ $notice ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $map[ $notice ][0] ), esc_html( $map[ $notice ][1] ) );
		}
	}
}
