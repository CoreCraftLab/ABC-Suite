(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.integrations = function (host) {
		var tableHost = el('div'); host.appendChild(tableHost);
		host.appendChild(ui.button('+ Add Integration', function () { form(); }, 'primary'));
		load();
		function load() {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('integrations').then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'platform', label: 'Platform', render: function (r) { return r.platform.charAt(0).toUpperCase() + r.platform.slice(1); } },
					{ key: 'storeName', label: 'Store' },
					{ label: 'Enabled', render: function (r) { return r.enabled ? ui.badge('Yes', 'success') : ui.badge('No', 'muted'); } },
					{ key: 'lastSync', label: 'Last Sync' },
					{ label: '', render: function (r) { return ui.button('Remove', function () { del(r.id); }, 'sm danger'); } }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
		function form() {
			var f = el('form', { 'class': 'abc-form-grid' });
			f.appendChild(ui.formField('Platform', ui.select('platform', [{ value: 'woocommerce', label: 'WooCommerce' }, { value: 'shopify', label: 'Shopify' }], 'woocommerce')));
			f.appendChild(ui.formField('Store Name', el('input', { name: 'storeName' })));
			f.appendChild(ui.formField('Enabled', el('input', { name: 'enabled', type: 'checkbox' })));
			var m = ui.modal({ title: 'Add Integration', body: f, actions: [
				el('button', { 'class': 'abc-btn', text: 'Cancel', onclick: function () { m.remove(); } }),
				el('button', { 'class': 'abc-btn abc-btn-primary', text: 'Save', onclick: function () {
					var fd = new FormData(f); var data = {};
					fd.forEach(function (v, k) { data[k] = v; });
					data.enabled = fd.get('enabled') ? true : false;
					data.credentials = { shop_url: data.shop_url, access_token: data.access_token, secret: data.secret };
					ABC.api.post('integrations', data).then(function () { m.remove(); ABC.toast.success('Saved'); load(); }).catch(function (e) { ABC.toast.error(e.message); });
				} })
			] });
			d.body.appendChild(m);
		}
		function del(id) { ui.confirmDialog('Remove this integration?', function () { ABC.api.del('integrations/' + id).then(function () { ABC.toast.success('Removed'); load(); }).catch(function (e) { ABC.toast.error(e.message); }); }); }
	};
})(window, document);
