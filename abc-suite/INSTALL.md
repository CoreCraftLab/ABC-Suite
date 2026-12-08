# ABC Suite — Installation & Configuration Guide

## System Requirements

| Requirement | Minimum | Recommended |
|---|---|---|
| WordPress | 6.4 | 6.7+ |
| PHP | 8.2 | 8.3+ |
| MySQL | 5.7 | 8.0+ / MariaDB 10.6+ |
| PHP bcmath extension | Required | Required |
| PHP sodium extension | Optional | Recommended |

**Check your PHP extensions:** Ask your host to confirm `bcmath` is enabled. Without it, financial calculations will not work. `sodium` is needed for encrypted credential storage (WooCommerce/Shopify secrets).

---

## Installation

### Method 1: WordPress Admin (Recommended)

1. Download `abc-suite.zip`.
2. Go to **WordPress Admin → Plugins → Add New → Upload Plugin**.
3. Choose the ZIP file and click **Install Now**.
4. Click **Activate**.
5. The plugin creates all 30 database tables automatically and seeds default settings.
6. Click the **ABC Suite** item in the admin sidebar.

### Method 2: FTP / Manual

1. Extract the `abc-suite.zip` file.
2. Upload the `abc-suite` folder to `/wp-content/plugins/`.
3. Go to **WordPress Admin → Plugins** and activate **ABC Suite**.

---

## Post-Activation Checklist

- [ ] Go to **ABC Suite → Settings** and set your company name, base currency, and display currency.
- [ ] Verify the **Dashboard** loads with KPI cards (they will show zeros until you add data).
- [ ] Add your **Partners** with their profit/cost shares (see Partners & Rules below).
- [ ] Add **Employees** with monthly salaries.
- [ ] Add **Expenses** for the current month.
- [ ] Create your first **Order** to verify financial calculations.
- [ ] Test **Monthly P&L** with your current month.

---

## Roles and Permissions

ABC Suite creates three custom WordPress roles on activation:

| Role | Capabilities |
|---|---|
| **ABC Finance Manager** | View all, edit orders, edit finance, close months, view audit |
| **ABC Staff** | View + individually assigned modules |
| **ABC Viewer** | View only |

**Administrators** automatically have full access to everything.

### Assigning Modules to Staff Users

Staff users need their allowed modules set via user meta. Use a user management plugin or run this in functions.php temporarily:

```php
update_user_meta( $user_id, 'abc_suite_staff_modules', array( 'orders', 'customers', 'products' ) );
```

---

## Company Settings

Go to **ABC Suite → Settings**:

- **Company Name, Tagline, Address** — used in reports.
- **Base Currency** — your accounting currency (default: PKR).
- **Display Currency** — currency for display formatting.
- **Decimal Precision** — 2 or 4 decimal places for money.
- **Trash Purge Days** — how long deleted orders stay in trash before permanent purge (default: 30).
- **Test Mode** — when enabled, a sample data set is loaded (separated from real data).

---

## Importing Data from the Original HTML App

If you have data in the original ABC Suite HTML app:

1. Open the original app in your browser.
2. Use the **Settings → Export** or **Backup** function to download a JSON file.
3. In WordPress, go to **ABC Suite → Backup & Restore**.
4. Click **Import Data**.
5. Upload the JSON file.
6. Review the preview (record counts, duplicate detection).
7. Choose **Merge Import** (skip existing records) or **Replace Import** (clear and re-import — a backup is taken automatically first).

**Reconciliation:** After import, go to Dashboard and verify the totals match your original app. If they don't, check the Audit Log for any import warnings.

---

## Monthly Closing

### Closing a Month

1. Go to **ABC Suite → Monthly P&L**.
2. Select the month to close.
3. Verify all orders have **Cost Complete** status (incomplete orders block closing).
4. Click **Close Month**.

### What Closing Does

- Stores an immutable snapshot of every order's financial result.
- Stores per-partner shares keyed by partner ID (not by index).
- Stores overhead totals (salaries, expenses, partner salaries).
- Stores retained profit.
- Orders in the closed month become read-only.

### Reopening a Month

Click **Reopen Month** — this is restricted to users with the `abc_close_month` capability and is fully audited.

---

## Partner Rules (Effective-Dated)

When you edit a partner's profit share, cost share, earns-on, loss bearing, or monthly salary, a **new rule version** is created with the current date as `effective_from`. The previous version's `effective_to` is set.

Calculations look up the rule that was effective on the order's date. This means:
- Historical orders use historical rules.
- Changing a rule today does not retroactively change past months.

View a partner's rule history in the Partners module.

---

## WooCommerce Integration

### Prerequisites

- WooCommerce must be installed and activated on the same WordPress site.
- HPOS (High-Performance Order Storage) is supported.

### Setup

1. Go to **ABC Suite → Website Integrations**.
2. Click **Add Integration**.
3. Select **WooCommerce**.
4. Enable the integration.
5. Save.

### What Happens

- New WooCommerce orders are automatically imported as ABC Suite orders.
- Order status changes are synced (Processing → Pending, Completed → Delivered, Cancelled → Cancelled, Refunded → Returned).
- Refunds are recorded in the ABC Suite refund ledger.
- Duplicate prevention: existing orders are updated, not duplicated.
- Tombstones: if an order is trashed and purged, it cannot be re-imported.

---

## Shopify Integration

### Prerequisites

- A Shopify custom app with webhook access.
- The app secret (for webhook signature verification).

### Setup

1. Go to **ABC Suite → Website Integrations**.
2. Click **Add Integration**.
3. Select **Shopify**.
4. Enter your Shop URL, Access Token, and Webhook Secret.
5. Save.

### Webhook Configuration

In your Shopify admin, create webhooks pointing to:

```
https://your-site.com/wp-json/abc-suite/v1/webhooks/shopify
```

Subscribe to these events:
- `orders/create`
- `orders/paid`
- `orders/fulfilled`
- `orders/cancelled`
- `refunds/create`

### Credential Encryption

For encrypted credential storage, add this to `wp-config.php` before the `/* That's all, stop editing! */` line:

```php
define( 'ABC_SUITE_ENC_KEY', base64_encode( random_bytes( SODIUM_CRYPTO_SECRETBOX_KEYBYTES ) ) );
```

Generate the key **once** and keep it constant. If you lose it, stored credentials cannot be decrypted.

If this constant is not defined, credentials are stored with a `NO_KEY:` prefix (not encrypted). The plugin will function, but this is not recommended for production.

---

## Backup and Restore

### Full Backup

Go to **ABC Suite → Backup & Restore → Export Full Backup**. This downloads a JSON file containing every table.

### Restore

Go to **ABC Suite → Backup & Restore → Restore from Backup**. Upload a previously exported JSON file. **Warning:** this replaces all existing data.

---

## Audit Log

Every write operation (create, update, delete, close month, payment, payout, import, export, settings change) is logged to the append-only audit log.

Go to **ABC Suite → Audit Log** to view. The log cannot be edited or deleted from the UI.

---

## Trash and Recovery

Deleted orders go to trash (soft delete). The trash is purged daily for records older than 30 days (configurable in Settings).

**Safeguards:**
- Orders tied to a closed month are **never** purged.
- Orders with payments are **never** purged.
- Orders with payouts are **never** purged.
- Purged orders with an external source (WooCommerce/Shopify) leave a **permanent tombstone** so webhook replays cannot recreate them.

---

## Troubleshooting

### The plugin shows a blank page

1. Check your PHP error log.
2. Verify PHP 8.2+ is active (`Plugins → Health Check → Info`).
3. Verify the `bcmath` extension is loaded.

### REST API returns 403 Forbidden

- Ensure you are logged into WordPress admin.
- The REST API uses cookie authentication with nonces. If you have a security plugin that blocks REST, add an exception for `abc-suite/v1`.

### Financial calculations show zero

- Verify partners have profit shares set.
- Verify orders have products with costs entered.
- Check the order status — Cancelled and Returned orders have zero profit by design.

### Cannot close a month

- Check for orders with **Cost Incomplete** status. All orders in the month must have complete cost data.

### WooCommerce orders not syncing

- Verify WooCommerce is active.
- Verify the integration is enabled in ABC Suite → Website Integrations.
- Check the Sync Logs for errors.

### Shopify webhooks not arriving

- Verify the webhook URL is reachable (not blocked by a firewall or security plugin).
- Verify the webhook secret matches what you entered in ABC Suite.

---

## Data Safety

- **Deactivation** preserves all data and roles.
- **Uninstall** preserves data by default. Data is only deleted if you explicitly enable "Delete data on uninstall" in Settings.
- **Database migrations** only add tables/columns — never drop or destroy.
- A pre-migration snapshot of table row counts is stored for audit purposes.

### Pre-Installation Backup

Before installing on a live site, take a full backup of your WordPress database using your preferred method (phpMyAdmin, WP-CLI, or a backup plugin).

---

## Developer Notes

### Financial Engine

The financial engine (`src/Core/FinancialEngine.php`) is pure PHP with no WordPress dependencies. It uses `bcmath` for all arithmetic (scale 8) to avoid floating-point errors.

### Parity Testing

Run the financial engine parity tests:

```bash
cd wp-content/plugins/abc-suite
composer install
vendor/bin/phpunit
```

The tests verify that the PHP engine produces the same results as the original JavaScript engine for the default sample orders.

### REST API

All endpoints are under `wp-json/abc-suite/v1/`. Every endpoint has:
- A `permission_callback` checking the appropriate capability.
- Nonce verification (the `X-WP-Nonce` header).
- Argument validation and sanitization.
- Escaped output.

### Database Schema

30 tables with prefix `wp_abc_`. See `src/Database/Schema.php` for the complete schema. Money columns are `DECIMAL(18,4)`, rates are `DECIMAL(18,8)`.

### Versioned Migrations

Migrations are in `src/Database/Migrations/`. Each migration only adds — never drops. The migration runner stores a pre-migration snapshot of row counts.
