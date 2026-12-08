<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
defined( 'ABSPATH' ) || exit;

final class AuditRepository extends BaseRepository {
	protected function table_key(): string { return 'audit_log'; }
	protected function searchable_columns(): array { return array( 'actor_name', 'action', 'entity', 'description' ); }
	protected function sortable_columns(): array { return array( 'id', 'action', 'entity', 'created_at' ); }
}
