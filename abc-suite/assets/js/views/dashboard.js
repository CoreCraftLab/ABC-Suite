/* Dashboard view — KPIs, revenue trends, partner distribution, recent orders. */
(function (w, d) {
	'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};

	ABC.views.dashboard = function (host) {
		host.appendChild(ui.loading('Loading dashboard…'));
		ABC.api.get('dashboard').then(function (res) {
			ABC.clear(host);
			var data = res.data;
			if (!data || !data.summary) {
				host.appendChild(ui.errorState('Dashboard data not available.'));
				return;
			}

			var kpis = el('div', { 'class': 'abc-kpis' });
			kpis.appendChild(ui.kpi('Total Revenue', data.summary.revenueDisplay || ABC.fmtMoney(data.summary.revenue), 'Net converted revenue', 'ok'));
			kpis.appendChild(ui.kpi('Total Cost', data.summary.costDisplay || ABC.fmtMoney(data.summary.cost), 'Product + Freight + Commission'));
			kpis.appendChild(ui.kpi('Net Profit', data.summary.profitDisplay || ABC.fmtMoney(data.summary.profit), 'Revenue minus cost'));
			kpis.appendChild(ui.kpi('Monthly Overhead', data.overhead.totalDisplay || ABC.fmtMoney(data.overhead.total), 'Salaries + expenses + partner salaries'));
			host.appendChild(kpis);

			var kpis2 = el('div', { 'class': 'abc-kpis' });
			kpis2.appendChild(ui.kpi('Orders', data.summary.count || 0, (data.summary.delivered || 0) + ' delivered, ' + (data.summary.pending || 0) + ' pending'));
			kpis2.appendChild(ui.kpi('Received', ABC.fmtMoney(data.summary.received), 'Total amount received'));
			kpis2.appendChild(ui.kpi('Receivable', ABC.fmtMoney(data.summary.receivable), 'Outstanding from customers'));
			kpis2.appendChild(ui.kpi('Margin', (Number(data.summary.margin || 0) * 100).toFixed(1) + '%', 'Average profit margin'));
			host.appendChild(kpis2);

			host.appendChild(ui.card('Monthly Trend', [
				ui.table(
					[{ key: 'month', label: 'Month', render: function (r) { return ABC.monthLabel(r.month); } },
					{ key: 'revenue', label: 'Revenue', render: function (r) { return ABC.fmtMoney(r.revenue); } },
					{ key: 'cost', label: 'Cost', render: function (r) { return ABC.fmtMoney(r.cost); } },
					{ key: 'profit', label: 'Profit', render: function (r) { return ABC.fmtMoney(r.profit); } },
					{ key: 'count', label: 'Orders' }],
					data.monthly || []
				)
			]));

			host.appendChild(ui.card('Partner Distribution', [
				ui.table(
					[{ key: 'name', label: 'Partner' }, { key: 'type', label: 'Type' },
					{ label: 'Profit Share', render: function (r) { return (r.profitShare || 0) + '%'; } },
					{ key: 'earnedDisplay', label: 'Earned' }],
					data.partnerDistribution || []
				)
			]));

			host.appendChild(ui.card('Recent Orders', [
				ui.table(
					[{ key: 'order_no', label: 'Order #' }, { key: 'order_date', label: 'Date', render: function (r) { return ABC.fmtDate(r.order_date); } },
					{ key: 'customer_name', label: 'Customer' },
					{ label: 'Status', render: function (r) { return ui.statusBadge(r.status); } },
					{ key: 'amountReceived', label: 'Received', render: function (r) { return ABC.fmtMoney(r.amountReceived); } }],
					data.recentOrders || []
				)
			]));
		}).catch(function (e) {
			ABC.clear(host);
			host.appendChild(ui.errorState(e.message || 'Failed to load dashboard.', function () { ABC.views.dashboard(host); }));
			ABC.toast.error(e.message || 'Dashboard load failed');
		});
	};
})(window, document);
