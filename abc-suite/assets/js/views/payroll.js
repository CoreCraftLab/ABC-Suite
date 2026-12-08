(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.payroll = function (host) {
		var monthInput = el('input', { type: 'month', value: new Date().toISOString().slice(0, 7), onchange: function () { load(monthInput.value); } });
		host.appendChild(ui.toolbar([el('span', { text: 'Month:' }), monthInput, el('span', { 'class': 'abc-spacer' })]));
		var tableHost = el('div'); host.appendChild(tableHost);
		load(monthInput.value);
		function load(month) {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('payroll?month=' + month).then(function (res) {
				var d = res.data;
				ABC.clear(tableHost);
				var total = d.rows.reduce(function (s, r) { return s + r.salary; }, 0);
				var paid = d.rows.reduce(function (s, r) { return s + r.paid; }, 0);
				host.querySelector('.abc-kpis')?.remove();
				host.insertBefore(el('div', { 'class': 'abc-kpis' }, [
					ui.kpi('Total Salaries', ABC.fmtMoney(total), d.rows.length + ' employees'),
					ui.kpi('Paid', ABC.fmtMoney(paid), 'This month'),
					ui.kpi('Outstanding', ABC.fmtMoney(total - paid), 'Unpaid')
				]), tableHost);
				tableHost.appendChild(ui.table([
					{ key: 'employeeName', label: 'Employee' }, { key: 'role', label: 'Role' },
					{ key: 'salary', label: 'Salary', render: function (r) { return ABC.fmtMoney(r.salary); } },
					{ key: 'paid', label: 'Paid', render: function (r) { return ABC.fmtMoney(r.paid); } },
					{ label: 'Status', render: function (r) { return ui.statusBadge(r.paymentStatus); } },
					{ label: '', render: function (r) {
						return r.paymentStatus === 'Unpaid' ? ui.button('Pay', function () { paySalary(r, month); }, 'sm success') : el('span', {});
					} }
				], d.rows));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
		function paySalary(r, month) {
			var f = el('form', { 'class': 'abc-form-grid' });
			f.appendChild(ui.formField('Employee', el('input', { value: r.employeeName, disabled: true })));
			f.appendChild(ui.formField('Amount', el('input', { name: 'amount', type: 'number', step: '0.01', value: r.salary })));
			f.appendChild(ui.formField('Method', ui.select('method', ['Bank Transfer', 'Cash', 'Cheque'], 'Bank Transfer')));
			f.appendChild(ui.formField('Paid On', el('input', { name: 'paidOn', type: 'date', value: new Date().toISOString().slice(0, 10) })));
			f.appendChild(ui.formField('Reference', el('input', { name: 'reference' })));
			var m = ui.modal({ title: 'Pay Salary — ' + r.employeeName, body: f, actions: [
				el('button', { 'class': 'abc-btn', text: 'Cancel', onclick: function () { m.remove(); } }),
				el('button', { 'class': 'abc-btn abc-btn-success', text: 'Record Payment', onclick: function () {
					var fd = new FormData(f); var data = {};
					fd.forEach(function (v, k) { data[k] = v; });
					data.employeeId = r.employeeId; data.month = month;
					data.amount = Number(data.amount || 0);
					ABC.api.post('payroll/pay', data).then(function () { m.remove(); ABC.toast.success('Payment recorded'); load(month); }).catch(function (e) { ABC.toast.error(e.message); });
				} })
			] });
			d.body.appendChild(m);
		}
	};
})(window, document);
