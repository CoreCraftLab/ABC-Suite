<?php
/**
 * Base repository — common CRUD helpers using $wpdb prepared statements.
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

namespace AbcSuite\Repositories;

use AbcSuite\Database\Schema;

defined( 'ABSPATH' ) || exit;

abstract class BaseRepository {

	abstract protected function table_key(): string;

	protected function table(): string {
		return Schema::table( $this->table_key() );
	}

	public function find( int $id ): ?array {
		global $wpdb;
		$table = $this->table();
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
		return $row ?: null;
	}

	public function find_many( array $args = array() ): array {
		global $wpdb;
		$table = $this->table();
		$limit  = max( 1, min( 100, (int) ( $args['limit'] ?? 25 ) ) );
		$offset = max( 0, (int) ( $args['offset'] ?? 0 ) );
		$order_by = $args['order_by'] ?? 'id';
		$order_dir = ( ( $args['order_dir'] ?? 'DESC' ) === 'ASC' ) ? 'ASC' : 'DESC';
		$allowed = $this->sortable_columns();
		if ( ! in_array( $order_by, $allowed, true ) ) { $order_by = 'id'; }
		$where = array( '1=1' );
		$placeholders = array();
		if ( $this->has_deleted_at() ) { $where[] = 'deleted_at IS NULL'; }
		if ( ! empty( $args['search'] ) ) {
			$search_cols = $this->searchable_columns();
			if ( ! empty( $search_cols ) ) {
				$search_terms = array();
				foreach ( $search_cols as $col ) {
					$search_terms[] = "{$col} LIKE %s";
					$placeholders[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
				}
				$where[] = '(' . implode( ' OR ', $search_terms ) . ')';
			}
		}
		if ( ! empty( $args['status'] ) ) { $where[] = 'status = %s'; $placeholders[] = $args['status']; }
		if ( ! empty( $args['month'] ) && $this->has_month() ) { $where[] = 'month = %s'; $placeholders[] = $args['month']; }
		$where_clause = implode( ' AND ', $where );
		$sql = "SELECT * FROM {$table} WHERE {$where_clause} ORDER BY {$order_by} {$order_dir} LIMIT %d OFFSET %d";
		$all_placeholders = array_merge( $placeholders, array( $limit, $offset ) );
		$items = $wpdb->get_results( $wpdb->prepare( $sql, $all_placeholders ), ARRAY_A );
		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_clause}";
		$total = (int) $wpdb->get_var( empty( $placeholders ) ? $count_sql : $wpdb->prepare( $count_sql, $placeholders ) );
		return array( 'items' => $items ?: array(), 'total' => $total );
	}

	public function insert( array $data, array $format = array() ): int {
		global $wpdb;
		if ( ! isset( $data['created_by'] ) ) { $data['created_by'] = get_current_user_id(); }
		$result = $wpdb->insert( $this->table(), $data, $format );
		return $result !== false ? (int) $wpdb->insert_id : 0;
	}

	public function update( int $id, array $data, array $format = array() ): bool {
		global $wpdb;
		$result = $wpdb->update( $this->table(), $data, array( 'id' => $id ), $format, array( '%d' ) );
		return $result !== false;
	}

	public function soft_delete( int $id ): bool {
		if ( ! $this->has_deleted_at() ) { return false; }
		return $this->update( $id, array( 'deleted_at' => current_time( 'mysql', true ) ), array( '%s' ) );
	}

	public function restore( int $id ): bool {
		if ( ! $this->has_deleted_at() ) { return false; }
		return $this->update( $id, array( 'deleted_at' => null ), array( '%s' ) );
	}

	public function count(): int {
		global $wpdb;
		$table = $this->table();
		$where = $this->has_deleted_at() ? ' WHERE deleted_at IS NULL' : '';
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}{$where}" );
	}

	protected function searchable_columns(): array { return array(); }
	protected function sortable_columns(): array { return array( 'id', 'created_at', 'updated_at', 'name', 'status' ); }
	protected function has_deleted_at(): bool { return false; }
	protected function has_month(): bool { return false; }
}
