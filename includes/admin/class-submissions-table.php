<?php
/**
 * Submissions list table.
 *
 * @package JGXLead
 */

namespace JGXLead\Admin;

use JGXLead\Form_Config;
use JGXLead\Form_Post_Type;
use JGXLead\Placeholders;
use JGXLead\Submissions_Repo;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Lists submissions with filters and bulk delete.
 */
class Submissions_Table extends \WP_List_Table {

	/**
	 * Config cache per form.
	 *
	 * @var array<int,array>
	 */
	private $configs = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'submission',
				'plural'   => 'submissions',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'         => '<input type="checkbox" />',
			'summary'    => __( 'Submission', 'jgxdev-conversational-lead-forms' ),
			'form'       => __( 'Form', 'jgxdev-conversational-lead-forms' ),
			'emails'     => __( 'Emails', 'jgxdev-conversational-lead-forms' ),
			'webhook'    => __( 'Webhook', 'jgxdev-conversational-lead-forms' ),
			'created_at' => __( 'Date', 'jgxdev-conversational-lead-forms' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'created_at' => array( 'created_at', true ),
			'form'       => array( 'form_id', false ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array( 'delete' => __( 'Delete', 'jgxdev-conversational-lead-forms' ) );
	}

	/**
	 * Loads the items.
	 */
	public function prepare_items() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		$per_page = $this->get_items_per_page( 'jgxlead_per_page', 20 );
		$result   = Submissions_Repo::query(
			array(
				'form_id'  => isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0,
				'search'   => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
				'per_page' => $per_page,
				'page'     => $this->get_pagenum(),
				'orderby'  => isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'created_at',
				'order'    => isset( $_GET['order'] ) ? sanitize_key( $_GET['order'] ) : 'desc',
			)
		);
		// phpcs:enable

		$this->items           = $result['items'];
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'summary' );
		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * Form filter dropdown and export button.
	 *
	 * @param string $which top or bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$current = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="alignleft actions">';
		echo '<label class="screen-reader-text" for="jgxlead-filter">' . esc_html__( 'Filter by form', 'jgxdev-conversational-lead-forms' ) . '</label>';
		echo '<select name="form_id" id="jgxlead-filter"><option value="0">' . esc_html__( 'All forms', 'jgxdev-conversational-lead-forms' ) . '</option>';
		foreach ( Form_Post_Type::get_choices() as $id => $title ) {
			printf( '<option value="%d" %s>%s</option>', (int) $id, selected( $current, $id, false ), esc_html( $title ) );
		}
		echo '</select>';
		submit_button( __( 'Filter', 'jgxdev-conversational-lead-forms' ), '', 'filter_action', false );
		if ( $current ) {
			printf(
				' <a class="button" href="%s">%s</a>',
				esc_url( Admin_Actions::url( 'export', array( 'form_id' => $current ) ) ),
				esc_html__( 'Export CSV', 'jgxdev-conversational-lead-forms' )
			);
		}
		echo '</div>';
	}

	/**
	 * Checkbox column.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="ids[]" value="%d" />', (int) $item['id'] );
	}

	/**
	 * Summary column with row actions.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_summary( $item ) {
		$rows    = Placeholders::rows( $item, $this->config( (int) $item['form_id'] ) );
		$preview = array();
		foreach ( array_slice( $rows, 0, 3 ) as $row ) {
			if ( '' !== $row['value'] ) {
				$preview[] = wp_trim_words( $row['value'], 8 );
			}
		}
		$view_url = Submissions_Page::view_url( (int) $item['id'] );

		$actions = array(
			'view'           => sprintf( '<a href="%s">%s</a>', esc_url( $view_url ), esc_html__( 'View', 'jgxdev-conversational-lead-forms' ) ),
			'resend_email'   => sprintf( '<a href="%s">%s</a>', esc_url( Admin_Actions::url( 'resend_email', array( 'id' => $item['id'] ) ) ), esc_html__( 'Resend admin email', 'jgxdev-conversational-lead-forms' ) ),
			'resend_webhook' => sprintf( '<a href="%s">%s</a>', esc_url( Admin_Actions::url( 'resend_webhook', array( 'id' => $item['id'] ) ) ), esc_html__( 'Resend webhook', 'jgxdev-conversational-lead-forms' ) ),
			'delete'         => sprintf( '<a href="%s" class="submitdelete">%s</a>', esc_url( Admin_Actions::url( 'delete', array( 'id' => $item['id'] ) ) ), esc_html__( 'Delete', 'jgxdev-conversational-lead-forms' ) ),
		);

		return sprintf(
			'<strong><a class="row-title" href="%1$s">#%2$d</a></strong> %3$s %4$s',
			esc_url( $view_url ),
			(int) $item['id'],
			esc_html( implode( ' · ', $preview ) ),
			$this->row_actions( $actions )
		);
	}

	/**
	 * Default column renderer.
	 *
	 * @param array  $item        Row.
	 * @param string $column_name Column.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'form':
				$title = get_the_title( (int) $item['form_id'] );
				return esc_html( $title ? $title : '#' . (int) $item['form_id'] );
			case 'emails':
				return Submissions_Page::status_badge( $item['admin_email_status'], __( 'Admin', 'jgxdev-conversational-lead-forms' ) ) . ' ' . Submissions_Page::status_badge( $item['client_email_status'], __( 'Client', 'jgxdev-conversational-lead-forms' ) );
			case 'webhook':
				return Submissions_Page::status_badge( $item['webhook_status'], $item['webhook_code'] ? (string) $item['webhook_code'] : '' );
			case 'created_at':
				return esc_html( get_date_from_gmt( $item['created_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) );
		}
		return '';
	}

	/**
	 * Message when empty.
	 */
	public function no_items() {
		esc_html_e( 'No submissions yet.', 'jgxdev-conversational-lead-forms' );
	}

	/**
	 * Cached form config.
	 *
	 * @param int $form_id Form ID.
	 * @return array
	 */
	private function config( $form_id ) {
		if ( ! isset( $this->configs[ $form_id ] ) ) {
			$this->configs[ $form_id ] = Form_Config::get( $form_id );
		}
		return $this->configs[ $form_id ];
	}
}
