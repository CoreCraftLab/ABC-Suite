(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.products = function (host) {
		var toolbar = ui.toolbar([ui.searchInput('Search products…', function (e) { load(e.target.value); }), el('span', { 'class': 'abc-spacer' }), ui.button('+ New Product', function () { form(); }, 'primary')]);
		host.appendChild(toolbar);
		var tableHost = el('div'); host.appendChild(tableHost);
		load('');
		function load(search) {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('products?perPage=100' + (search ? '&search=' + encodeURIComponent(search) : '')).then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'name', label: 'Name' }, { key: 'sku', label: 'SKU' }, { key: 'category', label: 'Category' },
					{ key: 'unit', label: 'Unit' }, { key: 'unitPrice', label: 'Price' },
					{ key: 'costPkr', label: 'Cost (PKR)' },
					{ label: 'Status', render: function (r) { return ui.statusBadge(r.status === 'Active' ? 'Active' : 'Inactive'); } },
					{ label: '', render: function (r) { return el('div', {}, [ui.button('Edit', function () { form(r.id); }, 'sm'), ui.button('Del', function () { del(r.id, r.name); }, 'sm danger')]); } }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
		function form(id) {
			if (id) { ABC.api.get('products/' + id).then(function (r) { showForm(r.data); }); }
			else { showForm({ status: 'Active', unit: 'Piece' }); }
		}
		function showForm(p) {
			var f = el('form', { 'class': 'abc-form-grid' });
			f.appendChild(ui.formField('Name', el('input', { name: 'name', value: p.name || '', required: true })));
			f.appendChild(ui.formField('SKU', el('input', { name: 'sku', value: p.sku || '' })));
			f.appendChild(ui.formField('Category', el('input', { name: 'category', value: p.category || '' })));
			f.appendChild(ui.formField('Unit', el('input', { name: 'unit', value: p.unit || 'Piece' })));
			f.appendChild(ui.formField('Unit Price', el('input', { name: 'unitPrice', type: 'number', step: '0.01', value: p.unitPrice || 0 })));
			f.appendChild(ui.formField('Cost (PKR)', el('input', { name: 'costPkr', type: 'number', step: '0.01', value: p.costPkr || 0 })));
			f.appendChild(ui.formField('Status', ui.select('status', ['Active', 'Inactive'], p.status)));
			f.appendChild(ui.formField('Description', ui.textarea('description', p.description)));
			var m = ui.modal({ title: p.id ? 'Edit Product' : 'New Product', body: f, actions: [
				el('button', { 'class': 'abc-btn', text: 'Cancel', onclick: function () { m.remove(); } }),
				el('button', { 'class': 'abc-btn abc-btn-primary', text: 'Save', onclick: function () {
					var fd = new FormData(f); var data = {};
					fd.forEach(function (v, k) { data[k] = v; });
					data.unitPrice = Number(data.unitPrice || 0); data.costPkr = Number(data.costPkr || 0);
					var api = p.id ? ABC.api.put('products/' + p.id, data) : ABC.api.post('products', data);
					api.then(function () { m.remove(); ABC.toast.success('Saved'); load(''); }).catch(function (e) { ABC.toast.error(e.message); });
				} })
			] });
			d.body.appendChild(m);
		}
		function del(id, name) { ui.confirmDialog('Delete product ' + name + '?', function () { ABC.api.del('products/' + id).then(function () { ABC.toast.success('Deleted'); load(''); }).catch(function (e) { ABC.toast.error(e.message); }); }); }
	};
})(window, document);
