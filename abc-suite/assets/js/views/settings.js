(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.settings = function (host) {
		ABC.api.get('settings').then(function (res) {
			var s = res.data;
			var f = el('form', { 'class': 'abc-form-grid' });

			f.appendChild(ui.formField('Company Name', el('input', { name: 'company_name', value: s.company_name || '' })));
			f.appendChild(ui.formField('Tagline', el('input', { name: 'company_tagline', value: s.company_tagline || '' })));
			f.appendChild(ui.formField('Company Email', el('input', { name: 'company_email', type: 'email', value: s.company_email || '' })));
			f.appendChild(ui.formField('Company Phone', el('input', { name: 'company_phone', value: s.company_phone || '' })));
			f.appendChild(ui.formField('Address', el('input', { name: 'company_address1', value: s.company_address1 || '' })));
			f.appendChild(ui.formField('City', el('input', { name: 'company_city', value: s.company_city || '' })));
			f.appendChild(ui.formField('Country', el('input', { name: 'company_country', value: s.company_country || '' })));
			f.appendChild(ui.formField('Website', el('input', { name: 'company_website', value: s.company_website || '' })));

			f.appendChild(ui.formField('Base Currency', ui.select('base_currency', ['PKR', 'USD', 'EUR', 'GBP'], s.base_currency)));
			f.appendChild(ui.formField('Display Currency', ui.select('display_currency', ['PKR', 'USD', 'EUR', 'GBP'], s.display_currency)));
			f.appendChild(ui.formField('Decimal Precision', ui.select('decimal_precision', ['2', '4'], s.decimal_precision || '4')));

			var rateInput = el('input', { name: 'usd_pkr_rate', type: 'number', step: '0.01', value: s.usd_pkr_rate || 280, min: 0.01 });
			f.appendChild(el('div', { 'class': 'abc-form-field', style: 'grid-column:1/-1;' }, [
				el('label', { text: 'USD to PKR Exchange Rate', style: 'font-weight:700;color:var(--abc-text);' }),
				rateInput,
				el('div', { style: 'font-size:12px;color:var(--abc-text-muted);margin-top:4px;', text: 'Used for USD/PKR price conversion in Products. Changing this does not affect historical orders.' })
			]));

			f.appendChild(ui.formField('Trash Purge (days)', el('input', { name: 'trash_purge_days', type: 'number', value: s.trash_purge_days || 30 })));
			f.appendChild(ui.formField('Test Mode', el('input', { name: 'test_mode', type: 'checkbox', checked: s.test_mode === '1' })));

			host.appendChild(ui.card('Settings', [f], el('div', { style: 'display:flex;justify-content:flex-end;' }, [
				ui.button('Save Settings', function () {
					var fd = new FormData(f);
					var data = {};
					fd.forEach(function (v, k) { data[k] = v; });
					var rate = parseFloat(data.usd_pkr_rate);
					if (isNaN(rate) || rate <= 0) {
						ABC.toast.error('Exchange rate must be greater than zero');
						return;
					}
					ABC.api.put('settings', data).then(function () {
						ABC.toast.success('Settings saved');
					}).catch(function (e) { ABC.toast.error(e.message); });
				}, 'primary')
			])));
		}).catch(function (e) { host.appendChild(ui.errorState(e.message)); });
	};
})(window, document);
