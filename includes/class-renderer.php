<?php
/**
 * Front-end rendering (shortcode and shared markup).
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * Outputs the form container that the front-end script turns into the conversational UI.
 */
class Renderer {

	const SHORTCODE = 'jgxlead';
	const HANDLE    = 'jgxlead-frontend';

	/**
	 * Counter for unique DOM IDs.
	 *
	 * @var int
	 */
	private static $instance = 0;

	/**
	 * Registers the shortcode and assets.
	 */
	public static function register() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		// Elementor's editor preview also needs the assets registered.
		add_action( 'elementor/frontend/before_register_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Registers (not enqueues) the front-end script and style.
	 */
	public static function register_assets() {
		if ( wp_script_is( self::HANDLE, 'registered' ) ) {
			return;
		}
		$asset_file = JGXLEAD_DIR . 'build/frontend.asset.php';
		$asset      = is_readable( $asset_file ) ? require $asset_file : array(
			'dependencies' => array(),
			'version'      => JGXLEAD_VERSION,
		);
		wp_register_script(
			self::HANDLE,
			JGXLEAD_URL . 'build/frontend.js',
			$asset['dependencies'],
			$asset['version'],
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style( self::HANDLE, JGXLEAD_URL . 'build/style-frontend.css', array(), $asset['version'] );
	}

	/**
	 * Shortcode callback: [jgxlead id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, self::SHORTCODE );
		return self::render( absint( $atts['id'] ) );
	}

	/**
	 * Renders a form.
	 *
	 * @param int   $form_id   Form ID.
	 * @param array $overrides Optional appearance overrides (used by Elementor).
	 * @return string
	 */
	public static function render( $form_id, array $overrides = array() ) {
		$form = $form_id ? get_post( $form_id ) : null;
		if ( ! $form || Form_Post_Type::POST_TYPE !== $form->post_type || 'publish' !== $form->post_status ) {
			if ( current_user_can( Plugin::capability() ) ) {
				return '<p class="jgxlead-form-notice">' . esc_html__( 'JGXDev Conversational Lead Forms: select a published form.', 'jgxdev-conversational-lead-forms' ) . '</p>';
			}
			return '';
		}

		self::register_assets();
		wp_enqueue_script( self::HANDLE );
		wp_enqueue_style( self::HANDLE );

		$config     = Form_Config::get( $form_id );
		$appearance = array_merge( $config['appearance'], array_filter( $overrides ) );
		++self::$instance;

		$style = sprintf(
			'--jgxlead-primary:%1$s;--jgxlead-bg:%2$s;--jgxlead-text:%3$s;--jgxlead-min-height:%4$dpx;',
			$appearance['primary_color'],
			$appearance['background_color'],
			$appearance['text_color'],
			(int) $appearance['min_height']
		);

		return sprintf(
			'<div id="%1$s" class="jgxlead-form jgxlead-layout-%2$s" style="%3$s" data-jgxlead="%4$s"><noscript>%5$s</noscript></div>',
			esc_attr( 'jgxlead-form-' . $form_id . '-' . self::$instance ),
			esc_attr( $appearance['layout'] ),
			esc_attr( $style ),
			esc_attr( wp_json_encode( self::public_config( $form_id, $config ) ) ),
			esc_html__( 'Please enable JavaScript to fill in this form.', 'jgxdev-conversational-lead-forms' )
		);
	}

	/**
	 * The subset of the configuration that is safe to expose publicly.
	 *
	 * @param int   $form_id Form ID.
	 * @param array $config  Form configuration.
	 * @return array
	 */
	private static function public_config( $form_id, array $config ) {
		$fields = array();
		foreach ( $config['fields'] as $field ) {
			$fields[] = array_intersect_key( $field, array_flip( array( 'key', 'type', 'label', 'description', 'placeholder', 'required', 'options' ) ) );
		}
		return array(
			'formId'      => $form_id,
			'endpoint'    => esc_url_raw( rest_url( Rest_Controller::NAMESPACE_V1 . '/forms/' . $form_id . '/submit' ) ),
			'token'       => Submission_Handler::make_token( $form_id ),
			'fields'      => $fields,
			'welcome'     => $config['welcome'],
			'submitLabel' => $config['submit_label'] ? $config['submit_label'] : __( 'Submit', 'jgxdev-conversational-lead-forms' ),
			'i18n'        => array(
				'ok'           => __( 'OK', 'jgxdev-conversational-lead-forms' ),
				'next'         => __( 'Next', 'jgxdev-conversational-lead-forms' ),
				'back'         => __( 'Previous', 'jgxdev-conversational-lead-forms' ),
				'pressEnter'   => __( 'press Enter ↵', 'jgxdev-conversational-lead-forms' ),
				'shiftEnter'   => __( 'Shift ↑ + Enter ↵ to make a line break', 'jgxdev-conversational-lead-forms' ),
				'required'     => __( 'Please fill this in.', 'jgxdev-conversational-lead-forms' ),
				'invalidEmail' => __( 'Please enter a valid email address.', 'jgxdev-conversational-lead-forms' ),
				'invalidPhone' => __( 'Please enter a valid phone number.', 'jgxdev-conversational-lead-forms' ),
				'invalidNum'   => __( 'Please enter a number.', 'jgxdev-conversational-lead-forms' ),
				'choose'       => __( 'Choose an option', 'jgxdev-conversational-lead-forms' ),
				'chooseMany'   => __( 'Choose as many as you like', 'jgxdev-conversational-lead-forms' ),
				'yes'          => __( 'Yes', 'jgxdev-conversational-lead-forms' ),
				'no'           => __( 'No', 'jgxdev-conversational-lead-forms' ),
				'accept'       => __( 'I accept', 'jgxdev-conversational-lead-forms' ),
				'sending'      => __( 'Sending...', 'jgxdev-conversational-lead-forms' ),
				'error'        => __( 'Something went wrong. Please try again.', 'jgxdev-conversational-lead-forms' ),
				'redirecting'  => __( 'Redirecting...', 'jgxdev-conversational-lead-forms' ),
				/* translators: 1: answered questions, 2: total questions. */
				'progress'     => __( '%1$d of %2$d answered', 'jgxdev-conversational-lead-forms' ),
			),
		);
	}
}
