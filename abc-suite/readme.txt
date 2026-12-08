=== ABC Suite ===
Contributors: CoreCraftLab
Tags: accounting, finance, profit-loss, orders, woocommerce, shopify, export
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Export Profit & Loss and business management suite — orders, partners, payroll, payouts, monthly P&L, WooCommerce and Shopify integrations.

== Description ==

ABC Suite is a complete export business management plugin for WordPress. It converts your financial workflow into a structured, auditable system with immutable ledgers, effective-dated historical records, and monthly closing snapshots.

= Features =

* **Executive Dashboard** — live KPIs, revenue trends, partner distribution, status overview.
* **Orders Management** — full CRUD with multi-currency, exchange rates, refunds, cancellations, returns.
* **Products & SKUs** — catalog with effective-dated SKU costs.
* **Customers Management** — buyer directory with order history.
* **Partners & Rules** — effective-dated partner rule versions (profit share, cost share, earns-on basis, loss bearing, monthly salary).
* **Employees & Salaries** — effective-dated salary history.
* **Expenses Management** — monthly recurring and one-time expenses.
* **Payroll** — salary payment tracking with duplicate prevention.
* **Partner Payouts** — entitlement vs paid ledger with balance tracking.
* **Monthly P&L** — per-month profit & loss with closing snapshots.
* **Financial Reports** — date-range filtered P&L with order details.
* **Audit Log** — append-only audit trail of every write operation.
* **Trash & Recovery** — soft-delete with daily purge (safeguarded against closed months, payments, payouts).
* **Backup & Restore** — full JSON export/import.
* **Import** — merge or replace import from the original HTML app JSON export.
* **Settings** — company profile, currency, precision, test mode.
* **WooCommerce Integration** — HPOS-compatible order synchronization with status mapping and refund handling.
* **Shopify Integration** — custom app with webhook signature verification, idempotency, and token renewal support.

= Financial Engine =

The financial engine is implemented in pure PHP using bcmath for decimal-safe arithmetic (no floating-point). It preserves the original calculation logic:

* Net Revenue = (ProductsTotal + Shipping − Refund) × Rate
* Cost = ProductCost + Freight + OtherExpenses + Commission + BankCharges
* Profit = NetRevenue − Cost (0 for Cancelled/Returned orders)
* Partner shares use effective-dated rules (earnsOn basis: Gross or Net)
* Loss orders: Per-Order partners who don't bear losses get 0 share
* Overhead = Active employee salaries + Partner monthly salaries + Monthly expenses
* Distributable = Gross Profit − Overhead

= Security =

* WordPress-native authentication and custom capabilities.
* Nonce verification on every REST endpoint.
* Prepared SQL statements everywhere ($wpdb->prepare).
* Input sanitization and output escaping.
* Encrypted credential storage (libsodium, requires ABC_SUITE_ENC_KEY in wp-config.php).
* Append-only audit log.
* Soft-delete by default; hard purge only for records older than 30 days not tied to closed months, payments, or payouts.
* Data preserved on deactivation and (by default) on uninstall.

== Installation ==

= Requirements =

* WordPress 6.4 or higher
* PHP 8.2 or higher
* MySQL 5.7 or higher (or MariaDB 10.3+)
* PHP extension: bcmath (for decimal-safe financial calculations)
* PHP extension: sodium (for credential encryption — optional but recommended)

= Automatic Installation =

1. Go to WordPress Admin → Plugins → Add New → Upload Plugin.
2. Choose the `abc-suite.zip` file and click "Install Now".
3. Activate the plugin.
4. Go to the ABC Suite menu in the WordPress admin sidebar.

= Manual Installation =

1. Extract the `abc-suite.zip` file.
2. Upload the `abc-suite` folder to `/wp-content/plugins/`.
3. Activate the plugin through the "Plugins" menu in WordPress.

= Post-Activation =

1. The plugin creates all required database tables automatically on activation.
2. Default settings are seeded (base currency PKR, 4-decimal precision).
3. Three custom roles are created: ABC Finance Manager, ABC Staff, ABC Viewer.
4. The administrator has full access automatically.
5. Go to ABC Suite → Settings to configure your company profile.

= Optional: Credential Encryption =

To enable encrypted storage of integration credentials (WooCommerce/Shopify secrets), add this to your `wp-config.php` before the `/* That's all, stop editing! */` line:

`
define( 'ABC_SUITE_ENC_KEY', base64_encode( sodium_crypto_secretbox_keygen() ) );
`

If this constant is not defined, credentials are stored with a marker prefix (not encrypted) and the plugin will warn you in the integration settings.

== Roles and Capabilities =

* **Administrator** — full access to all modules.
* **ABC Finance Manager** — view, edit orders, edit finance, close months, view audit.
* **ABC Staff** — view + individually assigned modules (per-user, via user meta).
* **ABC Viewer** — view only.

To assign modules to a Staff user, use the WordPress Users screen and set the `abc_suite_staff_modules` user meta.

== Frequently Asked Questions ==

= Is my financial data safe? =

Yes. Data is never deleted on deactivation. By default, data is preserved even on uninstall. Hard delete only happens if you explicitly enable "Delete data on uninstall" in Settings.

= Can I import data from the original HTML app? =

Yes. Go to ABC Suite → Backup & Restore → Import Data. Upload the JSON export from the original app. You can preview the import, see duplicate counts, and choose merge (skip existing) or replace mode.

= How are exchange rates handled? =

Each order stores its own exchange rate (`rate` column). This preserves historical accuracy — if rates change, past orders are not affected.

= What happens when I close a month? =

Closing a month stores an immutable snapshot of every order's financial result and per-partner shares. Orders in closed months cannot be edited (the API returns a 423 Locked error). You can reopen a month if needed (restricted and audited).

= Does the plugin work with WooCommerce HPOS? =

Yes. The WooCommerce integration uses HPOS-safe APIs (wc_get_order) and hooks into WooCommerce order events.

== Changelog ==

= 1.0.0 =
* Initial release.
* Complete plugin with 20 modules.
* Financial engine in pure PHP (bcmath).
* 30 custom database tables with versioned migrations.
* WooCommerce and Shopify integrations.
* Full REST API with permission checks and nonces.
* Dark/glass UI matching the original app.
* Import from original HTML app JSON export.
* Audit log, trash recovery, backup/restore.

== Upgrade Notice ==

= 1.0.0 =
First stable release. If upgrading from the Phase 2 foundation (v0.2.0), your data is preserved. Database tables are created on first activation.
