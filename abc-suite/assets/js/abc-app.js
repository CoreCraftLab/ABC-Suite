/* ABC Suite app shell: sidebar from REST, hash router, theme toggle, module views.
   Fixed: routing reliability, error handling, WordPress admin integration. */
(function (w, d) {
	'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	var root = d.getElementById('abc-suite-root');
	if (!root) { return; }
	ABC.root = root;

	var THEME_KEY = 'abc_suite_theme';
	var state = { groups: [], flat: [], current: null, page: 1, perPage: 25 };
	var shell = {};

	ABC.views = ABC.views || {};

	/* ---- Planned module fallback ---- */
	ABC.views._planned = function (host, mod) {
		host.appendChild(ui.card(mod.label, [el('p', { text: 'This module is not yet available.' })]));
	};

	/* ---- Shell ---- */
	function applyTheme(t) {
		root.setAttribute('data-theme', t);
		try { w.localStorage.setItem(THEME_KEY, t); } catch (e) { }
	}
	function savedTheme() {
		try { return w.localStorage.getItem(THEME_KEY) === 'light' ? 'light' : 'dark'; } catch (e) { return 'dark'; }
	}

	function buildSidebar() {
		var nav = ABC.clear(shell.nav);
		state.groups.forEach(function (g) {
			nav.appendChild(el('div', { 'class': 'abc-nav-group', text: g.label }));
			g.modules.forEach(function (m) {
				var link = el('a', {
					'class': 'abc-nav-item' + (state.current && state.current.id === m.id ? ' is-active' : ''),
					href: '#/' + m.id,
					'data-module': m.id,
					text: m.label
				});
				nav.appendChild(link);
			});
		});
	}

	function route() {
		var hash = w.location.hash || '#/dashboard';
		var id = hash.replace(/^#\/?/, '') || 'dashboard';
		var mod = null;

		for (var i = 0; i < state.flat.length; i++) {
			if (state.flat[i].id === id) { mod = state.flat[i]; break; }
		}
		if (!mod && state.flat.length > 0) { mod = state.flat[0]; }
		if (!mod) { return; }

		state.current = mod;
		shell.title.textContent = mod.label;
		shell.side.classList.remove('is-open');
		buildSidebar();

		var host = ABC.clear(shell.content);
		host.appendChild(ui.loading('Loading ' + mod.label + '…'));

		try {
			var viewFn = ABC.views[mod.id];
			if (viewFn) {
				ABC.clear(host);
				viewFn(host, mod);
			} else {
				ABC.clear(host);
				ABC.views._planned(host, mod);
			}
		} catch (e) {
			ABC.clear(host);
			host.appendChild(ui.errorState(e.message || 'Failed to load module.'));
			if (w.console) { console.error('ABC Suite route error:', e); }
		}
	}

	function buildShell() {
		ABC.clear(root);
		shell.nav = el('nav', { 'aria-label': 'ABC Suite', 'class': 'abc-nav' });
		shell.side = el('aside', { 'class': 'abc-sidebar' }, [
			el('div', { 'class': 'abc-brand', text: 'ABC Suite' }),
			shell.nav
		]);
		shell.title = el('h1', { 'class': 'abc-title' });
		shell.content = el('div', { 'class': 'abc-content' });
		var themeBtn = el('button', {
			'class': 'abc-btn abc-btn-sm', type: 'button', text: 'Theme',
			onclick: function () { applyTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'); }
		});
		var menuBtn = el('button', {
			'class': 'abc-btn abc-btn-sm abc-menu-btn', type: 'button', 'aria-label': 'Menu', text: '\u2630',
			onclick: function () { shell.side.classList.toggle('is-open'); }
		});
		root.appendChild(shell.side);
		root.appendChild(el('main', { 'class': 'abc-main' }, [
			el('header', { 'class': 'abc-topbar' }, [
				menuBtn, shell.title,
				el('span', { 'class': 'abc-spacer' }),
				el('span', { 'class': 'abc-muted', text: ABC.config.user || '' }),
				themeBtn
			]),
			shell.content
		]));
	}

	applyTheme(savedTheme());
	root.appendChild(ui.loading('Loading ABC Suite…'));

	ABC.api.get('modules').then(function (res) {
		var data = res && res.data ? res.data : res;
		state.groups = (data && data.groups) || [];
		state.flat = [];
		state.groups.forEach(function (g) {
			(g.modules || []).forEach(function (m) {
				state.flat.push(m);
			});
		});

		if (state.flat.length === 0) {
			ABC.clear(root).appendChild(ui.errorState('No modules available. Check your user permissions.'));
			return;
		}

		buildShell();
		w.addEventListener('hashchange', route);
		route();
	}).catch(function (e) {
		var msg = (e && e.message) ? e.message : 'Failed to connect to REST API.';
		ABC.clear(root).appendChild(ui.errorState(msg, function () { w.location.reload(); }));
		if (w.console) { console.error('ABC Suite init error:', e); }
	});
})(window, document);
