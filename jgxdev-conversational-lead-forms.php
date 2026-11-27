<?php
/**
 * Plugin Name:       JGXDev Conversational Lead Forms
 * Plugin URI:        https://wordpress.org/plugins/jgxdev-conversational-lead-forms/
 * Description:       Conversational, one-question-at-a-time lead forms with email notifications, a submissions inbox and configurable webhooks. Works with shortcodes and Elementor.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            jgxdev
 * Author URI:        https://profiles.wordpress.org/jgxdev/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       jgxdev-conversational-lead-forms
 * Domain Path:       /languages
 *
 * @package JGXLead
 */

defined( 'ABSPATH' ) || exit;

define( 'JGXLEAD_VERSION', '1.0.0' );
define( 'JGXLEAD_FILE', __FILE__ );
define( 'JGXLEAD_DIR', plugin_dir_path( __FILE__ ) );
define( 'JGXLEAD_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'JGXLead\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$name     = array_pop( $parts );
		$dir      = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file     = JGXLEAD_DIR . 'includes/' . $dir . 'class-' . strtolower( str_replace( '_', '-', $name ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'JGXLead\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'JGXLead\\Activator', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'JGXLead\\Plugin', 'instance' ) );
