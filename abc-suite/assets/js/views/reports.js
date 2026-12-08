(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.reports = function (host) {
		var fromInput = el('input', { type: 'date', value: new Date(new Date().getFullYear(), 0, 1).toISOString().slice(0, 10) });
		var toInput = el('input', { type: 'date', value: new Date().toISOString().slice(0, 10) });
		host.appendChild(ui.toolbar([
			el('span', { text: 'From:' }), fromInput,
			el('span', { text: 'To:' }), toInput,
			ui.button('Generate', function () { load(); }, 'primary'),
			el('span', { 'class': 'abc-spacer' })
		]));
		var contentHost = el('div'); host.appendChild(contentHost);
		load();
		function load() {
			ABC.clear(contentHost).appendChild(ui.loading());
			ABC.api.get('reports/profit-loss?from=' + fromInput.value + '&to=' + toInput.value).then(function (res) {
				var d = res.data;
				ABC.clear(contentHost);
				contentHost.appendChild(el('div', { 'class': 'abc-kpis' }, [
					ui.kpi('Revenue', d.summary.revenueDisplay, d.summary.count + ' orders'),
					ui.kpi('Cost', d.summary.costDisplay, 'Total costs'),
					ui.kpi('Profit', d.summary.profitDisplay, 'Net P&L'),
					ui.kpi('Margin', (Number(d.summary.margin) * 100).toFixed(1) + '%', 'Average margin'),
					ui.kpi('Received', d.summary.receivedDisplay, 'Total received'),
					ui.kpi('Receivable', d.summary.receivableDisplay, 'Outstanding')
				]));
				contentHost.appendChild(ui.card('Order Details', [
					ui.table([
						{ key: 'orderNo', label: 'Order #' }, { key: 'orderDate', label: 'Date', render: function (r) { return ABC.fmtDate(r.orderDate); } },
						{ key: 'customerName', label: 'Customer' }, { label: 'Status', render: function (r) { return ui.statusBadge(r.status); } },
						{ key: 'netRevenueDisplay', label: 'Revenue' }, { key: 'costDisplay', label: 'Cost' },
						{ key: 'profitDisplay', label: 'Profit' },
						{ label: 'Margin', render: function (r) { return (Number(r.margin) * 100).toFixed(1) + '%'; } }
					], d.orders)
				]));
			}).catch(function (e) { ABC.clear(contentHost).appendChild(ui.errorState(e.message)); });
		}
	};
})(window, document);
