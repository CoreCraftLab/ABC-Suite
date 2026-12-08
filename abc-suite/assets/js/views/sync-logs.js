(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views['sync-logs'] = function (host) {
		var tableHost = el('div'); host.appendChild(tableHost);
		ABC.clear(tableHost).appendChild(ui.loading());
		ABC.api.get('sync-logs').then(function (res) {
			ABC.clear(tableHost).appendChild(ui.table([
				{ key: 'createdAt', label: 'Time' }, { key: 'platform', label: 'Platform' },
				{ key: 'action', label: 'Action' }, { key: 'externalId', label: 'External ID' },
				{ label: 'Status', render: function (r) {
					var tone = r.status === 'ok' ? 'success' : r.status === 'skipped' ? 'warning' : 'danger';
					return ui.badge(r.status, tone);
				} },
				{ key: 'message', label: 'Message' }
			], res.data));
		}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
	};
})(window, document);
