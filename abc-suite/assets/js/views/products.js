(function (w, d) {
	'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};

	var state = { categories: [], units: [], rate: 280, updatingCurrency: false };

	ABC.views.products = function (host) {
		// Load categories, units, and exchange rate first.
		Promise.all([
			ABC.api.get('products/categories'),
			ABC.api.get('products/units'),
			ABC.api.get('settings')
		]).then(function (results) {
			state.categories = (results[0].data || []).map(function (c) { return c.name; });
			state.units = (results[1].data || []).map(function (u) { return u.name; });
			state.rate = parseFloat(results[2].data.usd_pkr_rate || 280);
			if (state.rate <= 0) state.rate = 280;

			// Build toolbar.
			var searchInput = el('input', {
				'class': 'abc-search-input', placeholder: 'Search products…',
				oninput: function () { load(searchInput.value, catFilter.value, unitFilter.value, statusFilter.value); }
			});

			var catFilter = el('select', {
				class: 'abc-btn abc-btn-sm',
				onchange: function () { load(searchInput.value, catFilter.value, unitFilter.value, statusFilter.value); }
			}, [el('option', { value: '', text: 'All Categories' })]);
			state.categories.forEach(function (c) {
				catFilter.appendChild(el('option', { value: c, text: c }));
			});

			var unitFilter = el('select', {
				class: 'abc-btn abc-btn-sm',
				onchange: function () { load(searchInput.value, catFilter.value, unitFilter.value, statusFilter.value); }
			}, [el('option', { value: '', text: 'All Units' })]);
			state.units.forEach(function (u) {
				unitFilter.appendChild(el('option', { value: u, text: u }));
			});

			var statusFilter = el('select', {
				class: 'abc-btn abc-btn-sm',
				onchange: function () { load(searchInput.value, catFilter.value, unitFilter.value, statusFilter.value); }
			}, [
				el('option', { value: '', text: 'All Status' }),
				el('option', { value: 'Active', text: 'Active' }),
				el('option', { value: 'Inactive', text: 'Inactive' })
			]);

			host.appendChild(ui.toolbar([
				searchInput, catFilter, unitFilter, statusFilter,
				el('span', { 'class': 'abc-spacer' }),
				ui.button('Manage Categories', function () { manageCategories(host); }, 'sm'),
				ui.button('Manage Units', function () { manageUnits(host); }, 'sm'),
				ui.button('+ New Product', function () { productForm(); }, 'primary')
			]));

			var tableHost = el('div');
			host.appendChild(tableHost);
			load('', '', '', '');
		}).catch(function (e) {
			host.appendChild(ui.errorState(e.message));
		});

		function load(search, category, unit, status) {
			var tableHost = host.querySelector('.abc-table-wrap') || host.lastChild;
			ABC.clear(tableHost).appendChild(ui.loading());
			var params = 'products?perPage=100';
			if (search) params += '&search=' + encodeURIComponent(search);
			if (category) params += '&category=' + encodeURIComponent(category);
			if (unit) params += '&unit=' + encodeURIComponent(unit);
			if (status) params += '&status=' + encodeURIComponent(status);
			ABC.api.get(params).then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'name', label: 'Name' },
					{ key: 'sku', label: 'SKU' },
					{ key: 'category', label: 'Category' },
					{ key: 'unit', label: 'Unit' },
					{ key: 'unitPrice', label: 'Price (USD)', render: function (r) { return '$' + Number(r.unitPrice).toFixed(2); } },
					{ key: 'costPkr', label: 'Cost (PKR)', render: function (r) { return ABC.fmtMoney(r.costPkr); } },
					{ label: 'Status', render: function (r) { return ui.statusBadge(r.status); } },
					{ label: '', render: function (r) {
						return el('div', { style: 'display:flex;gap:4px;' }, [
							ui.button('Edit', function () { productForm(r.id); }, 'sm'),
							ui.button('Trash', function () { del(r.id, r.name); }, 'sm danger')
						]);
					} }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}

		function productForm(id) {
			if (id) {
				ABC.api.get('products/' + id).then(function (r) { showForm(r.data); }).catch(function (e) { ABC.toast.error(e.message); });
			} else {
				showForm({ status: 'Active', unit: 'Pieces', unitPrice: 0, costPkr: 0 });
			}
		}

		function showForm(p) {
			var f = el('form', { 'class': 'abc-form-grid', onsubmit: function (e) { e.preventDefault(); saveProduct(f, p, m); } });

			// Row 1: Name + SKU
			f.appendChild(ui.formField('Product Name *', el('input', { name: 'name', value: p.name || '', required: true })));
			f.appendChild(ui.formField('SKU', el('input', { name: 'sku', value: p.sku || '', placeholder: 'Unique identifier' })));

			// Row 2: Category + Unit
			var catSelect = el('select', { name: 'category' });
			catSelect.appendChild(el('option', { value: '', text: '— Select —' }));
			state.categories.forEach(function (c) {
				catSelect.appendChild(el('option', { value: c, text: c, selected: c === p.category ? true : null }));
			});
			var catWrapper = el('div', { style: 'display:flex;gap:4px;align-items:flex-end;' }, [
				el('div', { 'class': 'abc-form-field', style: 'flex:1;' }, [el('label', { text: 'Category' }), catSelect]),
				ui.button('+', function () { addNewCategory(catSelect); }, 'sm')
			]);
			f.appendChild(catWrapper);

			var unitSelect = el('select', { name: 'unit' });
			state.units.forEach(function (u) {
				unitSelect.appendChild(el('option', { value: u, text: u, selected: u === (p.unit || 'Pieces') ? true : null }));
			});
			var unitWrapper = el('div', { style: 'display:flex;gap:4px;align-items:flex-end;' }, [
				el('div', { 'class': 'abc-form-field', style: 'flex:1;' }, [el('label', { text: 'Unit' }), unitSelect]),
				ui.button('+', function () { addNewUnit(unitSelect); }, 'sm')
			]);
			f.appendChild(unitWrapper);

			// Row 3: USD Price + PKR Price
			var usdInput = el('input', { name: 'unitPrice', type: 'number', step: '0.01', value: p.unitPrice || 0, placeholder: '0.00' });
			var pkrPriceInput = el('input', { name: 'unitPricePkr', type: 'number', step: '0.01', value: p.unitPrice ? (p.unitPrice * state.rate).toFixed(2) : 0, readonly: true, style: 'opacity:0.7;' });

			usdInput.addEventListener('input', function () {
				if (state.updatingCurrency) return;
				state.updatingCurrency = true;
				var usd = parseFloat(usdInput.value) || 0;
				pkrPriceInput.value = (usd * state.rate).toFixed(2);
				state.updatingCurrency = false;
			});

			f.appendChild(ui.formField('Unit Price (USD) *', usdInput));
			f.appendChild(ui.formField('Unit Price (PKR)', pkrPriceInput));

			// Row 4: Cost + Status
			f.appendChild(ui.formField('Cost (PKR)', el('input', { name: 'costPkr', type: 'number', step: '0.01', value: p.costPkr || 0 })));
			f.appendChild(ui.formField('Status', ui.select('status', ['Active', 'Inactive'], p.status || 'Active')));

			// Description (full width)
			var descField = el('div', { 'class': 'abc-form-field', style: 'grid-column:1/-1;' }, [
				el('label', { text: 'Description' }),
				ui.textarea('description', p.description || '')
			]);
			f.appendChild(descField);

			// Exchange rate info.
			var rateInfo = el('div', { style: 'grid-column:1/-1;font-size:12px;color:var(--abc-text-muted);padding:4px 0;' }, [
				el('span', { text: 'Exchange Rate: 1 USD = ' + state.rate + ' PKR (configure in Settings)' })
			]);
			f.appendChild(rateInfo);

			var m = ui.modal({
				title: p.id ? 'Edit Product' : 'New Product',
				body: f,
				actions: [
					el('button', { 'class': 'abc-btn', type: 'button', text: 'Cancel', onclick: function () { m.remove(); } }),
					el('button', { 'class': 'abc-btn abc-btn-primary', type: 'button', text: 'Save Product', onclick: function () { saveProduct(f, p, m); } })
				]
			});
			ui.showModal(m);
		}

		function saveProduct(f, p, modal) {
			var fd = new FormData(f);
			var data = {};
			fd.forEach(function (v, k) { data[k] = v; });
			data.unitPrice = Number(data.unitPrice || 0);
			data.costPkr = Number(data.costPkr || 0);

			var api = p.id ? ABC.api.put('products/' + p.id, data) : ABC.api.post('products', data);
			api.then(function () { modal.remove(); ABC.toast.success('Product saved successfully'); load('', '', '', ''); })
				.catch(function (e) { ABC.toast.error(e.message); });
		}

		function del(id, name) {
			ui.confirmDialog('Move product "' + name + '" to Trash?', function () {
				ABC.api.del('products/' + id).then(function () { ABC.toast.success('Product moved to trash'); load('', '', '', ''); }).catch(function (e) { ABC.toast.error(e.message); });
			});
		}

		function addNewCategory(selectEl) {
			var input = el('input', { type: 'text', placeholder: 'Category name', style: 'flex:1;' });
			var m = ui.modal({
				title: 'Add New Category',
				body: el('div', { style: 'display:flex;gap:8px;' }, [input]),
				actions: [
					el('button', { 'class': 'abc-btn', type: 'button', text: 'Cancel', onclick: function () { m.remove(); } }),
					el('button', { 'class': 'abc-btn abc-btn-primary', type: 'button', text: 'Add', onclick: function () {
						var name = input.value.trim();
						if (!name) { ABC.toast.error('Category name required'); return; }
						ABC.api.post('products/categories', { name: name }).then(function () {
							state.categories.push(name);
							selectEl.appendChild(el('option', { value: name, text: name, selected: true }));
							ABC.toast.success('Category added');
							m.remove();
						}).catch(function (e) { ABC.toast.error(e.message); });
					} })
				]
			});
			ui.showModal(m);
		}

		function addNewUnit(selectEl) {
			var input = el('input', { type: 'text', placeholder: 'Unit name', style: 'flex:1;' });
			var m = ui.modal({
				title: 'Add Custom Unit',
				body: el('div', { style: 'display:flex;gap:8px;' }, [input]),
				actions: [
					el('button', { 'class': 'abc-btn', type: 'button', text: 'Cancel', onclick: function () { m.remove(); } }),
					el('button', { 'class': 'abc-btn abc-btn-primary', type: 'button', text: 'Add', onclick: function () {
						var name = input.value.trim();
						if (!name) { ABC.toast.error('Unit name required'); return; }
						ABC.api.post('products/units', { name: name }).then(function () {
							state.units.push(name);
							selectEl.appendChild(el('option', { value: name, text: name, selected: true }));
							ABC.toast.success('Unit added');
							m.remove();
						}).catch(function (e) { ABC.toast.error(e.message); });
					} })
				]
			});
			ui.showModal(m);
		}

		function manageCategories(host) {
			ABC.api.get('products/categories').then(function (res) {
				var cats = res.data || [];
				var listHost = el('div');
				function renderList() {
					ABC.clear(listHost);
					if (!cats.length) { listHost.appendChild(ui.empty('No categories.')); return; }
					cats.forEach(function (c) {
						var row = el('div', { style: 'display:flex;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid var(--abc-border);' }, [
							el('span', { text: c.name, style: 'flex:1;' }),
							ui.button('Rename', function () {
								var input = el('input', { type: 'text', value: c.name, style: 'flex:1;' });
								var em = ui.modal({
									title: 'Rename Category',
									body: el('div', { style: 'display:flex;gap:8px;' }, [input]),
									actions: [
										el('button', { 'class': 'abc-btn', type: 'button', text: 'Cancel', onclick: function () { em.remove(); } }),
										el('button', { 'class': 'abc-btn abc-btn-primary', type: 'button', text: 'Save', onclick: function () {
											ABC.api.put('products/categories/' + c.id, { name: input.value.trim() }).then(function () {
												c.name = input.value.trim();
												ABC.toast.success('Category renamed');
												em.remove();
												renderList();
											}).catch(function (e) { ABC.toast.error(e.message); });
										} })
									]
								});
								ui.showModal(em);
							}, 'sm'),
							ui.button('Delete', function () {
								ui.confirmDialog('Delete category "' + c.name + '"?', function () {
									ABC.api.del('products/categories/' + c.id).then(function () {
										cats = cats.filter(function (x) { return x.id !== c.id; });
										state.categories = cats.map(function (x) { return x.name; });
										ABC.toast.success('Category deleted');
										renderList();
									}).catch(function (e) { ABC.toast.error(e.message); });
								});
							}, 'sm danger')
						]);
						listHost.appendChild(row);
					});
				}
				renderList();

				var m = ui.modal({
					title: 'Manage Categories',
					body: el('div', {}, [
						listHost,
						el('div', { style: 'margin-top:12px;' }, [ui.button('+ Add Category', function () {
							var input = el('input', { type: 'text', placeholder: 'New category name', style: 'width:100%;margin-bottom:8px;' });
							var am = ui.modal({
								title: 'Add Category',
								body: input,
								actions: [
									el('button', { 'class': 'abc-btn', type: 'button', text: 'Cancel', onclick: function () { am.remove(); } }),
									el('button', { 'class': 'abc-btn abc-btn-primary', type: 'button', text: 'Add', onclick: function () {
										ABC.api.post('products/categories', { name: input.value.trim() }).then(function (r) {
											cats.push({ id: r.data.id, name: r.data.name });
											state.categories.push(r.data.name);
											ABC.toast.success('Category added');
											am.remove();
											renderList();
										}).catch(function (e) { ABC.toast.error(e.message); });
									} })
								]
							});
							ui.showModal(am);
						}, 'primary')])
					]),
					actions: [el('button', { 'class': 'abc-btn', type: 'button', text: 'Close', onclick: function () { m.remove(); } })]
				});
				ui.showModal(m);
			}).catch(function (e) { ABC.toast.error(e.message); });
		}

		function manageUnits(host) {
			ABC.api.get('products/units').then(function (res) {
				var units = res.data || [];
				var listHost = el('div');
				function renderList() {
					ABC.clear(listHost);
					if (!units.length) { listHost.appendChild(ui.empty('No units.')); return; }
					units.forEach(function (u) {
						var row = el('div', { style: 'display:flex;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid var(--abc-border);' }, [
							el('span', { text: u.name, style: 'flex:1;' }),
							ui.button('Rename', function () {
								var input = el('input', { type: 'text', value: u.name, style: 'flex:1;' });
								var em = ui.modal({
									title: 'Rename Unit',
									body: el('div', { style: 'display:flex;gap:8px;' }, [input]),
									actions: [
										el('button', { 'class': 'abc-btn', type: 'button', text: 'Cancel', onclick: function () { em.remove(); } }),
										el('button', { 'class': 'abc-btn abc-btn-primary', type: 'button', text: 'Save', onclick: function () {
											ABC.api.put('products/units/' + u.id, { name: input.value.trim() }).then(function () {
												u.name = input.value.trim();
												ABC.toast.success('Unit renamed');
												em.remove();
												renderList();
											}).catch(function (e) { ABC.toast.error(e.message); });
										} })
									]
								});
								ui.showModal(em);
							}, 'sm'),
							ui.button('Delete', function () {
								ui.confirmDialog('Delete unit "' + u.name + '"?', function () {
									ABC.api.del('products/units/' + u.id).then(function () {
										units = units.filter(function (x) { return x.id !== u.id; });
										state.units = units.map(function (x) { return x.name; });
										ABC.toast.success('Unit deleted');
										renderList();
									}).catch(function (e) { ABC.toast.error(e.message); });
								});
							}, 'sm danger')
						]);
						listHost.appendChild(row);
					});
				}
				renderList();

				var m = ui.modal({
					title: 'Manage Units',
					body: el('div', {}, [
						listHost,
						el('div', { style: 'margin-top:12px;' }, [ui.button('+ Add Unit', function () {
							var input = el('input', { type: 'text', placeholder: 'New unit name', style: 'width:100%;margin-bottom:8px;' });
							var am = ui.modal({
								title: 'Add Unit',
								body: input,
								actions: [
									el('button', { 'class': 'abc-btn', type: 'button', text: 'Cancel', onclick: function () { am.remove(); } }),
									el('button', { 'class': 'abc-btn abc-btn-primary', type: 'button', text: 'Add', onclick: function () {
										ABC.api.post('products/units', { name: input.value.trim() }).then(function (r) {
											units.push({ id: r.data.id, name: r.data.name });
											state.units.push(r.data.name);
											ABC.toast.success('Unit added');
											am.remove();
											renderList();
										}).catch(function (e) { ABC.toast.error(e.message); });
									} })
								]
							});
							ui.showModal(am);
						}, 'primary')])
					]),
					actions: [el('button', { 'class': 'abc-btn', type: 'button', text: 'Close', onclick: function () { m.remove(); } })]
				});
				ui.showModal(m);
			}).catch(function (e) { ABC.toast.error(e.message); });
		}
	};
})(window, document);
