<?php
/**
 * Financial Engine Parity Tests.
 *
 * These tests verify that the PHP FinancialEngine produces the same results
 * as the original JavaScript engine in ABC_Suite.html.
 *
 * The fixtures below are derived from the default sample data in the original app
 * (script_2.js defaults.orders and defaults.partners).
 *
 * @package AbcSuite
 */

declare( strict_types=1 );

use AbcSuite\Core\FinancialEngine;
use AbcSuite\Core\Money;
use PHPUnit\Framework\TestCase;

final class FinancialEngineTest extends TestCase {

	private function partners(): array {
		return array(
			array( 'id' => 1, 'name' => 'Partner 1', 'type' => 'Investor', 'profitShare' => 50, 'costShare' => 100, 'earnsOn' => 'Net', 'bearsOrderLosses' => true, 'bearsMonthlyCosts' => true, 'monthlySalary' => 0, '__rules' => array( array( 'effectiveFrom' => '1900-01-01', 'rules' => array( 'name' => 'Partner 1', 'type' => 'Investor', 'profitShare' => 50, 'costShare' => 100, 'earnsOn' => 'Net', 'bearsOrderLosses' => true, 'bearsMonthlyCosts' => true, 'monthlySalary' => 0 ) ) ) ),
			array( 'id' => 2, 'name' => 'Partner 2', 'type' => 'Investor', 'profitShare' => 20, 'costShare' => 0, 'earnsOn' => 'Net', 'bearsOrderLosses' => true, 'bearsMonthlyCosts' => false, 'monthlySalary' => 0, '__rules' => array( array( 'effectiveFrom' => '1900-01-01', 'rules' => array( 'name' => 'Partner 2', 'type' => 'Investor', 'profitShare' => 20, 'costShare' => 0, 'earnsOn' => 'Net', 'bearsOrderLosses' => true, 'bearsMonthlyCosts' => false, 'monthlySalary' => 0 ) ) ) ),
			array( 'id' => 3, 'name' => 'Partner 3', 'type' => 'Per-Order', 'profitShare' => 15, 'costShare' => 0, 'earnsOn' => 'Gross', 'bearsOrderLosses' => false, 'bearsMonthlyCosts' => false, 'monthlySalary' => 0, '__rules' => array( array( 'effectiveFrom' => '1900-01-01', 'rules' => array( 'name' => 'Partner 3', 'type' => 'Per-Order', 'profitShare' => 15, 'costShare' => 0, 'earnsOn' => 'Gross', 'bearsOrderLosses' => false, 'bearsMonthlyCosts' => false, 'monthlySalary' => 0 ) ) ) ),
			array( 'id' => 4, 'name' => 'Partner 4', 'type' => 'Per-Order', 'profitShare' => 15, 'costShare' => 0, 'earnsOn' => 'Gross', 'bearsOrderLosses' => false, 'bearsMonthlyCosts' => false, 'monthlySalary' => 0, '__rules' => array( array( 'effectiveFrom' => '1900-01-01', 'rules' => array( 'name' => 'Partner 4', 'type' => 'Per-Order', 'profitShare' => 15, 'costShare' => 0, 'earnsOn' => 'Gross', 'bearsOrderLosses' => false, 'bearsMonthlyCosts' => false, 'monthlySalary' => 0 ) ) ) ),
		);
	}

	private function order1(): array {
		return array( 'date' => '2026-07-12', 'status' => 'Delivered', 'currency' => 'USD', 'rate' => 278.5, 'shippingCost' => 35, 'refund' => 0, 'costMode' => 'per-product', 'totalProductCost' => 0, 'freight' => 14500, 'otherExpenses' => 1800, 'commission' => 3200, 'bankCharges' => 900, 'amountReceived' => 174600, 'products' => array( array( 'name' => 'Closed Thoracostomy Set', 'qty' => 8, 'unitPrice' => 74, 'productCostPKR' => 9800 ) ) );
	}

	public function test_order1_revenue_calculation(): void {
		$calc = FinancialEngine::order_calc( $this->order1(), $this->partners() );
		$this->assertEquals( '627', $calc['totalOrderAmount'] );
		$this->assertEquals( '592', $calc['productsTotal'] );
		$this->assertEquals( '627', $calc['grossRevenueForeign'] );
		$this->assertEquals( '174619.50000000', $calc['netRevenue'] );
	}

	public function test_order1_cost_calculation(): void {
		$calc = FinancialEngine::order_calc( $this->order1(), $this->partners() );
		$this->assertEquals( '78400', $calc['productCost'] );
		$this->assertEquals( '98800', $calc['cost'] );
	}

	public function test_order1_profit_calculation(): void {
		$calc = FinancialEngine::order_calc( $this->order1(), $this->partners() );
		$this->assertEquals( '75819.50000000', $calc['profit'] );
		$this->assertFalse( Money::is_negative( $calc['profit'] ) );
	}

	public function test_order1_partner_shares(): void {
		$calc = FinancialEngine::order_calc( $this->order1(), $this->partners() );
		$this->assertEquals( '37909.75000000', $calc['shares'][0] );
		$this->assertEquals( '15163.90000000', $calc['shares'][1] );
		$this->assertEquals( '26192.92500000', $calc['shares'][2] );
		$this->assertEquals( '26192.92500000', $calc['shares'][3] );
	}

	public function test_cancelled_order_excludes_from_calc(): void {
		$order = $this->order1();
		$order['status'] = 'Cancelled';
		$calc = FinancialEngine::order_calc( $order, $this->partners() );
		$this->assertEquals( '0', $calc['revenue'] );
		$this->assertEquals( '0', $calc['netRevenue'] );
		$this->assertEquals( '0', $calc['cost'] );
		$this->assertEquals( '0', $calc['profit'] );
		foreach ( $calc['shares'] as $share ) { $this->assertEquals( '0', $share ); }
	}

	public function test_returned_order_excludes_from_calc(): void {
		$order = $this->order1();
		$order['status'] = 'Returned';
		$calc = FinancialEngine::order_calc( $order, $this->partners() );
		$this->assertEquals( '0', $calc['profit'] );
	}

	public function test_loss_order_per_order_partner_without_loss_bearing(): void {
		$order = $this->order1();
		$order['freight'] = 500000;
		$calc = FinancialEngine::order_calc( $order, $this->partners() );
		$this->assertTrue( Money::is_negative( $calc['profit'] ) );
		$this->assertEquals( '0', $calc['shares'][2] );
		$this->assertEquals( '0', $calc['shares'][3] );
		$this->assertTrue( Money::is_negative( $calc['shares'][0] ) || Money::is_zero( $calc['shares'][0] ) );
	}

	public function test_refund_reduces_net_revenue(): void {
		$order = $this->order1();
		$order['refund'] = 50;
		$calc = FinancialEngine::order_calc( $order, $this->partners() );
		$this->assertEquals( '160694.50000000', $calc['netRevenue'] );
	}

	public function test_total_cost_mode(): void {
		$order = $this->order1();
		$order['costMode'] = 'total';
		$order['totalProductCost'] = 80000;
		$calc = FinancialEngine::order_calc( $order, $this->partners() );
		$this->assertEquals( '80000', $calc['productCost'] );
		$this->assertEquals( '100400', $calc['cost'] );
	}

	public function test_summarize_multiple_orders(): void {
		$orders = array( $this->order1(), $this->order1() );
		$summary = FinancialEngine::summarize( $orders, $this->partners() );
		$this->assertEquals( '349239.00000000', $summary['netRevenue'] );
		$this->assertEquals( '197600', $summary['cost'] );
		$this->assertEquals( '151639.00000000', $summary['profit'] );
		$this->assertEquals( 2, $summary['count'] );
	}

	public function test_overhead_calculation(): void {
		$employees = array( array( 'status' => 'Active', 'salary' => 85000 ), array( 'status' => 'Active', 'salary' => 65000 ), array( 'status' => 'Inactive', 'salary' => 52000 ) );
		$expenses = array( array( 'month' => '2026-12', 'amount' => 45000 ), array( 'month' => '2026-12', 'amount' => 18500 ), array( 'month' => '2026-11', 'amount' => 12000 ) );
		$partners = array( array( 'monthlySalary' => 25000 ), array( 'monthlySalary' => 0 ) );
		$ovh = FinancialEngine::overhead( $employees, $expenses, $partners, '2026-12' );
		$this->assertEquals( '150000', $ovh['salary'] );
		$this->assertEquals( '63500', $ovh['expenses'] );
		$this->assertEquals( '25000', $ovh['partnerSalaries'] );
		$this->assertEquals( '238500', $ovh['total'] );
	}

	public function test_payout_summary_entitlement(): void {
		$orders = array( array_merge( $this->order1(), array( 'status' => 'Delivered' ) ), array_merge( $this->order1(), array( 'status' => 'Pending' ) ) );
		$summary = FinancialEngine::payout_summary( $orders, $this->partners(), array() );
		$this->assertEquals( '37909.75000000', $summary[0]['entitled'] );
		$this->assertEquals( '0', $summary[0]['paid'] );
		$this->assertEquals( 'Pending', $summary[0]['status'] );
	}

	public function test_payout_summary_with_existing_payout(): void {
		$orders = array( array_merge( $this->order1(), array( 'status' => 'Delivered' ) ) );
		$payouts = array( array( 'partnerId' => 1, 'amount' => 20000 ) );
		$summary = FinancialEngine::payout_summary( $orders, $this->partners(), $payouts );
		$this->assertEquals( '37909.75000000', $summary[0]['entitled'] );
		$this->assertEquals( '20000', $summary[0]['paid'] );
		$this->assertEquals( '17909.75000000', $summary[0]['balance'] );
		$this->assertEquals( 'Pending', $summary[0]['status'] );
	}

	public function test_money_decimal_precision(): void {
		$this->assertEquals( '0.15', Money::mul( '0.1', '1.5' ) );
		$this->assertEquals( '0.33333333', Money::div( '1', '3' ) );
		$this->assertTrue( Money::is_zero( '0.00000000' ) );
		$this->assertFalse( Money::is_zero( '0.00000001' ) );
		$this->assertTrue( Money::is_negative( '-1' ) );
	}

	public function test_money_floor_zero(): void {
		$this->assertEquals( '0', Money::floor_zero( '-100' ) );
		$this->assertEquals( '50', Money::floor_zero( '50' ) );
	}

	public function test_month_key_extraction(): void {
		$this->assertEquals( '2026-07', FinancialEngine::month_key( '2026-07-12' ) );
		$this->assertEquals( '2026-12', FinancialEngine::month_key( '2026-12-01' ) );
	}

	public function test_cost_complete_per_product_mode(): void {
		$order = array( 'costMode' => 'per-product', 'products' => array( array( 'productCostPKR' => 9800 ), array( 'productCostPKR' => 0 ) ) );
		$this->assertFalse( FinancialEngine::is_cost_complete( $order ) );
		$order['products'][1]['productCostPKR'] = 5000;
		$this->assertTrue( FinancialEngine::is_cost_complete( $order ) );
	}

	public function test_cost_complete_total_mode(): void {
		$order = array( 'costMode' => 'total', 'totalProductCost' => 0 );
		$this->assertFalse( FinancialEngine::is_cost_complete( $order ) );
		$order['totalProductCost'] = 50000;
		$this->assertTrue( FinancialEngine::is_cost_complete( $order ) );
	}

	public function test_effective_dated_rule_lookup(): void {
		$partner = array( 'name' => 'Test Partner', 'type' => 'Investor', 'profitShare' => 50, '__rules' => array(
			array( 'effectiveFrom' => '1900-01-01', 'rules' => array( 'profitShare' => 50, 'earnsOn' => 'Net' ) ),
			array( 'effectiveFrom' => '2026-06-01', 'rules' => array( 'profitShare' => 60, 'earnsOn' => 'Net' ) ),
			array( 'effectiveFrom' => '2026-10-01', 'rules' => array( 'profitShare' => 70, 'earnsOn' => 'Net' ) ),
		) );
		$this->assertEquals( 50, FinancialEngine::rule_at( $partner, '2026-03-15' )['profitShare'] );
		$this->assertEquals( 60, FinancialEngine::rule_at( $partner, '2026-07-01' )['profitShare'] );
		$this->assertEquals( 70, FinancialEngine::rule_at( $partner, '2026-11-01' )['profitShare'] );
	}

	public function test_money_round_half_up(): void {
		$this->assertEquals( '1.50', Money::round( '1.499', 2 ) );
		$this->assertEquals( '1.50', Money::round( '1.495', 2 ) );
		$this->assertEquals( '1.50', Money::round( '1.5', 2 ) );
		$this->assertEquals( '1.50', Money::round( '1.504', 2 ) );
		$this->assertEquals( '1.51', Money::round( '1.505', 2 ) );
		$this->assertEquals( '0.00', Money::round( '-0.004', 2 ) );
		$this->assertEquals( '-1.50', Money::round( '-1.495', 2 ) );
	}

	public function test_money_display_format(): void {
		$this->assertEquals( 'PKR 1,000', Money::display( '1000', 'PKR', 0 ) );
		$this->assertEquals( 'PKR 1,234,567', Money::display( '1234567', 'PKR', 0 ) );
		$this->assertEquals( 'USD 1,234.50', Money::display( '1234.5', 'USD', 2 ) );
	}
}
