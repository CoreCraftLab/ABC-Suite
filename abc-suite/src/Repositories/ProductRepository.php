<?php
declare( strict_types=1 );
namespace AbcSuite\Repositories;
use AbcSuite\Database\Schema;
defined( 'ABSPATH' ) || exit;

final class ProductRepository extends BaseRepository {
	protected function table_key(): string { return 'products'; }
	protected function has_deleted_at(): bool { return true; }
	protected function searchable_columns(): array { return array( 'name', 'sku_default', 'category' ); }
	protected function sortable_columns(): array { return array( 'id', 'name', 'category', 'created_at' ); }
}
