<?php
/**
 * Notification emails.
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * Sends the admin notification and the client confirmation.
 */
class Mailer {

	const CRON_HOOK = 'jgxlead_send_emails';

	/**
	 * Schedules both emails for a new submission so the visitor doesn't wait on SMTP.
	 *
	 * The caller is expected to call spawn_cron() once everything is queued.
	 *
	 * @param int   $submission_id Submission ID.
	 * @param array $config        Form configuration.
	 */
	public static function queue( $submission_id, array $config ) {
		/**
		 * Filters whether notification emails are sent in the background (WP-Cron).
		 * Return false to send them during the submit request instead.
		 *
		 * @param bool  $async         Default true.
		 * @param int   $submission_id Submission ID.
		 * @param array $config        Form configuration.
		 */
		if ( ! apply_filters( 'jgxlead_async_emails', true, $submission_id, $config ) ) {
			$submission = Submissions_Repo::get( $submission_id );
			if ( $submission ) {
				self::send_admin( $submission, $config );
				self::send_client( $submission, $config );
			}
			return;
		}

		Submissions_Repo::update(
			$submission_id,
			array(
				'admin_email_status'  => 'pending',
				'client_email_status' => 'pending',
			)
		);
		wp_schedule_single_event( time(), self::CRON_HOOK, array( (int) $submission_id ) );
	}

	/**
	 * Cron callback: sends whichever emails are still pending.
	 *
	 * Checking the status keeps it idempotent if the event runs twice.
	 *
	 * @param int $submission_id Submission ID.
	 */
	public static function process( $submission_id ) {
		$submission = Submissions_Repo::get( $submission_id );
		if ( ! $submission ) {
			return;
		}
		$config = Form_Config::get( (int) $submission['form_id'] );
		if ( 'pending' === $submission['admin_email_status'] ) {
			self::send_admin( $submission, $config );
		}
		if ( 'pending' === $submission['client_email_status'] ) {
			self::send_client( $submission, $config );
		}
	}

	/**
	 * Sends the admin notification and records the result.
	 *
	 * @param array $submission Submission row.
	 * @param array $config     Form configuration.
	 * @return string Status: sent, failed or disabled.
	 */
	public static function send_admin( array $submission, array $config ) {
		$settings = $config['emails']['admin'];
		if ( ! $settings['enabled'] ) {
			return self::record( $submission['id'], 'admin_email_status', 'disabled' );
		}

		$to = $settings['to'] ? array_map( 'trim', explode( ',', $settings['to'] ) ) : array( get_option( 'admin_email' ) );

		$headers  = array();
		$reply_to = self::answer( $submission, $settings['reply_to_field'] );
		if ( $reply_to && is_email( $reply_to ) ) {
			$headers[] = 'Reply-To: ' . $reply_to;
		}

		$sent = self::send( 'admin', $to, $settings['subject'], $settings['body'], $headers, $submission, $config );
		return self::record( $submission['id'], 'admin_email_status', $sent ? 'sent' : 'failed' );
	}

	/**
	 * Sends the confirmation to the person who filled the form.
	 *
	 * @param array $submission Submission row.
	 * @param array $config     Form configuration.
	 * @return string Status: sent, failed or disabled.
	 */
	public static function send_client( array $submission, array $config ) {
		$settings = $config['emails']['client'];
		$to       = self::answer( $submission, $settings['email_field'] );
		if ( ! $settings['enabled'] || ! $to || ! is_email( $to ) ) {
			return self::record( $submission['id'], 'client_email_status', 'disabled' );
		}

		$sent = self::send( 'client', array( $to ), $settings['subject'], $settings['body'], array(), $submission, $config );
		return self::record( $submission['id'], 'client_email_status', $sent ? 'sent' : 'failed' );
	}

	/**
	 * Builds and sends an HTML email.
	 *
	 * @param string   $type       admin or client.
	 * @param string[] $to         Recipients.
	 * @param string   $subject    Subject template.
	 * @param string   $body       Body template.
	 * @param string[] $headers    Extra headers.
	 * @param array    $submission Submission row.
	 * @param array    $config     Form configuration.
	 * @return bool
	 */
	private static function send( $type, array $to, $subject, $body, array $headers, array $submission, array $config ) {
		$subject   = str_replace( array( "\r", "\n" ), ' ', Placeholders::replace( $subject, $submission, $config, 'text' ) );
		$html      = wpautop( Placeholders::replace( $body, $submission, $config, 'html' ) );
		$headers[] = 'Content-Type: text/html; charset=UTF-8';

		/**
		 * Filters the email arguments before sending.
		 *
		 * @param array  $args       to, subject, message, headers.
		 * @param string $type       admin or client.
		 * @param array  $submission Submission row.
		 * @param array  $config     Form configuration.
		 */
		$args = apply_filters(
			'jgxlead_email_args',
			array(
				'to'      => $to,
				'subject' => $subject,
				'message' => self::wrap( $html ),
				'headers' => $headers,
			),
			$type,
			$submission,
			$config
		);

		return (bool) wp_mail( $args['to'], $args['subject'], $args['message'], $args['headers'] );
	}

	/**
	 * Wraps the body in a minimal HTML document.
	 *
	 * @param string $html Body.
	 * @return string
	 */
	private static function wrap( $html ) {
		return '<!DOCTYPE html><html><body style="font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.5;color:#1f2937;">'
			. $html
			. '</body></html>';
	}

	/**
	 * Returns a scalar answer by key.
	 *
	 * @param array  $submission Submission row.
	 * @param string $key        Field key.
	 * @return string
	 */
	private static function answer( array $submission, $key ) {
		if ( ! $key || ! isset( $submission['data'][ $key ] ) || ! is_string( $submission['data'][ $key ] ) ) {
			return '';
		}
		return $submission['data'][ $key ];
	}

	/**
	 * Persists a status column.
	 *
	 * @param int    $id     Submission ID.
	 * @param string $column Column.
	 * @param string $status Status.
	 * @return string
	 */
	private static function record( $id, $column, $status ) {
		Submissions_Repo::update( $id, array( $column => $status ) );
		return $status;
	}
}
