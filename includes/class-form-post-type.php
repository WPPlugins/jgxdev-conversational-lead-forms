<?php
/**
 * Form custom post type.
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the jgxlead_form post type.
 */
class Form_Post_Type {

	const POST_TYPE = 'jgxlead_form';

	/**
	 * Registers the post type.
	 */
	public static function register() {
		if ( post_type_exists( self::POST_TYPE ) ) {
			return;
		}

		$cap = Plugin::capability();

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Forms', 'jgxdev-conversational-lead-forms' ),
					'singular_name'      => __( 'Form', 'jgxdev-conversational-lead-forms' ),
					'add_new'            => __( 'Add New Form', 'jgxdev-conversational-lead-forms' ),
					'add_new_item'       => __( 'Add New Form', 'jgxdev-conversational-lead-forms' ),
					'edit_item'          => __( 'Edit Form', 'jgxdev-conversational-lead-forms' ),
					'new_item'           => __( 'New Form', 'jgxdev-conversational-lead-forms' ),
					'view_item'          => __( 'View Form', 'jgxdev-conversational-lead-forms' ),
					'search_items'       => __( 'Search Forms', 'jgxdev-conversational-lead-forms' ),
					'not_found'          => __( 'No forms found.', 'jgxdev-conversational-lead-forms' ),
					'not_found_in_trash' => __( 'No forms found in Trash.', 'jgxdev-conversational-lead-forms' ),
					'all_items'          => __( 'Forms', 'jgxdev-conversational-lead-forms' ),
					'menu_name'          => __( 'Lead Forms', 'jgxdev-conversational-lead-forms' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title' ),
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'create_posts'           => $cap,
					'delete_published_posts' => $cap,
					'delete_others_posts'    => $cap,
					'edit_published_posts'   => $cap,
				),
				'map_meta_cap'        => false,
			)
		);
	}

	/**
	 * Returns published forms as id => title.
	 *
	 * @return array<int,string>
	 */
	public static function get_choices() {
		$posts   = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$choices = array();
		foreach ( $posts as $post ) {
			/* translators: %d: form ID. */
			$choices[ $post->ID ] = $post->post_title ? $post->post_title : sprintf( __( 'Form #%d', 'jgxdev-conversational-lead-forms' ), $post->ID );
		}
		return $choices;
	}
}
