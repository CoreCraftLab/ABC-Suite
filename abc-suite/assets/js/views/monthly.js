(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.monthly = function (host) {
		var monthInput = el('input', { type: 'month', value: new Date().toISOString().slice(0, 7), onchange: function () { load(monthInput.value); } });
		host.appendChild(ui.toolbar([el('span', { text: 'Month:' }), monthInput, el('span', { 'class': 'abc-spacer' })]));
		var contentHost = el('div'); host.appendChild(contentHost);
		load(monthInput.value);
		function load(month) {
			ABC.clear(contentHost).appendChild(ui.loading());
			ABC.api.get('monthly?month=' + month).then(function (res) {
				var d = res.data;
				ABC.clear(contentHost);
				var closeBtn = d.closed ? null : ui.button('Close Month', function () { closeMonth(month); }, 'primary');
				var reopenBtn = d.closed ? ui.button('Reopen Month', function () { reopenMonth(month); }, 'danger') : null;
				contentHost.appendChild(el('div', { 'class': 'abc-kpis' }, [
					ui.kpi('Revenue', d.summary.revenueDisplay, 'Net converted revenue'),
					ui.kpi('Cost', d.summary.costDisplay, 'Total order costs'),
					ui.kpi('Gross Profit', d.summary.profitDisplay, 'Revenue - Cost'),
					ui.kpi('Overhead', d.overhead.totalDisplay, 'Salaries + Expenses'),
					ui.kpi('Distributable', d.summary.distributableDisplay, 'After overhead'),
				]));
				contentHost.appendChild(ui.card('Monthly P&L — ' + ABC.monthLabel(month), [
					el('div', { 'class': 'abc-toolbar' }, [
						d.closed ? ui.badge('Closed', 'success') : ui.badge('Open', 'warning'),
						el('span', { 'class': 'abc-spacer' }), closeBtn, reopenBtn
					]),
					ui.table([
						{ key: 'orderNo', label: 'Order #' }, { key: 'orderDate', label: 'Date', render: function (r) { return ABC.fmtDate(r.orderDate); } },
						{ key: 'customerName', label: 'Customer' }, { label: 'Status', render: function (r) { return ui.statusBadge(r.status); } },
						{ key: 'netRevenueDisplay', label: 'Revenue' }, { key: 'costDisplay', label: 'Cost' }, { key: 'profitDisplay', label: 'Profit' },
						{ label: 'Cost', render: function (r) { return r.costComplete ? ui.badge('Complete', 'success') : ui.badge('Incomplete', 'warning'); } }
					], d.orders)
				]));
			}).catch(function (e) { ABC.clear(contentHost).appendChild(ui.errorState(e.message)); });
		}
		function closeMonth(month) {
			ui.confirmDialog('Close month ' + ABC.monthLabel(month) + '? Orders become read-only.', function () {
				ABC.api.post('monthly/close', { month: month }).then(function () { ABC.toast.success('Month closed'); load(month); }).catch(function (e) { ABC.toast.error(e.message); });
			});
		}
		function reopenMonth(month) {
			ui.confirmDialog('Reopen month ' + ABC.monthLabel(month) + '?', function () {
				ABC.api.post('monthly/reopen', { month: month }).then(function () { ABC.toast.success('Month reopened'); load(month); }).catch(function (e) { ABC.toast.error(e.message); });
			});
		}
	};
})(window, document);
