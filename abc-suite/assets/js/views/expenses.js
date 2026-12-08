(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.expenses = function (host) {
		host.appendChild(ui.toolbar([el('span', { 'class': 'abc-spacer' }), ui.button('+ New Expense', function () { form(); }, 'primary')]));
		var tableHost = el('div'); host.appendChild(tableHost);
		load();
		function load() {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('expenses?perPage=100').then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'date', label: 'Date', render: function (r) { return ABC.fmtDate(r.date); } },
					{ key: 'category', label: 'Category' }, { key: 'type', label: 'Type' },
					{ key: 'amount', label: 'Amount', render: function (r) { return ABC.fmtMoney(r.amount); } },
					{ key: 'notes', label: 'Notes' },
					{ label: '', render: function (r) { return el('div', {}, [ui.button('Del', function () { del(r.id); }, 'sm danger')]); } }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
		function form() {
			var f = el('form', { 'class': 'abc-form-grid' });
			f.appendChild(ui.formField('Date', el('input', { name: 'date', type: 'date', value: new Date().toISOString().slice(0, 10), required: true })));
			f.appendChild(ui.formField('Category', ui.select('category', ['Rent', 'Utilities', 'Internet', 'Maintenance', 'Office', 'Travel', 'Other'], 'Rent')));
			f.appendChild(ui.formField('Type', ui.select('type', ['Recurring', 'One-time'], 'Recurring')));
			f.appendChild(ui.formField('Amount (PKR)', el('input', { name: 'amount', type: 'number', step: '0.01', required: true })));
			f.appendChild(ui.formField('Notes', el('input', { name: 'notes' })));
			var m = ui.modal({ title: 'New Expense', body: f, actions: [
				el('button', { 'class': 'abc-btn', text: 'Cancel', onclick: function () { m.remove(); } }),
				el('button', { 'class': 'abc-btn abc-btn-primary', text: 'Save', onclick: function () {
					var fd = new FormData(f); var data = {};
					fd.forEach(function (v, k) { data[k] = v; });
					data.amount = Number(data.amount || 0);
					ABC.api.post('expenses', data).then(function () { m.remove(); ABC.toast.success('Saved'); load(); }).catch(function (e) { ABC.toast.error(e.message); });
				} })
			] });
			d.body.appendChild(m);
		}
		function del(id) { ui.confirmDialog('Delete this expense?', function () { ABC.api.del('expenses/' + id).then(function () { ABC.toast.success('Deleted'); load(); }).catch(function (e) { ABC.toast.error(e.message); }); }); }
	};
})(window, document);
