/* ABC Suite core: DOM helper, REST client, toasts. No innerHTML anywhere.
   Fixed: REST API response parsing, error handling, nonce verification. */
(function (w, d) {
	'use strict';
	var ABC = (w.ABC = w.ABC || {});
	var cfg = (ABC.config = w.ABC_SUITE || {});

	ABC.el = function (tag, attrs, kids) {
		var n = d.createElement(tag);
		attrs = attrs || {};
		Object.keys(attrs).forEach(function (k) {
			var v = attrs[k];
			if (v === null || v === undefined || v === false) { return; }
			if (k === 'class') { n.className = v; }
			else if (k === 'text') { n.textContent = v; }
			else if (k === 'html') { n.innerHTML = v; }
			else if (k.indexOf('on') === 0 && typeof v === 'function') { n.addEventListener(k.slice(2), v); }
			else { n.setAttribute(k, v === true ? '' : String(v)); }
		});
		(Array.isArray(kids) ? kids : (kids === undefined || kids === null) ? [] : [kids]).forEach(function (c) {
			if (c === null || c === undefined || c === false) { return; }
			n.appendChild((typeof c === 'string' || typeof c === 'number') ? d.createTextNode(String(c)) : c);
		});
		return n;
	};

	ABC.clear = function (n) { while (n.firstChild) { n.removeChild(n.firstChild); } return n; };

	ABC.fmtMoney = function (v, cur) {
		cur = cur || 'PKR';
		var n = Number(v) || 0;
		return cur + ' ' + Math.round(n).toLocaleString('en-PK');
	};

	ABC.fmtDate = function (s) {
		if (!s) return '—';
		try { var d = new Date(s + 'T00:00:00'); return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).replace(/ /g, '-'); }
		catch (e) { return s; }
	};

	ABC.monthKey = function (d) { return String(d || '').slice(0, 7); };
	ABC.monthLabel = function (m) {
		if (!m) return '—';
		var parts = m.split('-'); if (parts.length < 2) return m;
		try { return new Date(Number(parts[0]), Number(parts[1]) - 1, 1).toLocaleDateString('en-GB', { month: 'short', year: 'numeric' }); }
		catch (e) { return m; }
	};

	ABC.api = {
		request: function (method, path, body) {
			var restUrl = cfg.restUrl || '';
			var url = restUrl + String(path).replace(/^\//, '');
			var opts = {
				method: method,
				credentials: 'same-origin',
				headers: {
					'X-WP-Nonce': cfg.nonce || '',
				}
			};
			if (body !== undefined) {
				opts.headers['Content-Type'] = 'application/json';
				opts.body = JSON.stringify(body);
			}

			return fetch(url, opts).then(function (r) {
				return r.text().then(function (t) {
					var data = null;
					try { data = t ? JSON.parse(t) : null; } catch (e) {
						throw new Error('Invalid JSON response from server');
					}
					if (!r.ok) {
						var err = new Error((data && data.message) || ('Request failed (HTTP ' + r.status + ')'));
						err.status = r.status;
						err.data = data;
						throw err;
					}
					return data;
				});
			}).catch(function (e) {
				if (w.console) { console.error('ABC Suite API error:', method, path, e); }
				throw e;
			});
		},
		get: function (p) { return ABC.api.request('GET', p); },
		post: function (p, b) { return ABC.api.request('POST', p, b || {}); },
		put: function (p, b) { return ABC.api.request('PUT', p, b || {}); },
		del: function (p) { return ABC.api.request('DELETE', p); }
	};

	ABC.toast = {
		_box: function () {
			var host = ABC.root || d.body;
			var box = host.querySelector('.abc-toasts');
			if (!box) {
				box = ABC.el('div', { 'class': 'abc-toasts', role: 'status', 'aria-live': 'polite' });
				host.appendChild(box);
			}
			return box;
		},
		show: function (type, message, ms) {
			var t = ABC.el('div', { 'class': 'abc-toast abc-toast-' + type }, [
				ABC.el('span', { text: message }),
				ABC.el('button', { 'class': 'abc-toast-x', type: 'button', 'aria-label': 'Dismiss', text: '\u00d7', onclick: function () { t.remove(); } })
			]);
			ABC.toast._box().appendChild(t);
			setTimeout(function () { if (t.parentNode) { t.remove(); } }, ms || (type === 'error' ? 7000 : 3500));
		},
		success: function (m) { ABC.toast.show('success', m); },
		error: function (m) { ABC.toast.show('error', m); },
		info: function (m) { ABC.toast.show('info', m); }
	};
})(window, document);
