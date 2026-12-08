<?php
/**
 * Financial Engine — pure PHP port of the ABC Suite calculation logic.
 * No WordPress dependencies. Uses bcmath for decimal-safe arithmetic.
 * Source: ABC_Suite.html script_2.js (calc/summarizeOrders) + script_3.js override.
 */
declare( strict_types=1 );
namespace AbcSuite\Core;
defined( 'ABSPATH' ) || exit;

final class FinancialEngine {
	public const ENGINE_VERSION = '1.0';
	public const EXCLUDED_STATUSES = array( 'Cancelled', 'Returned' );

	public static function order_calc( array $order, array $partners ): array {
		$base = self::base_calc( $order );
		$excluded = in_array( $order['status'] ?? 'Pending', self::EXCLUDED_STATUSES, true );
		if ( $excluded ) {
			$zero_shares = array_fill( 0, count( $partners ), '0' );
			return array_merge( $base, array( 'profit' => '0', 'shares' => $zero_shares, 'grossOrderProfit' => '0' ) );
		}
		$profit = Money::sub( $base['netRevenue'], $base['cost'] );
		$shares = array();
		foreach ( $partners as $p ) {
			$shares[] = self::partner_share( $p, $profit, $base['netRevenue'], $order['date'] ?? '' );
		}
		return array_merge( $base, array( 'profit' => $profit, 'shares' => $shares, 'grossOrderProfit' => $profit ) );
	}

	public static function base_calc( array $order ): array {
		$products = $order['products'] ?? array();
		$rate = Money::val( $order['rate'] ?? 1 );
		$shipping = Money::val( $order['shippingCost'] ?? 0 );
		$refund = Money::val( $order['refund'] ?? 0 );
		$order_amount = Money::val( $order['orderAmount'] ?? 0 );
		$products_total = '0';
		if ( is_array( $products ) && count( $products ) > 0 ) {
			foreach ( $products as $p ) {
				$qty = Money::val( $p['qty'] ?? 1 ); $price = Money::val( $p['unitPrice'] ?? 0 );
				$products_total = Money::add( $products_total, Money::mul( $qty, $price ) );
			}
		} else { $products_total = $order_amount; }
		$total_order_amount = Money::sub( Money::add( $products_total, $shipping ), $refund );
		$gross_revenue_foreign = Money::add( $products_total, $shipping );
		$gross_revenue_pkr = Money::mul( $gross_revenue_foreign, $rate );
		$refund_pkr = Money::mul( $refund, $rate );
		$net_revenue = Money::mul( $total_order_amount, $rate );
		$per_product_cost = '0';
		if ( is_array( $products ) && count( $products ) > 0 ) {
			foreach ( $products as $p ) {
				$qty = Money::val( $p['qty'] ?? 1 ); $cost_pkr = Money::val( $p['productCostPKR'] ?? 0 );
				$per_product_cost = Money::add( $per_product_cost, Money::mul( $cost_pkr, $qty ) );
			}
		}
		$cost_mode = $order['costMode'] ?? 'per-product';
		if ( $cost_mode === 'total' ) {
			$product_cost = Money::val( $order['totalProductCost'] ?? 0 );
			if ( Money::is_zero( $product_cost ) ) { $product_cost = Money::val( $order['productCost'] ?? 0 ); }
		} else {
			if ( Money::is_zero( $per_product_cost ) ) { $product_cost = Money::val( $order['productCost'] ?? 0 ); }
			else { $product_cost = $per_product_cost; }
		}
		$freight = Money::val( $order['freight'] ?? 0 ); $other = Money::val( $order['otherExpenses'] ?? 0 );
		$commission = Money::val( $order['commission'] ?? 0 ); $bank = Money::val( $order['bankCharges'] ?? 0 );
		$cost_before_status = Money::sum( array( $product_cost, $freight, $other, $commission, $bank ) );
		$excluded = in_array( $order['status'] ?? 'Pending', self::EXCLUDED_STATUSES, true );
		$revenue = $excluded ? '0' : $gross_revenue_pkr;
		$effective_revenue = $excluded ? '0' : $net_revenue;
		$cost = $excluded ? '0' : $cost_before_status;
		$profit = Money::sub( $effective_revenue, $cost );
		$margin = ! Money::is_zero( $effective_revenue ) ? Money::div( $profit, $effective_revenue ) : '0';
		$shares = array(); $partners_ref = $order['__partners'] ?? array();
		foreach ( $partners_ref as $p ) { $shares[] = $excluded ? '0' : Money::percent( $profit, $p['profitShare'] ?? $p['share'] ?? 0 ); }
		$amount_received = Money::val( $order['amountReceived'] ?? $order['amountReceivedPkr'] ?? 0 );
		return array(
			'revenue' => $revenue, 'netRevenue' => $effective_revenue, 'cost' => $cost,
			'profit' => $profit, 'margin' => $margin, 'shares' => $shares,
			'refundForeign' => $refund, 'refundPKR' => $refund_pkr,
			'productCost' => $excluded ? '0' : $product_cost,
			'totalOrderAmount' => $total_order_amount, 'productsTotal' => $products_total,
			'shippingForeign' => $shipping, 'grossRevenueForeign' => $gross_revenue_foreign,
			'grossRevenuePKR' => $gross_revenue_pkr, 'cashRetained' => $amount_received,
		);
	}

	public static function partner_share( array $partner, string $profit, string $net_revenue, string $order_date ): string {
		$rule = self::rule_at( $partner, $order_date );
		$rate_pct = Money::div( $rule['profitShare'] ?? $rule['share'] ?? 0, 100 );
		if ( Money::is_negative( $profit ) ) {
			$bears_losses = (bool) ( $rule['bearsOrderLosses'] ?? false );
			$type = $rule['type'] ?? ( $partner['type'] ?? 'Investor' );
			if ( ! $bears_losses && $type === 'Per-Order' ) { return '0'; }
		}
		$earns_on = $rule['earnsOn'] ?? 'Net';
		$basis = ( $earns_on === 'Gross' ) ? $net_revenue : $profit;
		return Money::mul( $basis, $rate_pct );
	}

	public static function rule_at( array $partner, string $date ): array {
		$history = $partner['__rules'] ?? $partner['ruleHistory'] ?? array();
		if ( empty( $history ) ) { return $partner; }
		$effective = null;
		foreach ( $history as $h ) {
			$from = (string) ( $h['effectiveFrom'] ?? $h['effective_from'] ?? '1900-01-01' );
			if ( strcmp( $from, (string) $date ) <= 0 || $date === '' ) {
				if ( $effective === null || strcmp( $from, (string) ( $effective['effectiveFrom'] ?? $effective['effective_from'] ?? '1900-01-01' ) ) > 0 ) { $effective = $h; }
			}
		}
		if ( $effective === null ) { return $partner; }
		return $effective['rules'] ?? $effective;
	}

	public static function summarize( array $orders, array $partners ): array {
		$calcs = array(); $received_total = '0'; $receivable = '0';
		$delivered = 0; $pending = 0; $count = count( $orders );
		foreach ( $orders as $o ) {
			$c = self::order_calc( $o, $partners ); $calcs[] = $c;
			$received_total = Money::add( $received_total, $o['amountReceived'] ?? $o['amountReceivedPkr'] ?? 0 );
			$status = $o['status'] ?? 'Pending';
			if ( $status === 'Delivered' ) { $delivered++; }
			if ( $status === 'Pending' || $status === 'Shipped' ) { $pending++; }
			if ( ! in_array( $status, self::EXCLUDED_STATUSES, true ) ) {
				$received = Money::val( $o['amountReceived'] ?? $o['amountReceivedPkr'] ?? 0 );
				$receivable = Money::add( $receivable, Money::sub( $c['netRevenue'], $received ) );
			}
		}
		$sum_revenue = '0'; $sum_net = '0'; $sum_cost = '0'; $sum_profit = '0';
		foreach ( $calcs as $c ) {
			$sum_revenue = Money::add( $sum_revenue, $c['revenue'] );
			$sum_net = Money::add( $sum_net, $c['netRevenue'] );
			$sum_cost = Money::add( $sum_cost, $c['cost'] );
			$sum_profit = Money::add( $sum_profit, $c['profit'] );
		}
		$margin = ! Money::is_zero( $sum_net ) ? Money::div( $sum_profit, $sum_net ) : '0';
		return array(
			'revenue' => $sum_revenue, 'netRevenue' => $sum_net, 'cost' => $sum_cost,
			'profit' => $sum_profit, 'received' => $received_total, 'receivable' => $receivable,
			'margin' => $margin, 'count' => $count, 'delivered' => $delivered, 'pending' => $pending,
		);
	}

	public static function overhead( array $employees, array $expenses, array $partners, string $month ): array {
		$salary = '0';
		foreach ( $employees as $e ) {
			if ( ( $e['status'] ?? 'Active' ) !== 'Inactive' ) { $salary = Money::add( $salary, $e['salary'] ?? 0 ); }
		}
		$expense_total = '0';
		foreach ( $expenses as $ex ) {
			$ex_month = $ex['month'] ?? self::month_key( $ex['date'] ?? '' );
			if ( (string) $ex_month === $month ) { $expense_total = Money::add( $expense_total, $ex['amount'] ?? 0 ); }
		}
		$partner_salaries = '0';
		foreach ( $partners as $p ) { $partner_salaries = Money::add( $partner_salaries, $p['monthlySalary'] ?? 0 ); }
		$total = Money::sum( array( $salary, $partner_salaries, $expense_total ) );
		return array( 'salary' => $salary, 'partnerSalaries' => $partner_salaries, 'expenses' => $expense_total, 'total' => $total );
	}

	public static function payout_summary( array $orders, array $partners, array $payouts ): array {
		$eligible = array_filter( $orders, static fn ( array $o ): bool => in_array( $o['status'] ?? '', array( 'Delivered', 'Paid' ), true ) );
		$rows = array();
		foreach ( $partners as $idx => $p ) {
			$pid = $p['id'] ?? $idx;
			$entitled = '0';
			foreach ( $eligible as $o ) {
				$c = self::order_calc( $o, $partners );
				$share = $c['shares'][ $idx ] ?? '0';
				if ( ! Money::is_negative( $share ) ) { $entitled = Money::add( $entitled, $share ); }
			}
			$paid = '0';
			foreach ( $payouts as $pay ) {
				if ( (string) ( $pay['partnerId'] ?? $pay['partner_id'] ?? '' ) === (string) $pid ) { $paid = Money::add( $paid, $pay['amount'] ?? 0 ); }
			}
			$balance = Money::sub( $entitled, $paid );
			$rows[] = array(
				'partnerId' => (string) $pid, 'partnerName' => $p['name'] ?? '', 'partnerType' => $p['type'] ?? '',
				'entitled' => $entitled, 'paid' => $paid, 'balance' => $balance,
				'status' => Money::is_negative( $balance ) ? 'Overpaid' : ( Money::is_zero( $balance ) ? 'Settled' : 'Pending' ),
			);
		}
		return $rows;
	}

	public static function receivable_balance( array $order, array $partners, string $refunds_paid_out = '0' ): string {
		$c = self::order_calc( $order, $partners );
		$received = Money::val( $order['amountReceived'] ?? $order['amountReceivedPkr'] ?? 0 );
		return Money::sub( Money::add( $c['netRevenue'], $refunds_paid_out ), $received );
	}

	public static function month_key( string $date ): string { return substr( (string) $date, 0, 7 ); }

	public static function is_cost_complete( array $order ): bool {
		if ( isset( $order['costComplete'] ) ) { return (bool) $order['costComplete']; }
		$cost_mode = $order['costMode'] ?? 'per-product';
		if ( $cost_mode === 'total' ) {
			if ( Money::is_zero( $order['totalProductCost'] ?? 0 ) ) { return false; }
		} else {
			$products = $order['products'] ?? array();
			foreach ( $products as $p ) { if ( Money::is_zero( $p['productCostPKR'] ?? 0 ) ) { return false; } }
		}
		return true;
	}
}
