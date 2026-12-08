/* ABC Suite app shell: sidebar from REST, hash router, theme toggle, module views. */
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
		host.appendChild(ui.card(mod.label, [el('p', { text: 'This module is loading…' })]));
	};

	/* ---- Shell ---- */
	function applyTheme(t) { root.setAttribute('data-theme', t); try { w.localStorage.setItem(THEME_KEY, t); } catch (e) { } }
	function savedTheme() { try { return w.localStorage.getItem(THEME_KEY) === 'light' ? 'light' : 'dark'; } catch (e) { return 'dark'; } }

	function buildSidebar() {
		var nav = ABC.clear(shell.nav);
		state.groups.forEach(function (g) {
			nav.appendChild(el('div', { 'class': 'abc-nav-group', text: g.label }));
			g.modules.forEach(function (m) {
				nav.appendChild(el('a', {
					'class': 'abc-nav-item' + (state.current && state.current.id === m.id ? ' is-active' : ''),
					href: '#/' + m.id,
					'aria-current': state.current && state.current.id === m.id ? 'page' : null,
					text: m.label
				}));
			});
		});
	}

	function route() {
		var id = (w.location.hash.replace(/^#\/?/, '') || 'dashboard');
		var mod = state.flat.filter(function (m) { return m.id === id; })[0] || state.flat[0];
		if (!mod) { return; }
		state.current = mod;
		shell.title.textContent = mod.label;
		shell.side.classList.remove('is-open');
		buildSidebar();
		var host = ABC.clear(shell.content);
		try {
			var viewFn = ABC.views[mod.id] || function (h) { ABC.views._planned(h, mod); };
			viewFn(host, mod);
		} catch (e) { host.appendChild(ui.errorState(e.message)); ABC.toast.error(e.message); }
	}

	function buildShell() {
		ABC.clear(root);
		shell.nav = el('nav', { 'aria-label': 'ABC Suite' });
		shell.side = el('aside', { 'class': 'abc-sidebar' }, [el('div', { 'class': 'abc-brand', text: 'ABC Suite' }), shell.nav]);
		shell.title = el('h1', { 'class': 'abc-title' });
		shell.content = el('div', { 'class': 'abc-content' });
		var themeBtn = el('button', { 'class': 'abc-btn abc-btn-sm', type: 'button', text: 'Theme', onclick: function () { applyTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'); } });
		var menuBtn = el('button', { 'class': 'abc-btn abc-btn-sm abc-menu-btn', type: 'button', 'aria-label': 'Menu', text: '\u2630', onclick: function () { shell.side.classList.toggle('is-open'); } });
		root.appendChild(shell.side);
		root.appendChild(el('main', { 'class': 'abc-main' }, [
			el('header', { 'class': 'abc-topbar' }, [menuBtn, shell.title, el('span', { 'class': 'abc-spacer' }), el('span', { 'class': 'abc-muted', text: ABC.config.user || '' }), themeBtn]),
			shell.content
		]));
	}

	applyTheme(savedTheme());
	root.appendChild(ui.loading('Loading ABC Suite…'));
	ABC.api.get('modules').then(function (res) {
		state.groups = (res.data && res.data.groups) || [];
		state.flat = state.groups.reduce(function (a, g) { return a.concat(g.modules); }, []);
		buildShell();
		w.addEventListener('hashchange', route);
		route();
	}).catch(function (e) {
		ABC.clear(root).appendChild(ui.errorState(e.message, function () { w.location.reload(); }));
	});
})(window, document);
