<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
defined( 'ABSPATH' ) || exit;

final class CustomerRepository extends BaseRepository {
	protected function table_key(): string { return 'customers'; }
	protected function has_deleted_at(): bool { return true; }
	protected function searchable_columns(): array { return array( 'name', 'email', 'phone', 'country' ); }
	protected function sortable_columns(): array { return array( 'id', 'name', 'country', 'created_at' ); }
}
