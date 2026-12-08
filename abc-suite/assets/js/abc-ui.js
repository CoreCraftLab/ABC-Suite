/* ABC Suite UI components: card, KPI, table, modal, forms, pagination.
   Fixed: modal append target, form field creation, event handling. */
(function (w, d) {
	'use strict';
	var ABC = w.ABC, el = ABC.el;
	var ui = (ABC.ui = {});

	ui.card = function (title, kids, actions) {
		return el('section', { 'class': 'abc-card' }, [
			(title || actions) ? el('header', { 'class': 'abc-card-head' }, [title ? el('h2', { text: title }) : null, actions || null]) : null
		].concat(kids || []));
	};

	ui.kpi = function (label, value, hint, tone) {
		return el('div', { 'class': 'abc-kpi' + (tone ? ' abc-tone-' + tone : '') }, [
			el('div', { 'class': 'abc-kpi-label', text: label }),
			el('div', { 'class': 'abc-kpi-value', text: String(value) }),
			hint ? el('div', { 'class': 'abc-kpi-hint', text: hint }) : null
		]);
	};

	ui.badge = function (text, tone) { return el('span', { 'class': 'abc-badge abc-tone-' + (tone || 'info'), text: text }); };

	ui.statusBadge = function (status) {
		var tones = { 'Delivered': 'success', 'Shipped': 'info', 'Pending': 'warning', 'Cancelled': 'danger', 'Returned': 'danger', 'Paid': 'success', 'Partial': 'warning', 'Unpaid': 'danger', 'Active': 'success', 'Inactive': 'danger' };
		return ui.badge(status, tones[status] || 'info');
	};

	ui.table = function (columns, rows, emptyText) {
		if (!rows || !rows.length) { return el('div', { 'class': 'abc-empty', text: emptyText || 'No records found.' }); }
		var head = el('tr', {}, columns.map(function (c) { return el('th', { scope: 'col', text: c.label }); }));
		var body = rows.map(function (r) {
			return el('tr', {}, columns.map(function (c) {
				var v = c.render ? c.render(r) : r[c.key];
				return el('td', {}, (v instanceof Node) ? [v] : [String(v === undefined || v === null ? '' : v)]);
			}));
		});
		return el('div', { 'class': 'abc-table-wrap' }, el('table', { 'class': 'abc-table' }, [el('thead', {}, head), el('tbody', {}, body)]));
	};

	ui.modal = function (opts) {
		var modal = el('div', { 'class': 'abc-modal-back' }, [
			el('div', { 'class': 'abc-modal' }, [
				el('header', { 'class': 'abc-modal-head' }, [
					el('h2', { text: opts.title || '' }),
					el('button', { 'class': 'abc-btn abc-btn-sm', type: 'button', text: '\u00d7', onclick: function () { modal.remove(); } })
				]),
				el('div', { 'class': 'abc-modal-body' }, [opts.body].concat(opts.actions ? [el('div', { 'class': 'abc-toolbar' }, opts.actions)] : []))
			])
		]);
		return modal;
	};

	/* Append modal to ABC.root (the .abc-suite element) so CSS variables apply. */
	ui.showModal = function (modal) {
		var host = ABC.root || d.body;
		host.appendChild(modal);
		return modal;
	};

	ui.formField = function (label, input) {
		return el('div', { 'class': 'abc-form-field' }, [el('label', { text: label }), input]);
	};

	ui.input = function (name, value, type) {
		return el('input', { name: name, value: value || '', type: type || 'text' });
	};

	ui.select = function (name, options, selected) {
		var s = el('select', { name: name });
		options.forEach(function (o) {
			var val = typeof o === 'object' ? o.value : o;
			var label = typeof o === 'object' ? o.label : o;
			s.appendChild(el('option', { value: val, selected: val === selected ? true : null, text: label }));
		});
		return s;
	};

	ui.textarea = function (name, value) {
		return el('textarea', { name: name, text: value || '' });
	};

	ui.toolbar = function (kids) {
		return el('div', { 'class': 'abc-toolbar' }, kids);
	};

	ui.searchInput = function (placeholder, oninput) {
		return el('input', { 'class': 'abc-search-input', placeholder: placeholder || 'Search…', oninput: oninput });
	};

	ui.button = function (text, onclick, variant) {
		return el('button', { 'class': 'abc-btn' + (variant ? ' abc-btn-' + variant : ''), type: 'button', text: text, onclick: onclick });
	};

	ui.loading = function (text) { return el('div', { 'class': 'abc-loading', text: text || 'Loading…' }); };
	ui.empty = function (text) { return el('div', { 'class': 'abc-empty', text: text || 'No records found.' }); };
	ui.errorState = function (msg, retry) {
		return el('div', { 'class': 'abc-error-state' }, [
			el('p', { text: msg }),
			retry ? el('button', { 'class': 'abc-btn abc-btn-sm', type: 'button', text: 'Retry', onclick: retry }) : null
		]);
	};

	ui.pagination = function (total, page, perPage, onChange) {
		var totalPages = Math.ceil(total / perPage);
		if (totalPages <= 1) return el('div', { 'class': 'abc-pagination' });
		return el('div', { 'class': 'abc-pagination' }, [
			el('button', { 'class': 'abc-btn abc-btn-sm', type: 'button', text: '\u2039', disabled: page <= 1, onclick: function () { onChange(page - 1); } }),
			el('span', { 'class': 'abc-muted', text: 'Page ' + page + ' of ' + totalPages + ' (' + total + ' records)' }),
			el('button', { 'class': 'abc-btn abc-btn-sm', type: 'button', text: '\u203a', disabled: page >= totalPages, onclick: function () { onChange(page + 1); } })
		]);
	};

	ui.confirmDialog = function (message, onConfirm) {
		var m = ui.modal({
			title: 'Confirm',
			body: el('p', { text: message }),
			actions: [
				el('button', { 'class': 'abc-btn', type: 'button', text: 'Cancel', onclick: function () { m.remove(); } }),
				el('button', { 'class': 'abc-btn abc-btn-danger', type: 'button', text: 'Confirm', onclick: function () { m.remove(); onConfirm(); } })
			]
		});
		ui.showModal(m);
	};
})(window, document);
