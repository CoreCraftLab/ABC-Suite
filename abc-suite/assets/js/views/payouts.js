(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.payouts = function (host) {
		var tableHost = el('div'); host.appendChild(tableHost);
		load();
		function load() {
			ABC.clear(tableHost).appendChild(ui.loading());
			ABC.api.get('payouts').then(function (res) {
				ABC.clear(tableHost).appendChild(ui.table([
					{ key: 'partnerName', label: 'Partner' }, { key: 'partnerType', label: 'Type' },
					{ key: 'entitledDisplay', label: 'Entitled' }, { key: 'paidDisplay', label: 'Paid' },
					{ key: 'balanceDisplay', label: 'Balance' },
					{ label: 'Status', render: function (r) {
						var tone = r.status === 'Settled' ? 'success' : r.status === 'Overpaid' ? 'danger' : 'warning';
						return ui.badge(r.status, tone);
					} },
					{ label: '', render: function (r) {
						return r.status === 'Pending' ? ui.button('Record Payout', function () { payoutForm(r); }, 'sm success') : el('span', {});
					} }
				], res.data));
			}).catch(function (e) { ABC.clear(tableHost).appendChild(ui.errorState(e.message)); });
		}
		function payoutForm(r) {
			var f = el('form', { 'class': 'abc-form-grid' });
			f.appendChild(ui.formField('Partner', el('input', { value: r.partnerName, disabled: true })));
			f.appendChild(ui.formField('Amount', el('input', { name: 'amount', type: 'number', step: '0.01', value: Number(r.balance.replace(/[^0-9.]/g, '')) })));
			f.appendChild(ui.formField('Method', ui.select('method', ['Bank Transfer', 'Cash', 'Cheque'], 'Bank Transfer')));
			f.appendChild(ui.formField('Paid On', el('input', { name: 'paidOn', type: 'date', value: new Date().toISOString().slice(0, 10) })));
			f.appendChild(ui.formField('Reference', el('input', { name: 'reference' })));
			var m = ui.modal({ title: 'Record Payout — ' + r.partnerName, body: f, actions: [
				el('button', { 'class': 'abc-btn', text: 'Cancel', onclick: function () { m.remove(); } }),
				el('button', { 'class': 'abc-btn abc-btn-success', text: 'Record', onclick: function () {
					var fd = new FormData(f); var data = {};
					fd.forEach(function (v, k) { data[k] = v; });
					data.partnerId = r.partnerId; data.amount = Number(data.amount || 0);
					ABC.api.post('payouts/record', data).then(function () { m.remove(); ABC.toast.success('Payout recorded'); load(); }).catch(function (e) { ABC.toast.error(e.message); });
				} })
			] });
			d.body.appendChild(m);
		}
	};
})(window, document);
