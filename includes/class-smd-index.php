<?php
/**
 * Custom lookup table that keeps directory searches fast.
 *
 * Filtering members by city and specialism through wp_postmeta needs one
 * JOIN per field and cannot use a composite index. This table stores the
 * searchable fields in one indexed row per member instead.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMD_Index {

	const DB_VERSION = '1.0';
	const OPTION     = 'smd_db_version';

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'smd_members';
	}

	/**
	 * Create or update the table with dbDelta.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			post_id BIGINT(20) UNSIGNED NOT NULL,
			display_name VARCHAR(191) NOT NULL DEFAULT '',
			company VARCHAR(191) NOT NULL DEFAULT '',
			city VARCHAR(100) NOT NULL DEFAULT '',
			specialism VARCHAR(100) NOT NULL DEFAULT '',
			is_public TINYINT(1) NOT NULL DEFAULT 1,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (post_id),
			KEY city_specialism (is_public, city, specialism),
			KEY display_name (display_name)
		) {$charset};";

		dbDelta( $sql );
		update_option( self::OPTION, self::DB_VERSION, false );
	}

	public static function maybe_upgrade() {
		if ( get_option( self::OPTION ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Insert or update the row for one member.
	 */
	public static function sync( $post_id ) {
		global $wpdb;

		$post = get_post( $post_id );
		if ( ! $post || SMD_Post_Type::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( 'publish' !== $post->post_status ) {
			self::remove( $post_id );
			return;
		}

		$wpdb->replace(
			self::table(),
			array(
				'post_id'      => $post_id,
				'display_name' => $post->post_title,
				'company'      => (string) get_post_meta( $post_id, '_smd_company', true ),
				'city'         => (string) get_post_meta( $post_id, '_smd_city', true ),
				'specialism'   => (string) get_post_meta( $post_id, '_smd_specialism', true ),
				'is_public'    => get_post_meta( $post_id, '_smd_is_public', true ) === '0' ? 0 : 1,
				'updated_at'   => current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
	}

	public static function remove( $post_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'post_id' => (int) $post_id ), array( '%d' ) );
	}

	/**
	 * Search public members. Every value goes through $wpdb->prepare.
	 *
	 * @param array $args { search, city, specialism, page, per_page }
	 * @return array { items, total }
	 */
	public static function search( array $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'search'     => '',
				'city'       => '',
				'specialism' => '',
				'page'       => 1,
				'per_page'   => 12,
			)
		);

		$where  = array( 'is_public = 1' );
		$params = array();

		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(display_name LIKE %s OR company LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}
		if ( '' !== $args['city'] ) {
			$where[]  = 'city = %s';
			$params[] = $args['city'];
		}
		if ( '' !== $args['specialism'] ) {
			$where[]  = 'specialism = %s';
			$params[] = $args['specialism'];
		}

		$table     = self::table();
		$where_sql = implode( ' AND ', $where );
		$per_page  = max( 1, min( 50, (int) $args['per_page'] ) );
		$offset    = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		$total     = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : $wpdb->get_var( $count_sql ) );

		$list_sql = "SELECT post_id, display_name, company, city, specialism
			FROM {$table} WHERE {$where_sql}
			ORDER BY display_name ASC LIMIT %d OFFSET %d";
		$items    = $wpdb->get_results( $wpdb->prepare( $list_sql, array_merge( $params, array( $per_page, $offset ) ) ) );

		return array(
			'items' => $items,
			'total' => $total,
		);
	}

	/**
	 * Distinct values for a filter dropdown, cached for an hour.
	 */
	public static function distinct( $column ) {
		if ( ! in_array( $column, array( 'city', 'specialism' ), true ) ) {
			return array();
		}

		$cache_key = 'smd_distinct_' . $column;
		$values    = get_transient( $cache_key );

		if ( false === $values ) {
			global $wpdb;
			$table  = self::table();
			$values = $wpdb->get_col( "SELECT DISTINCT {$column} FROM {$table} WHERE is_public = 1 AND {$column} <> '' ORDER BY {$column} ASC" );
			set_transient( $cache_key, $values, HOUR_IN_SECONDS );
		}

		return $values;
	}

	public static function flush_cache() {
		delete_transient( 'smd_distinct_city' );
		delete_transient( 'smd_distinct_specialism' );
	}
}
