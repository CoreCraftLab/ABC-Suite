(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.audit = function (host) {
		var search = '';
		host.appendChild(ui.toolbar([ui.searchInput('Search audit log…', function (e) { search = e.target.value; load(); }), el('span', { 'class': 'abc-spacer' })]));
		var tableHost = el('div'); host.appendChild(tableHost);
		load();
		function load() {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('audit?perPage=50' + (search ? '&search=' + encodeURIComponent(search) : '')).then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'createdAt', label: 'Time' },
					{ key: 'actorName', label: 'User' },
					{ key: 'action', label: 'Action', render: function (r) { return ui.badge(r.action, 'info'); } },
					{ key: 'entity', label: 'Entity' },
					{ key: 'description', label: 'Description' }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
	};
})(window, document);
