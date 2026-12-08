(function (w, d) { 'use strict';
	var ABC = w.ABC, el = ABC.el, ui = ABC.ui;
	ABC.views = ABC.views || {};
	ABC.views.backup = function (host) {
		host.appendChild(ui.card('Backup & Restore', [
			el('p', { text: 'Export the entire ABC Suite database as a JSON file, or restore from a previous backup.' }),
			ui.button('Export Full Backup', function () { exportData(); }, 'primary'),
			el('span', { text: ' ' }),
			ui.button('Restore from Backup', function () { restoreForm(); }, 'success')
		]));
		host.appendChild(ui.card('Import from Original App', [
			el('p', { text: 'Import data from the original ABC Suite HTML app JSON export.' }),
			ui.button('Import Data', function () { importForm(); }, 'primary')
		]));
		function exportData() {
			ABC.api.get('backup/export').then(function (res) {
				var blob = new Blob([JSON.stringify(res.data, null, 2)], { type: 'application/json' });
				var url = URL.createObjectURL(blob);
				var a = el('a', { href: url, download: 'abc-suite-backup-' + new Date().toISOString().slice(0, 10) + '.json' });
				d.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
				ABC.toast.success('Backup exported');
			}).catch(function (e) { ABC.toast.error(e.message); });
		}
		function restoreForm() {
			var input = el('input', { type: 'file', accept: '.json' });
			input.onchange = function () {
				var file = input.files[0]; if (!file) return;
				var reader = new FileReader();
				reader.onload = function () {
					try {
						var data = JSON.parse(reader.result);
						ui.confirmDialog('Restore from this backup? Current data will be replaced.', function () {
							ABC.api.post('backup/restore', data).then(function (r) {
								ABC.toast.success('Restored ' + r.data.imported + ' records');
							}).catch(function (e) { ABC.toast.error(e.message); });
						});
					} catch (e) { ABC.toast.error('Invalid backup file'); }
				};
				reader.readAsText(file);
			};
			var restoreModal = ui.modal({ title: 'Restore Backup', body: el('div', {}, [input]), actions: [el('button', { 'class': 'abc-btn', text: 'Close', onclick: function () { restoreModal.remove(); } })] }); ui.showModal(restoreModal);
		}
		function importForm() {
			var input = el('input', { type: 'file', accept: '.json' });
			input.onchange = function () {
				var file = input.files[0]; if (!file) return;
				var reader = new FileReader();
				reader.onload = function () {
					try {
						var data = JSON.parse(reader.result);
						ABC.api.post('import/preview', { data: data }).then(function (res) {
							var preview = res.data;
							var body = el('div', {}, [
								el('p', { text: 'Detected records:' }),
								ui.table([{ key: 'key', label: 'Type' }, { label: 'Count', render: function (r) { return preview.detected[r.key] || 0; } }],
									Object.keys(preview.detected).map(function (k) { return { key: k }; })),
								el('p', { text: 'Duplicates found: ' + preview.duplicates }),
							]);
							var m = ui.modal({ title: 'Import Preview', body: body, actions: [
								el('button', { 'class': 'abc-btn', text: 'Cancel', onclick: function () { m.remove(); } }),
								el('button', { 'class': 'abc-btn abc-btn-primary', text: 'Merge Import', onclick: function () {
									ABC.api.post('import/commit', { data: data, mode: 'merge' }).then(function (r) { m.remove(); ABC.toast.success('Imported ' + r.data.imported + ' records'); }).catch(function (e) { ABC.toast.error(e.message); });
								} }),
								el('button', { 'class': 'abc-btn abc-btn-danger', text: 'Replace Import', onclick: function () {
									ui.confirmDialog('Replace mode will delete existing data. Continue?', function () {
										ABC.api.post('import/commit', { data: data, mode: 'replace' }).then(function (r) { m.remove(); ABC.toast.success('Imported ' + r.data.imported + ' records'); }).catch(function (e) { ABC.toast.error(e.message); });
									});
								} })
							] });
							ui.showModal(m);
						}).catch(function (e) { ABC.toast.error(e.message); });
					} catch (e) { ABC.toast.error('Invalid JSON file'); }
				};
				reader.readAsText(file);
			};
			var importModal = ui.modal({ title: 'Import from Original App', body: el('div', {}, [input]), actions: [el('button', { 'class': 'abc-btn', text: 'Close', onclick: function () { importModal.remove(); } })] }); ui.showModal(importModal);
		}
	};
})(window, document);
