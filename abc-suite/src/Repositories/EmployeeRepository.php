<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
defined( 'ABSPATH' ) || exit;

final class EmployeeRepository extends BaseRepository {
	protected function table_key(): string { return 'employees'; }
	protected function has_deleted_at(): bool { return true; }
	protected function searchable_columns(): array { return array( 'name', 'role', 'department' ); }
	protected function sortable_columns(): array { return array( 'id', 'name', 'role', 'department', 'status', 'created_at' ); }
}
