<?php
/**
 * Migration 0001: Initial schema — creates all 30 tables.
 */
declare( strict_types=1 );
namespace AbcSuite\Database\Migrations;
use AbcSuite\Database\Schema;
defined( 'ABSPATH' ) || exit;

final class Migration0001_Initial {
	public function up(): void {
		Schema::run_delta( Schema::create_statements() );
	}
}
