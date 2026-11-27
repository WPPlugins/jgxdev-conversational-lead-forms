<?php
/**
 * Activation, deactivation and schema upgrades.
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and upgrades the submissions table.
 */
class Activator {

	const DB_VERSION        = '1.0.0';
	const DB_VERSION_OPTION = 'jgxlead_db_version';

	/**
	 * Runs on plugin activation.
	 */
	public static function activate() {
		self::create_tables();
		Form_Post_Type::register();
		flush_rewrite_rules();
	}

	/**
	 * Runs on plugin deactivation.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( Webhook::CRON_HOOK );
		wp_clear_scheduled_hook( Mailer::CRON_HOOK );
	}

	/**
	 * Creates the table when the stored schema version is outdated.
	 */
	public static function maybe_upgrade() {
		if ( get_option( self::DB_VERSION_OPTION ) !== self::DB_VERSION ) {
			self::create_tables();
		}
	}

	/**
	 * Creates or updates the submissions table with dbDelta.
	 */
	public static function create_tables() {
		global $wpdb;

		$table           = Submissions_Repo::table();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			form_id bigint(20) unsigned NOT NULL DEFAULT 0,
			data longtext NOT NULL,
			page_url varchar(2048) NOT NULL DEFAULT '',
			ip_hash varchar(64) NOT NULL DEFAULT '',
			user_agent varchar(255) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			admin_email_status varchar(20) NOT NULL DEFAULT '',
			client_email_status varchar(20) NOT NULL DEFAULT '',
			webhook_status varchar(20) NOT NULL DEFAULT '',
			webhook_code int(11) NOT NULL DEFAULT 0,
			webhook_attempts int(11) NOT NULL DEFAULT 0,
			webhook_last_at datetime NULL DEFAULT NULL,
			webhook_response text NULL,
			PRIMARY KEY  (id),
			KEY form_id (form_id),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
	}
}
