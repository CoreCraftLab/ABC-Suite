(function (w, d) {
	'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};

	ABC.views.trash = function (host) {
		var currentFilter = '';
		var tableHost = el('div');

		var filterSelect = el('select', {
			onchange: function (e) { currentFilter = e.target.value; load(); }
		}, [
			el('option', { value: '', text: 'All Types' }),
			el('option', { value: 'order', text: 'Orders' }),
			el('option', { value: 'product', text: 'Products' }),
			el('option', { value: 'customer', text: 'Customers' }),
			el('option', { value: 'partner', text: 'Partners' }),
			el('option', { value: 'employee', text: 'Employees' }),
			el('option', { value: 'expense', text: 'Expenses' })
		]);

		host.appendChild(ui.toolbar([
			filterSelect,
			el('span', { 'class': 'abc-spacer' }),
			ui.button('Empty Trash', function () { emptyTrash(); }, 'sm danger')
		]));
		host.appendChild(tableHost);
		load();

		function load() {
			ABC.clear(tableHost).appendChild(ui.loading());
			var url = 'trash';
			if (currentFilter) url += '?entity=' + encodeURIComponent(currentFilter);
			ABC.api.get(url).then(function (res) {
				var items = res.data || [];
				if (!items.length) {
					ABC.clear(tableHost).appendChild(ui.empty('Trash is empty.'));
					return;
				}
				ABC.clear(tableHost).appendChild(ui.table([
					{ label: 'Type', render: function (r) { return ui.badge(r.entityType, 'info'); } },
					{ key: 'name', label: 'Name' },
					{ key: 'details', label: 'Details' },
					{ key: 'deletedAt', label: 'Deleted At', render: function (r) { return r.deletedAt ? r.deletedAt.substring(0, 16).replace('T', ' ') : '—'; } },
					{ label: 'Actions', render: function (r) {
						return el('div', { style: 'display:flex;gap:4px;' }, [
							ui.button('Restore', function () { restoreItem(r.entity, r.id); }, 'sm success'),
							ui.button('Delete', function () { purgeItem(r.entity, r.id); }, 'sm danger')
						]);
					} }
				], items));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}

		function restoreItem(entity, id) {
			ui.confirmDialog('Restore this ' + entity + '?', function () {
				ABC.api.post('trash/restore', { entity: entity, id: id }).then(function () {
					ABC.toast.success(entity + ' restored successfully');
					load();
				}).catch(function (e) { ABC.toast.error(e.message); });
			});
		}

		function purgeItem(entity, id) {
			ui.confirmDialog('Permanently delete this ' + entity + '? This cannot be undone.', function () {
				ABC.api.del('trash/purge/' + id + '?entity=' + encodeURIComponent(entity)).then(function () {
					ABC.toast.success(entity + ' permanently deleted');
					load();
				}).catch(function (e) { ABC.toast.error(e.message); });
			});
		}

		function emptyTrash() {
			ui.confirmDialog('Empty ALL trash? This permanently deletes ALL trashed records. This cannot be undone.', function () {
				ABC.api.del('trash/empty').then(function (res) {
					var d = res.data || {};
					ABC.toast.success(d.purged + ' records purged' + (d.skipped ? ', ' + d.skipped + ' protected' : ''));
					load();
				}).catch(function (e) { ABC.toast.error(e.message); });
			});
		}
	};
})(window, document);
