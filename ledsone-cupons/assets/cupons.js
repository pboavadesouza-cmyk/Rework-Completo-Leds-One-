(function () {
	'use strict';

	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}
		return new Promise(function (resolve, reject) {
			var t = document.createElement('textarea');
			t.value = text;
			t.setAttribute('readonly', '');
			t.style.position = 'fixed';
			t.style.opacity = '0';
			document.body.appendChild(t);
			t.select();
			var ok = false;
			try { ok = document.execCommand('copy'); } catch (e) {}
			document.body.removeChild(t);
			ok ? resolve() : reject();
		});
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-lo-cp-copy]');
		if (!btn) return;
		var code = btn.getAttribute('data-lo-cp-copy');
		var label = btn.querySelector('span');
		var original = label ? label.textContent : '';
		copyText(code).then(function () {
			btn.classList.add('is-done');
			if (label) label.textContent = 'Copiado!';
			setTimeout(function () {
				btn.classList.remove('is-done');
				if (label) label.textContent = original;
			}, 2600);
		}, function () {
			if (label) label.textContent = code;
		});
	});

	function hasCookie(name) {
		return document.cookie.split('; ').some(function (c) { return c.indexOf(name + '=') === 0; });
	}

	function read(store, key) {
		try { return window[store].getItem(key); } catch (e) { return null; }
	}

	function write(store, key) {
		try { window[store].setItem(key, '1'); } catch (e) {}
	}

	function init() {
		var dock = document.getElementById('lo-cp-dock');
		var tip = document.getElementById('lo-cp-tip');
		if (!dock || !tip) return;

		var cfg = {};
		try { cfg = JSON.parse(dock.getAttribute('data-cfg') || '{}'); } catch (e) {}

		var name = cfg.cookie || 'lo_cp_cliente';
		var buyer = cfg.buyer || hasCookie(name) || read('localStorage', name) === '1';
		var closed = read('sessionStorage', 'lo_cp_fechado') === '1';

		if (!cfg.force && (buyer || cfg.applied || closed)) return;

		function onKey(e) {
			if (e.key === 'Escape') hide();
		}

		function hide() {
			tip.hidden = true;
			write('sessionStorage', 'lo_cp_fechado');
			document.removeEventListener('keydown', onKey);
		}

		tip.querySelector('.lo-cp-tip-x').addEventListener('click', hide);
		setTimeout(function () {
			tip.hidden = false;
			document.addEventListener('keydown', onKey);
		}, 1800);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
