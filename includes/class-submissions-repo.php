<?php
/**
 * Data access for submissions.
 *
 * @package JGXLead
 */

namespace JGXLead;

defined( 'ABSPATH' ) || exit;

/**
 * CRUD for the jgxlead_submissions table.
 */
class Submissions_Repo {

	/**
	 * Table name with prefix.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'jgxlead_submissions';
	}

	/**
	 * Inserts a submission.
	 *
	 * @param array $row Column values.
	 * @return int Inserted ID or 0.
	 */
	public static function insert( array $row ) {
		global $wpdb;

		$data = array(
			'form_id'    => (int) $row['form_id'],
			'data'       => wp_json_encode( $row['data'] ),
			'page_url'   => isset( $row['page_url'] ) ? substr( (string) $row['page_url'], 0, 2048 ) : '',
			'ip_hash'    => isset( $row['ip_hash'] ) ? (string) $row['ip_hash'] : '',
			'user_agent' => isset( $row['user_agent'] ) ? substr( (string) $row['user_agent'], 0, 255 ) : '',
			'created_at' => current_time( 'mysql', true ),
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table.
		$ok = $wpdb->insert( self::table(), $data, array( '%d', '%s', '%s', '%s', '%s', '%s' ) );
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Fetches one submission with decoded data.
	 *
	 * @param int $id Submission ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), (int) $id ), ARRAY_A );
		return $row ? self::hydrate( $row ) : null;
	}

	/**
	 * Updates columns for a submission.
	 *
	 * @param int   $id     Submission ID.
	 * @param array $fields Column => value.
	 * @return bool
	 */
	public static function update( $id, array $fields ) {
		global $wpdb;
		$allowed = array( 'admin_email_status', 'client_email_status', 'webhook_status', 'webhook_code', 'webhook_attempts', 'webhook_last_at', 'webhook_response' );
		$fields  = array_intersect_key( $fields, array_flip( $allowed ) );
		if ( ! $fields ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		return false !== $wpdb->update( self::table(), $fields, array( 'id' => (int) $id ) );
	}

	/**
	 * Deletes submissions.
	 *
	 * @param int[] $ids Submission IDs.
	 * @return int Rows deleted.
	 */
	public static function delete( array $ids ) {
		global $wpdb;
		$deleted = 0;
		foreach ( array_unique( array_filter( array_map( 'absint', $ids ) ) ) as $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
			$deleted += (int) $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) );
		}
		return $deleted;
	}

	/**
	 * Paginated query.
	 *
	 * @param array $args form_id, search, per_page, page, orderby, order.
	 * @return array{items: array, total: int}
	 */
	public static function query( array $args ) {
		global $wpdb;
		$args = wp_parse_args(
			$args,
			array(
				'form_id'  => 0,
				'search'   => '',
				'per_page' => 20,
				'page'     => 1,
				'orderby'  => 'created_at',
				'order'    => 'DESC',
			)
		);

		$table    = self::table();
		$form_id  = (int) $args['form_id'];
		$search   = (string) $args['search'];
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$orderby  = in_array( $args['orderby'], array( 'id', 'created_at', 'form_id' ), true ) ? $args['orderby'] : 'created_at';
		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = max( 0, ( (int) $args['page'] - 1 ) * $per_page );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table; all values use placeholders.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE ( %d = 0 OR form_id = %d ) AND ( %s = '' OR data LIKE %s )",
				$table,
				$form_id,
				$form_id,
				$search,
				$like
			)
		);
		if ( 'ASC' === strtoupper( $args['order'] ) ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM %i WHERE ( %d = 0 OR form_id = %d ) AND ( %s = '' OR data LIKE %s ) ORDER BY %i ASC, id ASC LIMIT %d OFFSET %d",
					$table,
					$form_id,
					$form_id,
					$search,
					$like,
					$orderby,
					$per_page,
					$offset
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM %i WHERE ( %d = 0 OR form_id = %d ) AND ( %s = '' OR data LIKE %s ) ORDER BY %i DESC, id DESC LIMIT %d OFFSET %d",
					$table,
					$form_id,
					$form_id,
					$search,
					$like,
					$orderby,
					$per_page,
					$offset
				),
				ARRAY_A
			);
		}
		// phpcs:enable

		return array(
			'items' => array_map( array( __CLASS__, 'hydrate' ), (array) $rows ),
			'total' => $total,
		);
	}

	/**
	 * Finds submissions whose data contains an email address.
	 *
	 * @param string $email Email address.
	 * @param int    $limit Max rows.
	 * @param int    $page  Page number.
	 * @return array
	 */
	public static function find_by_email( $email, $limit = 50, $page = 1 ) {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( '"' . $email . '"' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE data LIKE %s ORDER BY id ASC LIMIT %d OFFSET %d', self::table(), $like, $limit, ( $page - 1 ) * $limit ), ARRAY_A );
		return array_map( array( __CLASS__, 'hydrate' ), (array) $rows );
	}

	/**
	 * Decodes the JSON data column.
	 *
	 * @param array $row Raw row.
	 * @return array
	 */
	public static function hydrate( array $row ) {
		$decoded     = json_decode( (string) $row['data'], true );
		$row['data'] = is_array( $decoded ) ? $decoded : array();
		$row['id']   = (int) $row['id'];
		return $row;
	}
}
