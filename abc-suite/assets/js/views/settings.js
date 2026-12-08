(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.settings = function (host) {
		ABC.api.get('settings').then(function (res) {
			var s = res.data;
			var f = el('form', { 'class': 'abc-form-grid' });
			f.appendChild(ui.formField('Company Name', el('input', { name: 'company_name', value: s.company_name || '' })));
			f.appendChild(ui.formField('Tagline', el('input', { name: 'company_tagline', value: s.company_tagline || '' })));
			f.appendChild(ui.formField('Base Currency', ui.select('base_currency', ['PKR', 'USD', 'EUR', 'GBP'], s.base_currency)));
			f.appendChild(ui.formField('Display Currency', ui.select('display_currency', ['PKR', 'USD', 'EUR', 'GBP'], s.display_currency)));
			f.appendChild(ui.formField('Decimal Precision', ui.select('decimal_precision', ['2', '4'], s.decimal_precision || '4')));
			f.appendChild(ui.formField('Trash Purge (days)', el('input', { name: 'trash_purge_days', type: 'number', value: s.trash_purge_days || 30 })));
			f.appendChild(ui.formField('Test Mode', el('input', { name: 'test_mode', type: 'checkbox', checked: s.test_mode === '1' })));
			f.appendChild(ui.formField('Company Email', el('input', { name: 'company_email', type: 'email', value: s.company_email || '' })));
			f.appendChild(ui.formField('Company Phone', el('input', { name: 'company_phone', value: s.company_phone || '' })));
			f.appendChild(ui.formField('Company Address', el('input', { name: 'company_address1', value: s.company_address1 || '' })));
			f.appendChild(ui.formField('City', el('input', { name: 'company_city', value: s.company_city || '' })));
			f.appendChild(ui.formField('Country', el('input', { name: 'company_country', value: s.company_country || '' })));
			f.appendChild(ui.formField('Website', el('input', { name: 'company_website', value: s.company_website || '' })));
			var m = ui.card('Settings', [f], el('div', {}, [ui.button('Save Settings', function () {
				var fd = new FormData(f); var data = {};
				fd.forEach(function (v, k) { data[k] = v; });
				ABC.api.put('settings', data).then(function () { ABC.toast.success('Settings saved'); }).catch(function (e) { ABC.toast.error(e.message); });
			}, 'primary')]));
			host.appendChild(m);
		}).catch(function (e) { host.appendChild(ui.errorState(e.message)); });
	};
})(window, document);
