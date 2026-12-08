(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.partners = function (host) {
		host.appendChild(ui.toolbar([el('span', { 'class': 'abc-spacer' }), ui.button('+ Add Partner', function () { form(); }, 'primary')]));
		var tableHost = el('div'); host.appendChild(tableHost);
		load();
		function load() {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('partners').then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'name', label: 'Name' }, { key: 'type', label: 'Type' },
					{ label: 'Profit %', render: function (r) { return r.profitShare + '%'; } },
					{ label: 'Cost %', render: function (r) { return r.costShare + '%'; } },
					{ key: 'earnsOn', label: 'Earns On' },
					{ label: 'Bears Loss', render: function (r) { return r.bearsOrderLosses ? ui.badge('Yes', 'success') : ui.badge('No', 'muted'); } },
					{ key: 'monthlySalary', label: 'Monthly Salary', render: function (r) { return ABC.fmtMoney(r.monthlySalary); } },
					{ key: 'status', label: 'Status', render: function (r) { return ui.statusBadge(r.status === 'Active' ? 'Active' : 'Inactive'); } },
					{ label: '', render: function (r) { return el('div', {}, [ui.button('Edit', function () { form(r.id); }, 'sm'), ui.button('Del', function () { del(r.id, r.name); }, 'sm danger')]); } }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
		function form(id) {
			if (id) { ABC.api.get('partners/' + id).then(function (r) { showForm(r.data); }); }
			else { showForm({ type: 'Investor', earnsOn: 'Net', profitShare: 100, costShare: 100, status: 'Active' }); }
		}
		function showForm(p) {
			var f = el('form', { 'class': 'abc-form-grid' });
			f.appendChild(ui.formField('Name', el('input', { name: 'name', value: p.name || '', required: true })));
			f.appendChild(ui.formField('Type', ui.select('type', ['Investor', 'Operational', 'Per-Order'], p.type)));
			f.appendChild(ui.formField('Profit Share %', el('input', { name: 'profitShare', type: 'number', step: '0.01', value: p.profitShare || 0 })));
			f.appendChild(ui.formField('Cost Share %', el('input', { name: 'costShare', type: 'number', step: '0.01', value: p.costShare || 0 })));
			f.appendChild(ui.formField('Earns On', ui.select('earnsOn', ['Net', 'Gross'], p.earnsOn)));
			f.appendChild(ui.formField('Monthly Salary', el('input', { name: 'monthlySalary', type: 'number', step: '0.01', value: p.monthlySalary || 0 })));
			f.appendChild(ui.formField('Bears Order Losses', el('input', { name: 'bearsOrderLosses', type: 'checkbox', checked: p.bearsOrderLosses ? true : null })));
			f.appendChild(ui.formField('Bears Monthly Costs', el('input', { name: 'bearsMonthlyCosts', type: 'checkbox', checked: p.bearsMonthlyCosts ? true : null })));
			f.appendChild(ui.formField('Phone', el('input', { name: 'phone', value: p.phone || '' })));
			f.appendChild(ui.formField('Email', el('input', { name: 'email', type: 'email', value: p.email || '' })));
			f.appendChild(ui.formField('Join Date', el('input', { name: 'joinDate', type: 'date', value: p.joinDate || '' })));
			f.appendChild(ui.formField('Status', ui.select('status', ['Active', 'Inactive'], p.status)));
			f.appendChild(ui.formField('Notes', ui.textarea('notes', p.notes)));
			var m = ui.modal({ title: p.id ? 'Edit Partner' : 'New Partner', body: f, actions: [
				el('button', { 'class': 'abc-btn', text: 'Cancel', onclick: function () { m.remove(); } }),
				el('button', { 'class': 'abc-btn abc-btn-primary', text: 'Save', onclick: function () {
					var fd = new FormData(f); var data = {};
					fd.forEach(function (v, k) {
						if (k === 'bearsOrderLosses' || k === 'bearsMonthlyCosts') { data[k] = fd.get(k) ? true : false; }
						else { data[k] = v; }
					});
					['profitShare', 'costShare', 'monthlySalary'].forEach(function (k) { data[k] = Number(data[k] || 0); });
					var api = p.id ? ABC.api.put('partners/' + p.id, data) : ABC.api.post('partners', data);
					api.then(function () { m.remove(); ABC.toast.success('Saved'); load(); }).catch(function (e) { ABC.toast.error(e.message); });
				} })
			] });
			d.body.appendChild(m);
		}
		function del(id, name) { ui.confirmDialog('Delete partner ' + name + '?', function () { ABC.api.del('partners/' + id).then(function () { ABC.toast.success('Deleted'); load(); }).catch(function (e) { ABC.toast.error(e.message); }); }); }
	};
})(window, document);
