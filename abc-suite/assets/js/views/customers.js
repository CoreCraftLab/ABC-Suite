(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.customers = function (host) {
		var toolbar = ui.toolbar([ui.searchInput('Search customers…', function (e) { load(e.target.value); }), el('span', { 'class': 'abc-spacer' }), ui.button('+ New Customer', function () { form(); }, 'primary')]);
		host.appendChild(toolbar);
		var tableHost = el('div'); host.appendChild(tableHost);
		load('');
		function load(search) {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('customers?perPage=100' + (search ? '&search=' + encodeURIComponent(search) : '')).then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'name', label: 'Name' }, { key: 'email', label: 'Email' }, { key: 'phone', label: 'Phone' },
					{ key: 'country', label: 'Country' }, { key: 'notes', label: 'Notes' },
					{ label: '', render: function (r) { return el('div', {}, [ui.button('Edit', function () { form(r.id); }, 'sm'), ui.button('Del', function () { del(r.id, r.name); }, 'sm danger')]); } }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
		function form(id) {
			if (id) { ABC.api.get('customers/' + id).then(function (r) { showForm(r.data); }); }
			else { showForm({}); }
		}
		function showForm(c) {
			var f = el('form', { 'class': 'abc-form-grid' });
			f.appendChild(ui.formField('Name', el('input', { name: 'name', value: c.name || '', required: true })));
			f.appendChild(ui.formField('Email', el('input', { name: 'email', type: 'email', value: c.email || '' })));
			f.appendChild(ui.formField('Phone', el('input', { name: 'phone', value: c.phone || '' })));
			f.appendChild(ui.formField('Country', el('input', { name: 'country', value: c.country || '' })));
			f.appendChild(ui.formField('Notes', ui.textarea('notes', c.notes)));
			var m = ui.modal({ title: c.id ? 'Edit Customer' : 'New Customer', body: f, actions: [
				el('button', { 'class': 'abc-btn', text: 'Cancel', onclick: function () { m.remove(); } }),
				el('button', { 'class': 'abc-btn abc-btn-primary', text: 'Save', onclick: function () {
					var fd = new FormData(f); var data = {};
					fd.forEach(function (v, k) { data[k] = v; });
					var api = c.id ? ABC.api.put('customers/' + c.id, data) : ABC.api.post('customers', data);
					api.then(function () { m.remove(); ABC.toast.success('Saved'); load(''); }).catch(function (e) { ABC.toast.error(e.message); });
				} })
			] });
			d.body.appendChild(m);
		}
		function del(id, name) { ui.confirmDialog('Delete customer ' + name + '?', function () { ABC.api.del('customers/' + id).then(function () { ABC.toast.success('Deleted'); load(''); }).catch(function (e) { ABC.toast.error(e.message); }); }); }
	};
})(window, document);
