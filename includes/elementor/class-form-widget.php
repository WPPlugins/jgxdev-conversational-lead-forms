<?php
/**
 * Elementor widget.
 *
 * @package JGXLead
 */

namespace JGXLead\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use JGXLead\Form_Post_Type;
use JGXLead\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * "Lead Forms" widget for Elementor.
 */
class Form_Widget extends Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'jgxlead';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Lead Forms', 'jgxdev-conversational-lead-forms' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-form-horizontal';
	}

	/**
	 * Panel categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'form', 'contact', 'lead', 'typeform', 'conversational' );
	}

	/**
	 * Front-end script dependencies.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( Renderer::HANDLE );
	}

	/**
	 * Front-end style dependencies.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( Renderer::HANDLE );
	}

	/**
	 * Registers the controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_form',
			array( 'label' => __( 'Form', 'jgxdev-conversational-lead-forms' ) )
		);

		$this->add_control(
			'form_id',
			array(
				'label'       => __( 'Form', 'jgxdev-conversational-lead-forms' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array( '' => __( '- Select a form -', 'jgxdev-conversational-lead-forms' ) ) + Form_Post_Type::get_choices(),
				'default'     => '',
				'description' => sprintf(
					/* translators: %s: link to create a form. */
					__( 'Create and edit forms in %s.', 'jgxdev-conversational-lead-forms' ),
					'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . Form_Post_Type::POST_TYPE ) ) . '" target="_blank">' . esc_html__( 'Lead Forms > Forms', 'jgxdev-conversational-lead-forms' ) . '</a>'
				),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'jgxdev-conversational-lead-forms' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					''           => __( 'Form default', 'jgxdev-conversational-lead-forms' ),
					'inline'     => __( 'Inline', 'jgxdev-conversational-lead-forms' ),
					'fullscreen' => __( 'Full screen', 'jgxdev-conversational-lead-forms' ),
				),
				'default' => '',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Colors and size', 'jgxdev-conversational-lead-forms' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$colors = array(
			'primary_color'    => __( 'Accent color', 'jgxdev-conversational-lead-forms' ),
			'background_color' => __( 'Background color', 'jgxdev-conversational-lead-forms' ),
			'text_color'       => __( 'Text color', 'jgxdev-conversational-lead-forms' ),
		);
		foreach ( $colors as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'       => $label,
					'type'        => Controls_Manager::COLOR,
					'description' => __( 'Leave empty to use the form setting.', 'jgxdev-conversational-lead-forms' ),
				)
			);
		}

		$this->add_control(
			'min_height',
			array(
				'label' => __( 'Minimum height (px)', 'jgxdev-conversational-lead-forms' ),
				'type'  => Controls_Manager::NUMBER,
				'min'   => 200,
				'max'   => 1200,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Renders the widget.
	 */
	protected function render() {
		$settings  = $this->get_settings_for_display();
		$overrides = array(
			'layout'           => in_array( $settings['layout'], array( 'inline', 'fullscreen' ), true ) ? $settings['layout'] : '',
			'primary_color'    => sanitize_hex_color( (string) $settings['primary_color'] ),
			'background_color' => sanitize_hex_color( (string) $settings['background_color'] ),
			'text_color'       => sanitize_hex_color( (string) $settings['text_color'] ),
			'min_height'       => $settings['min_height'] ? max( 200, min( 1200, absint( $settings['min_height'] ) ) ) : 0,
		);
		// Output is escaped inside Renderer::render().
		echo Renderer::render( absint( $settings['form_id'] ), $overrides ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
