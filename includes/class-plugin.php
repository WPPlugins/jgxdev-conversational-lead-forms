<?php
/**
 * Main plugin loader.
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * Wires every module to WordPress.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Registers hooks.
	 */
	private function __construct() {
		Activator::maybe_upgrade();

		add_action( 'init', array( Form_Post_Type::class, 'register' ) );
		add_action( 'init', array( Renderer::class, 'register' ) );
		add_action( 'rest_api_init', array( Rest_Controller::class, 'register_routes' ) );
		add_action( Webhook::CRON_HOOK, array( Webhook::class, 'process' ), 10, 1 );
		add_action( Mailer::CRON_HOOK, array( Mailer::class, 'process' ), 10, 1 );

		Privacy::register();
		Elementor\Elementor::register();

		if ( is_admin() ) {
			Admin\Admin::register();
			Admin\Admin_Actions::register();
		}
	}

	/**
	 * Capability required to manage forms and submissions.
	 *
	 * @return string
	 */
	public static function capability() {
		/**
		 * Filters the capability required to manage JGXDev Conversational Lead Forms.
		 *
		 * @param string $capability Default 'manage_options'.
		 */
		return (string) apply_filters( 'jgxlead_capability', 'manage_options' );
	}
}
