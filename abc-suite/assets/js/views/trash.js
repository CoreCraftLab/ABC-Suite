(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.trash = function (host) {
		var tableHost = el('div'); host.appendChild(tableHost);
		load();
		function load() {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('trash').then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'orderNo', label: 'Order #' }, { key: 'orderDate', label: 'Date', render: function (r) { return ABC.fmtDate(r.orderDate); } },
					{ key: 'customerName', label: 'Customer' }, { label: 'Status', render: function (r) { return ui.statusBadge(r.status); } },
					{ key: 'deletedAt', label: 'Deleted At' },
					{ label: '', render: function (r) { return ui.button('Restore', function () { restore(r.id); }, 'sm success'); } }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
		function restore(id) {
			ui.confirmDialog('Restore this order?', function () {
				ABC.api.post('trash/restore', { entity: 'order', id: id }).then(function () { ABC.toast.success('Restored'); load(); }).catch(function (e) { ABC.toast.error(e.message); });
			});
		}
	};
})(window, document);
