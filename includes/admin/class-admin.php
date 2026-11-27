<?php
/**
 * Admin menu, form builder screen and settings.
 *
 * @package JGXLead
 */

namespace JGXLead\Admin;

use JGXLead\Form_Config;
use JGXLead\Form_Post_Type;
use JGXLead\Plugin;
use JGXLead\Renderer;
use JGXLead\Form_Config as Config;

defined( 'ABSPATH' ) || exit;

/**
 * Registers admin screens.
 */
class Admin {

	const MENU_SLUG      = 'jgxlead';
	const SETTINGS_SLUG  = 'jgxlead-settings';
	const OPTION_CLEANUP = 'jgxlead_delete_data';
	const NONCE_ACTION   = 'jgxlead_save_config';

	/**
	 * Registers the hooks.
	 */
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ) );
		add_action( 'add_meta_boxes_' . Form_Post_Type::POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . Form_Post_Type::POST_TYPE, array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_filter( 'manage_' . Form_Post_Type::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . Form_Post_Type::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( JGXLEAD_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Builds the menu.
	 */
	public static function menu() {
		$cap = Plugin::capability();

		add_menu_page(
			__( 'JGXDev Conversational Lead Forms', 'jgxdev-conversational-lead-forms' ),
			__( 'Lead Forms', 'jgxdev-conversational-lead-forms' ),
			$cap,
			self::MENU_SLUG,
			array( Submissions_Page::class, 'render' ),
			'dashicons-feedback',
			26
		);
		add_submenu_page( self::MENU_SLUG, __( 'Submissions', 'jgxdev-conversational-lead-forms' ), __( 'Submissions', 'jgxdev-conversational-lead-forms' ), $cap, self::MENU_SLUG, array( Submissions_Page::class, 'render' ) );
		add_submenu_page( self::MENU_SLUG, __( 'Forms', 'jgxdev-conversational-lead-forms' ), __( 'Forms', 'jgxdev-conversational-lead-forms' ), $cap, 'edit.php?post_type=' . Form_Post_Type::POST_TYPE );
		add_submenu_page( self::MENU_SLUG, __( 'Add New Form', 'jgxdev-conversational-lead-forms' ), __( 'Add New Form', 'jgxdev-conversational-lead-forms' ), $cap, 'post-new.php?post_type=' . Form_Post_Type::POST_TYPE );
		add_submenu_page( self::MENU_SLUG, __( 'Settings', 'jgxdev-conversational-lead-forms' ), __( 'Settings', 'jgxdev-conversational-lead-forms' ), $cap, self::SETTINGS_SLUG, array( __CLASS__, 'settings_page' ) );
	}

	/**
	 * Keeps the JGXDev Conversational Lead Forms menu open on form screens.
	 *
	 * @param string $parent_file Parent file.
	 * @return string
	 */
	public static function parent_file( $parent_file ) {
		$screen = get_current_screen();
		if ( $screen && Form_Post_Type::POST_TYPE === $screen->post_type ) {
			return self::MENU_SLUG;
		}
		return $parent_file;
	}

	/**
	 * Adds the builder and shortcode meta boxes.
	 */
	public static function meta_boxes() {
		add_meta_box( 'jgxlead-builder', __( 'Form builder', 'jgxdev-conversational-lead-forms' ), array( __CLASS__, 'builder_box' ), Form_Post_Type::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'jgxlead-embed', __( 'Embed', 'jgxdev-conversational-lead-forms' ), array( __CLASS__, 'embed_box' ), Form_Post_Type::POST_TYPE, 'side' );
	}

	/**
	 * Builder meta box: React mount point plus hidden input.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function builder_box( $post ) {
		wp_nonce_field( self::NONCE_ACTION, 'jgxlead_nonce' );
		printf(
			'<input type="hidden" id="jgxlead-config" name="jgxlead_config" value="%s" />',
			esc_attr( wp_json_encode( Form_Config::get( $post->ID ) ) )
		);
		echo '<div id="jgxlead-builder-root"><p>' . esc_html__( 'Loading builder...', 'jgxdev-conversational-lead-forms' ) . '</p></div>';
	}

	/**
	 * Embed meta box.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function embed_box( $post ) {
		$shortcode = sprintf( '[%s id="%d"]', Renderer::SHORTCODE, $post->ID );
		echo '<p>' . esc_html__( 'Paste this shortcode in any page, or use the "Lead Forms" widget in Elementor.', 'jgxdev-conversational-lead-forms' ) . '</p>';
		printf( '<input type="text" readonly class="widefat code" value="%s" onfocus="this.select();" />', esc_attr( $shortcode ) );
	}

	/**
	 * Saves the builder configuration.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['jgxlead_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['jgxlead_nonce'] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( Plugin::capability() ) ) {
			return;
		}
		if ( ! isset( $_POST['jgxlead_config'] ) ) {
			return;
		}
		// Decoded JSON is fully sanitized by Form_Config::sanitize() inside save().
		$raw     = wp_unslash( $_POST['jgxlead_config'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$decoded = json_decode( (string) $raw, true );
		if ( is_array( $decoded ) ) {
			Form_Config::save( $post_id, $decoded );
		}
	}

	/**
	 * Loads the builder on form edit screens.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || Form_Post_Type::POST_TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$asset_file = JGXLEAD_DIR . 'build/builder.asset.php';
		if ( ! is_readable( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;
		wp_enqueue_script( 'jgxlead-builder', JGXLEAD_URL . 'build/builder.js', $asset['dependencies'], $asset['version'], true );
		wp_enqueue_style( 'jgxlead-builder', JGXLEAD_URL . 'build/style-builder.css', array( 'wp-components' ), $asset['version'] );
		wp_set_script_translations( 'jgxlead-builder', 'jgxdev-conversational-lead-forms', JGXLEAD_DIR . 'languages' );

		$post_id = get_the_ID();
		wp_add_inline_script(
			'jgxlead-builder',
			'window.jgxleadBuilder = ' . wp_json_encode(
				array(
					'formId'      => $post_id ? (int) $post_id : 0,
					'fieldTypes'  => Form_Config::FIELD_TYPES,
					'optionTypes' => Form_Config::OPTION_TYPES,
					'metaFields'  => Form_Config::META_FIELDS,
					'adminEmail'  => get_option( 'admin_email' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Registers the plugin settings.
	 */
	public static function register_settings() {
		register_setting(
			'jgxlead_settings',
			self::OPTION_CLEANUP,
			array(
				'type'              => 'boolean',
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
	}

	/**
	 * Renders the settings page.
	 */
	public static function settings_page() {
		if ( ! current_user_can( Plugin::capability() ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'JGXDev Conversational Lead Forms settings', 'jgxdev-conversational-lead-forms' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'jgxlead_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Uninstall', 'jgxdev-conversational-lead-forms' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_CLEANUP ); ?>" value="1" <?php checked( (bool) get_option( self::OPTION_CLEANUP ) ); ?> />
								<?php esc_html_e( 'Delete all forms, submissions and settings when the plugin is deleted.', 'jgxdev-conversational-lead-forms' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Adds the shortcode column to the forms list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$date = isset( $columns['date'] ) ? $columns['date'] : null;
		unset( $columns['date'] );
		$columns['jgxlead_shortcode']   = __( 'Shortcode', 'jgxdev-conversational-lead-forms' );
		$columns['jgxlead_submissions'] = __( 'Submissions', 'jgxdev-conversational-lead-forms' );
		if ( $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * Renders custom columns.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column_content( $column, $post_id ) {
		if ( 'jgxlead_shortcode' === $column ) {
			printf( '<code>[%s id="%d"]</code>', esc_html( Renderer::SHORTCODE ), (int) $post_id );
		} elseif ( 'jgxlead_submissions' === $column ) {
			$result = \JGXLead\Submissions_Repo::query(
				array(
					'form_id'  => $post_id,
					'per_page' => 1,
				)
			);
			printf(
				'<a href="%s">%d</a>',
				esc_url(
					add_query_arg(
						array(
							'page'    => self::MENU_SLUG,
							'form_id' => $post_id,
						),
						admin_url( 'admin.php' )
					)
				),
				(int) $result['total']
			);
		}
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'edit.php?post_type=' . Form_Post_Type::POST_TYPE ) ), esc_html__( 'Forms', 'jgxdev-conversational-lead-forms' ) )
		);
		return $links;
	}
}
