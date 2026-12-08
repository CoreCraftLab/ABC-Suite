(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.employees = function (host) {
		host.appendChild(ui.toolbar([el('span', { 'class': 'abc-spacer' }), ui.button('+ New Employee', function () { form(); }, 'primary')]));
		var tableHost = el('div'); host.appendChild(tableHost);
		load();
		function load() {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('employees?perPage=100').then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'name', label: 'Name' }, { key: 'role', label: 'Role' }, { key: 'department', label: 'Department' },
					{ key: 'salary', label: 'Salary', render: function (r) { return ABC.fmtMoney(r.salary); } },
					{ key: 'joinDate', label: 'Join Date', render: function (r) { return ABC.fmtDate(r.joinDate); } },
					{ key: 'status', label: 'Status', render: function (r) { return ui.statusBadge(r.status === 'Active' ? 'Active' : 'Inactive'); } },
					{ label: '', render: function (r) { return el('div', {}, [ui.button('Edit', function () { form(r.id); }, 'sm'), ui.button('Del', function () { del(r.id, r.name); }, 'sm danger')]); } }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
		function form(id) {
			if (id) { ABC.api.get('employees/' + id).then(function (r) { showForm(r.data); }); }
			else { showForm({ status: 'Active', paymentType: 'Fixed' }); }
		}
		function showForm(e) {
			var f = el('form', { 'class': 'abc-form-grid' });
			f.appendChild(ui.formField('Name', el('input', { name: 'name', value: e.name || '', required: true })));
			f.appendChild(ui.formField('Role', el('input', { name: 'role', value: e.role || '' })));
			f.appendChild(ui.formField('Department', el('input', { name: 'department', value: e.department || '' })));
			f.appendChild(ui.formField('Payment Type', ui.select('paymentType', ['Fixed', 'Commission'], e.paymentType)));
			f.appendChild(ui.formField('Salary', el('input', { name: 'salary', type: 'number', step: '0.01', value: e.salary || 0 })));
			f.appendChild(ui.formField('Join Date', el('input', { name: 'joinDate', type: 'date', value: e.joinDate || '' })));
			f.appendChild(ui.formField('Status', ui.select('status', ['Active', 'Inactive'], e.status)));
			f.appendChild(ui.formField('Notes', ui.textarea('notes', e.notes)));
			var m = ui.modal({ title: e.id ? 'Edit Employee' : 'New Employee', body: f, actions: [
				el('button', { 'class': 'abc-btn', text: 'Cancel', onclick: function () { m.remove(); } }),
				el('button', { 'class': 'abc-btn abc-btn-primary', text: 'Save', onclick: function () {
					var fd = new FormData(f); var data = {};
					fd.forEach(function (v, k) { data[k] = v; });
					data.salary = Number(data.salary || 0);
					var api = e.id ? ABC.api.put('employees/' + e.id, data) : ABC.api.post('employees', data);
					api.then(function () { m.remove(); ABC.toast.success('Saved'); load(); }).catch(function (err) { ABC.toast.error(err.message); });
				} })
			] });
			d.body.appendChild(m);
		}
		function del(id, name) { ui.confirmDialog('Delete employee ' + name + '?', function () { ABC.api.del('employees/' + id).then(function () { ABC.toast.success('Deleted'); load(); }).catch(function (e) { ABC.toast.error(e.message); }); }); }
	};
})(window, document);
