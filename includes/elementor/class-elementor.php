<?php
/**
 * Elementor integration loader.
 *
 * @package JGXLead
 */

namespace JGXLead\Elementor;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the widget only when Elementor is active.
 */
class Elementor {

	/**
	 * Registers the hooks.
	 */
	public static function register() {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
	}

	/**
	 * Registers the JGXDev Conversational Lead Forms widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public static function register_widget( $widgets_manager ) {
		require_once JGXLEAD_DIR . 'includes/elementor/class-form-widget.php';
		$widgets_manager->register( new Form_Widget() );
	}
}
