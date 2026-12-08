/* Orders view — list, create, edit, delete, calculate. */
(function (w, d) {
	'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};

	var state = { page: 1, perPage: 25, search: '', status: '', month: '', items: [], total: 0 };

	ABC.views.orders = function (host) {
		var toolbar = ui.toolbar([
			ui.searchInput('Search orders…', function (e) { state.search = e.target.value; state.page = 1; load(); }),
			el('select', { onchange: function (e) { state.status = e.target.value; state.page = 1; load(); } }, [
				el('option', { value: '', text: 'All Statuses' }),
				el('option', { value: 'Pending', text: 'Pending' }),
				el('option', { value: 'Shipped', text: 'Shipped' }),
				el('option', { value: 'Delivered', text: 'Delivered' }),
				el('option', { value: 'Cancelled', text: 'Cancelled' }),
				el('option', { value: 'Returned', text: 'Returned' })
			]),
			el('input', { type: 'month', onchange: function (e) { state.month = e.target.value; state.page = 1; load(); } }),
			el('span', { 'class': 'abc-spacer' }),
			ui.button('+ New Order', function () { orderForm(); }, 'primary')
		]);
		host.appendChild(toolbar);
		var tableHost = el('div');
		host.appendChild(tableHost);
		host.appendChild(el('div', { id: 'abc-pagination-host' }));
		load();

		function load() {
			ABC.clear(tableHost).appendChild(ui.loading());
			var params = 'orders?perPage=' + state.perPage + '&page=' + state.page;
			if (state.search) params += '&search=' + encodeURIComponent(state.search);
			if (state.status) params += '&status=' + encodeURIComponent(state.status);
			if (state.month) params += '&month=' + encodeURIComponent(state.month);
			ABC.api.get(params).then(function (res) {
				state.items = res.data; state.total = res.total;
				renderTable();
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}

		function renderTable() {
			ABC.clear(tableHost);
			var cols = [
				{ key: 'orderNo', label: 'Order #' },
				{ key: 'orderDate', label: 'Date', render: function (r) { return ABC.fmtDate(r.orderDate); } },
				{ key: 'customerName', label: 'Customer' },
				{ label: 'Status', render: function (r) { return ui.statusBadge(r.status); } },
				{ label: 'Payment', render: function (r) { return ui.statusBadge(r.paymentStatus); } },
				{ key: 'currency', label: 'Cur' },
				{ key: 'amountReceived', label: 'Received', render: function (r) { return ABC.fmtMoney(r.amountReceived, r.currency); } },
				{ label: 'Cost', render: function (r) { return r.costComplete ? ui.badge('Complete', 'success') : ui.badge('Incomplete', 'warning'); } },
				{ label: 'Actions', render: function (r) {
					return el('div', {}, [
						ui.button('Edit', function () { orderForm(r.id); }, 'sm'),
						ui.button('Del', function () { delOrder(r.id, r.orderNo); }, 'sm danger')
					]);
				} }
			];
			tableHost.appendChild(ui.table(cols, state.items));
			var pgHost = d.getElementById('abc-pagination-host');
			if (pgHost) { ABC.clear(pgHost).appendChild(ui.pagination(state.total, state.page, state.perPage, function (p) { state.page = p; load(); })); }
		}

		function orderForm(id) {
			if (id) {
				ABC.api.get('orders/' + id).then(function (res) { showForm(res.data); }).catch(function (e) { ABC.toast.error(e.message); });
			} else {
				showForm({ status: 'Pending', paymentStatus: 'Unpaid', currency: 'USD', rate: 278, costMode: 'per-product', products: [] });
			}
		}

		function showForm(order) {
			var form = el('form', { 'class': 'abc-form-grid', onsubmit: function (e) { e.preventDefault(); saveOrder(form, order, m); } });
			form.appendChild(ui.formField('Order #', el('input', { name: 'orderNo', value: order.orderNo || '', required: true })));
			form.appendChild(ui.formField('Customer', el('input', { name: 'customerName', value: order.customerName || '' })));
			form.appendChild(ui.formField('Date', el('input', { name: 'orderDate', type: 'date', value: order.orderDate || new Date().toISOString().slice(0, 10) })));
			form.appendChild(ui.formField('Destination', el('input', { name: 'destination', value: order.destination || '' })));
			form.appendChild(ui.formField('Status', ui.select('status', ['Pending', 'Shipped', 'Delivered', 'Cancelled', 'Returned'], order.status)));
			form.appendChild(ui.formField('Payment Status', ui.select('paymentStatus', ['Unpaid', 'Partial', 'Paid'], order.paymentStatus)));
			form.appendChild(ui.formField('Currency', ui.select('currency', ['USD', 'EUR', 'GBP', 'PKR', 'AED', 'JPY'], order.currency)));
			form.appendChild(ui.formField('Exchange Rate', el('input', { name: 'rate', type: 'number', step: '0.0001', value: order.rate || 1 })));
			form.appendChild(ui.formField('Shipping Cost', el('input', { name: 'shippingCost', type: 'number', step: '0.01', value: order.shippingCost || 0 })));
			form.appendChild(ui.formField('Refund', el('input', { name: 'refund', type: 'number', step: '0.01', value: order.refund || 0 })));
			form.appendChild(ui.formField('Cost Mode', ui.select('costMode', [{ value: 'per-product', label: 'Per Product' }, { value: 'total', label: 'Total' }], order.costMode)));
			form.appendChild(ui.formField('Total Product Cost', el('input', { name: 'totalProductCost', type: 'number', step: '0.01', value: order.totalProductCost || 0 })));
			form.appendChild(ui.formField('Freight', el('input', { name: 'freight', type: 'number', step: '0.01', value: order.freight || 0 })));
			form.appendChild(ui.formField('Other Expenses', el('input', { name: 'otherExpenses', type: 'number', step: '0.01', value: order.otherExpenses || 0 })));
			form.appendChild(ui.formField('Commission', el('input', { name: 'commission', type: 'number', step: '0.01', value: order.commission || 0 })));
			form.appendChild(ui.formField('Bank Charges', el('input', { name: 'bankCharges', type: 'number', step: '0.01', value: order.bankCharges || 0 })));
			form.appendChild(ui.formField('Amount Received (PKR)', el('input', { name: 'amountReceived', type: 'number', step: '0.01', value: order.amountReceived || 0 })));
			form.appendChild(ui.formField('Courier', el('input', { name: 'courierName', value: order.courierName || '' })));
			form.appendChild(ui.formField('Tracking #', el('input', { name: 'trackingNumber', value: order.trackingNumber || '' })));
			form.appendChild(ui.formField('Notes', ui.textarea('notes', order.notes)));

			var productsHost = el('div', { 'class': 'abc-card' });
			productsHost.appendChild(el('h3', { text: 'Products / Line Items' }));
			var productsList = el('div');
			productsHost.appendChild(productsList);
			productsHost.appendChild(ui.button('+ Add Product', function () { addProductRow(productsList); }, 'sm'));

			var products = order.products || [];
			if (products.length === 0) { addProductRow(productsList); }
			else { products.forEach(function (p) { addProductRow(productsList, p); }); }

			var m = ui.modal({
				title: id ? 'Edit Order' : 'New Order',
				body: el('div', {}, [form, productsHost]),
				actions: [
					el('button', { 'class': 'abc-btn', type: 'button', text: 'Cancel', onclick: function () { m.remove(); } }),
					el('button', { 'class': 'abc-btn abc-btn-primary', type: 'submit', text: 'Save', onclick: function () { form.dispatchEvent(new Event('submit', { cancelable: true })); } })
				]
			});
			d.body.appendChild(m);
		}

		function addProductRow(host, product) {
			product = product || { name: '', qty: 1, unit: 'Piece', unitPrice: 0, productCostPKR: 0 };
			var row = el('div', { 'class': 'abc-form-grid', style: 'margin-bottom:8px;padding:8px;background:rgba(99,102,241,0.05);border-radius:6px;' });
			row.appendChild(ui.formField('Product Name', el('input', { 'data-prod': 'name', value: product.name || '' })));
			row.appendChild(ui.formField('Qty', el('input', { 'data-prod': 'qty', type: 'number', step: '0.01', value: product.qty || 1 })));
			row.appendChild(ui.formField('Unit Price', el('input', { 'data-prod': 'unitPrice', type: 'number', step: '0.01', value: product.unitPrice || 0 })));
			row.appendChild(ui.formField('Cost (PKR)', el('input', { 'data-prod': 'productCostPKR', type: 'number', step: '0.01', value: product.productCostPKR || 0 })));
			row.appendChild(el('div', {}, [el('label', { text: '\u00a0' }), ui.button('Remove', function () { row.remove(); }, 'sm danger')]));
			host.appendChild(row);
		}

		function saveOrder(form, order, modal) {
			var fd = new FormData(form);
			var data = { products: [] };
			fd.forEach(function (v, k) { data[k] = v; });
			var productRows = modal.querySelectorAll('[data-prod]');
			var currentRow = null;
			productRows.forEach(function (input) {
				var key = input.getAttribute('data-prod');
				if (key === 'name') {
					currentRow = {};
					data.products.push(currentRow);
				}
				if (currentRow) { currentRow[key] = input.value; }
			});
			['rate', 'shippingCost', 'refund', 'totalProductCost', 'freight', 'otherExpenses', 'commission', 'bankCharges', 'amountReceived'].forEach(function (k) {
				data[k] = Number(data[k] || 0);
			});
			data.products.forEach(function (p) {
				p.qty = Number(p.qty || 1); p.unitPrice = Number(p.unitPrice || 0); p.productCostPKR = Number(p.productCostPKR || 0);
			});

			var api = order.id ? ABC.api.put('orders/' + order.id, data) : ABC.api.post('orders', data);
			api.then(function () { modal.remove(); ABC.toast.success(ABC.config.i18n.saved); load(); })
				.catch(function (e) { ABC.toast.error(e.message); });
		}

		function delOrder(id, orderNo) {
			ui.confirmDialog('Delete order ' + orderNo + '? It will be moved to trash.', function () {
				ABC.api.del('orders/' + id).then(function () { ABC.toast.success('Order moved to trash.'); load(); }).catch(function (e) { ABC.toast.error(e.message); });
			});
		}
	};
})(window, document);
