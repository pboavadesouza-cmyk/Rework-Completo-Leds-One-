/* LEDS ONE — novo visual. Sem requisições externas; a compra é feita pelo WooCommerce. */
(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	var cfg = window.LO_RD || {};

	/* Aviso rápido (toast) */
	var toastTimer;
	function notify(text, linkText, linkHref) {
		var t = $('#lo-toast');
		if (!t) return;
		t.textContent = text;
		if (linkText && linkHref) {
			var a = document.createElement('a');
			a.href = linkHref;
			a.textContent = linkText;
			t.appendChild(document.createTextNode(' '));
			t.appendChild(a);
		}
		t.classList.add('lo-visible');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { t.classList.remove('lo-visible'); }, 4000);
	}

	/* Produto adicionado ao carrinho (evento padrão do WooCommerce) */
	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart', function () {
			notify('Produto adicionado ao carrinho.', 'Ver carrinho →', cfg.cartUrl || '/carrinho/');
		});
	}

	/* Menu "Todas as categorias" */
	var depButton = $('.lo-department-button'), deps = $('#lo-departments');
	function closeDeps() { if (deps) { deps.hidden = true; depButton.setAttribute('aria-expanded', 'false'); } }
	if (depButton && deps) {
		depButton.addEventListener('click', function () {
			var open = depButton.getAttribute('aria-expanded') !== 'true';
			depButton.setAttribute('aria-expanded', String(open));
			deps.hidden = !open;
		});
		document.addEventListener('click', function (e) { if (!e.target.closest('.lo-nav')) closeDeps(); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDeps(); });
	}

	/* Celular: barra compacta ao rolar (menu, logo, busca e carrinho) */
	var siteHeader = $('.lo-site-header'), mini = $('.lo-mini-bar');
	if (siteHeader && mini) {
		var ticking = false;
		var onScroll = function () {
			if (ticking) return; ticking = true;
			requestAnimationFrame(function () {
				document.body.classList.toggle('lo-show-mini', siteHeader.getBoundingClientRect().bottom < 0);
				ticking = false;
			});
		};
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
		$('.lo-mini-search', mini).addEventListener('click', function () {
			window.scrollTo({ top: 0, behavior: reduced.matches ? 'auto' : 'smooth' });
			setTimeout(function () { var q = $('#lo-q'); if (q) q.focus(); }, reduced.matches ? 0 : 450);
		});
		$('.lo-mini-cats', mini).addEventListener('click', function (e) {
			e.stopPropagation();
			if (depButton && deps) { deps.hidden = false; depButton.setAttribute('aria-expanded', 'true'); }
		});
	}

	/* Voltar ao topo */
	$$('.lo-back-top').forEach(function (a) {
		a.addEventListener('click', function (e) { e.preventDefault(); window.scrollTo({ top: 0, behavior: reduced.matches ? 'auto' : 'smooth' }); });
	});

	/* Copiar cupom */
	var copyBtn = $('#lo-copy-coupon');
	if (copyBtn) {
		copyBtn.addEventListener('click', function () {
			var input = $('#lo-coupon-code'), code = input.value, fb = $('#lo-coupon-feedback');
			function done(ok) {
				fb.textContent = ok ? 'Cupom copiado! Cole ' + code + ' ao finalizar a compra.' : 'Selecione e copie o código ' + code + ' para usar no carrinho.';
				copyBtn.textContent = ok ? 'Copiado ✓' : 'Copiar cupom';
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(code).then(function () { done(true); }, function () { input.select(); done(false); });
			} else { input.select(); done(false); }
		});
	}

	/* Vitrine da home: filtros, ordenação e "mostrar mais" — tudo sobre os produtos reais já na página */
	var grid = $('#lo-products');
	if (grid) {
		var cards = $$('.lo-product', grid), filter = 'Todos', sort = 'featured', page = 12, shown = page;
		var moreBtn = $('#lo-show-more'), count = $('#lo-results-count');
		function matches(c) { return filter === 'Todos' || (c.dataset.filters || '').split('|').indexOf(filter) !== -1; }
		function render() {
			var list = cards.filter(matches);
			var key = { low: function (a, b) { return a.dataset.price - b.dataset.price; }, high: function (a, b) { return b.dataset.price - a.dataset.price; }, discount: function (a, b) { return b.dataset.discount - a.dataset.discount; } }[sort];
			list.sort(key || function (a, b) { return a.dataset.order - b.dataset.order; });
			cards.forEach(function (c) { c.hidden = true; });
			list.forEach(function (c, i) { grid.appendChild(c); c.hidden = i >= shown; c.style.setProperty('--index', i % 12); });
			if (moreBtn) moreBtn.hidden = list.length <= shown;
			if (count) count.textContent = list.length + (list.length === 1 ? ' produto' : ' produtos');
			$$('[data-filter]').forEach(function (b) { var on = b.dataset.filter === filter; b.classList.toggle('lo-selected', on); b.setAttribute('aria-pressed', String(on)); });
		}
		$$('[data-filter]').forEach(function (b) { b.addEventListener('click', function () { filter = b.dataset.filter; shown = page; render(); }); });
		var sortSel = $('#lo-sort');
		if (sortSel) sortSel.addEventListener('change', function () { sort = sortSel.value; shown = page; render(); });
		if (moreBtn) moreBtn.addEventListener('click', function () { shown += page; render(); });
		render();
	}

	/* Carrossel da home */
	var hero = $('.lo-hero');
	if (hero) {
		var slides = $$('.lo-slide', hero), idx = 0, playing = !reduced.matches, hovering = false, focused = false;
		var playBtn = $('.lo-play-toggle', hero);
		function updatePlay() { playBtn.textContent = playing ? 'Ⅱ' : '▶'; playBtn.setAttribute('aria-label', playing ? 'Pausar carrossel' : 'Reproduzir carrossel'); }
		function setSlide(n, announce) {
			idx = (n + slides.length) % slides.length;
			slides.forEach(function (el, i) { el.hidden = i !== idx; el.classList.toggle('lo-active', i === idx); });
			$$('[data-go]', hero).forEach(function (b, i) { if (i === idx) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current'); });
			if (announce) $('#lo-slide-status').textContent = slides[idx].getAttribute('aria-label');
		}
		function manual(n) { playing = false; updatePlay(); setSlide(n, true); }
		$('.lo-previous', hero).addEventListener('click', function () { manual(idx - 1); });
		$('.lo-next', hero).addEventListener('click', function () { manual(idx + 1); });
		$$('[data-go]', hero).forEach(function (b) { b.addEventListener('click', function () { manual(Number(b.dataset.go)); }); });
		playBtn.addEventListener('click', function () { playing = !playing; updatePlay(); });
		hero.addEventListener('mouseenter', function () { hovering = true; });
		hero.addEventListener('mouseleave', function () { hovering = false; });
		hero.addEventListener('focusin', function () { focused = true; });
		hero.addEventListener('focusout', function (e) { focused = hero.contains(e.relatedTarget); });
		hero.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); manual(idx + (e.key === 'ArrowRight' ? 1 : -1)); } });
		var tx, ty;
		hero.addEventListener('touchstart', function (e) { tx = e.changedTouches[0].clientX; ty = e.changedTouches[0].clientY; }, { passive: true });
		hero.addEventListener('touchend', function (e) { var dx = e.changedTouches[0].clientX - tx, dy = e.changedTouches[0].clientY - ty; if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) manual(idx + (dx < 0 ? 1 : -1)); }, { passive: true });
		setInterval(function () { if (playing && !hovering && !focused && !document.hidden) setSlide(idx + 1); }, 7000);
		updatePlay();
		lightField(hero);
	}

	/* Campo de luz decorativo do banner (sem requisições, pausa fora da tela) */
	function lightField(host) {
		var canvas = document.createElement('canvas');
		canvas.className = 'lo-energy-canvas';
		canvas.setAttribute('aria-hidden', 'true');
		host.insertBefore(canvas, host.firstChild);
		var ctx = canvas.getContext('2d');
		if (!ctx) return;
		var fine = window.matchMedia('(pointer:fine)');
		var button = document.createElement('button');
		button.type = 'button'; button.className = 'lo-effects-toggle'; button.textContent = 'Pausar efeitos'; button.setAttribute('aria-pressed', 'false');
		$('.lo-carousel-bottom', host).insertBefore(button, $('.lo-carousel-bottom', host).firstChild);
		var w = 1, h = 1, raf = 0, last = 0, time = 0, visible = true, paused = reduced.matches, px = .72, py = .48, txp = .72, typ = .48, paths = [];
		function rand(n) { var v = Math.sin(n * 127.1 + 311.7) * 43758.5453; return v - Math.floor(v); }
		function resize() {
			var r = host.getBoundingClientRect(); w = r.width; h = r.height;
			var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
			canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr); ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			paths = Array.from({ length: w < 600 ? 8 : 14 }, function (_, i) { var y = 45 + rand(i + 1) * (h - 100), x = w * (.43 + rand(i + 20) * .35), end = w + 40; return { points: [{ x: x - 180, y: y + 85 }, { x: x, y: y + 85 }, { x: x + 85, y: y }, { x: end, y: y }], phase: rand(i + 50), speed: 35 + rand(i + 80) * 25 }; });
			draw();
		}
		function trace(points) { ctx.beginPath(); points.forEach(function (p, i) { if (i) ctx.lineTo(p.x, p.y); else ctx.moveTo(p.x, p.y); }); }
		function pointAt(points, d) { for (var i = 1; i < points.length; i++) { var a = points[i - 1], b = points[i], len = Math.hypot(b.x - a.x, b.y - a.y); if (d <= len) return { x: a.x + (b.x - a.x) * d / len, y: a.y + (b.y - a.y) * d / len }; d -= len; } return points[points.length - 1]; }
		function draw() {
			ctx.clearRect(0, 0, w, h);
			var cx = w * (w < 600 ? .58 : .76) + (px - .72) * 30, cy = h * .47 + (py - .48) * 20, r = Math.min(w * .45, h * .56);
			var halo = ctx.createRadialGradient(cx, cy, 4, cx, cy, r * 1.65);
			halo.addColorStop(0, 'rgba(127,224,64,.15)'); halo.addColorStop(.55, 'rgba(79,173,51,.065)'); halo.addColorStop(1, 'rgba(79,173,51,0)');
			ctx.fillStyle = halo; ctx.fillRect(0, 0, w, h);
			for (var k = 0; k < 4; k++) {
				ctx.save(); ctx.translate(cx, cy); ctx.scale(1, .6); ctx.rotate(time * .025 * (k % 2 ? -1 : 1) + k * .55);
				ctx.beginPath(); ctx.ellipse(0, 0, r * (.74 + k * .14), r * (.74 + k * .14), 0, .3, Math.PI * 1.7);
				ctx.strokeStyle = k === 0 ? 'rgba(174,244,112,.3)' : 'rgba(122,193,81,.12)'; ctx.lineWidth = k === 0 ? 1.2 : .7; ctx.stroke();
				ctx.beginPath(); ctx.ellipse(0, 0, r * (.74 + k * .14), r * (.74 + k * .14), 0, time * .35 + k, time * .35 + k + .15);
				ctx.strokeStyle = 'rgba(202,255,166,.8)'; ctx.shadowColor = '#9dec63'; ctx.shadowBlur = 10; ctx.lineWidth = 2; ctx.stroke(); ctx.restore();
			}
			paths.forEach(function (p) {
				trace(p.points); ctx.strokeStyle = 'rgba(136,204,99,.10)'; ctx.lineWidth = 1; ctx.stroke();
				var total = 0; for (var j = 1; j < p.points.length; j++) total += Math.hypot(p.points[j].x - p.points[j - 1].x, p.points[j].y - p.points[j - 1].y);
				var dist = (time * p.speed + p.phase * total) % total;
				for (var t = 0; t < 8; t++) { var q = pointAt(p.points, Math.max(0, dist - t * 5)); ctx.beginPath(); ctx.arc(q.x, q.y, t ? 1 : 2, 0, Math.PI * 2); ctx.fillStyle = 'rgba(175,246,112,' + (.7 * (1 - t / 8)) + ')'; ctx.fill(); }
				var joint = p.points[2]; ctx.strokeStyle = 'rgba(164,222,113,.25)'; ctx.strokeRect(joint.x - 2, joint.y - 2, 4, 4);
			});
			var count = w < 600 ? 20 : 42;
			for (var i = 0; i < count; i++) {
				var x = (rand(i + 110) * w + time * (4 + rand(i + 2) * 7)) % w, y = (rand(i + 200) * h + Math.sin(time * .35 + i) * 11 + h) % h;
				var a = (.16 + rand(i + 300) * .35) * (x < w * .4 ? .28 : 1);
				ctx.fillStyle = 'rgba(209,255,167,' + a + ')'; ctx.beginPath(); ctx.arc(x, y, rand(i + 400) * 1.3 + .4, 0, Math.PI * 2); ctx.fill();
			}
		}
		function frame(now) {
			raf = 0;
			if (!visible || document.hidden || paused) return;
			if (now - last > 32) {
				var dt = Math.min((now - last) / 1000, .05); last = now; time += dt;
				px += (txp - px) * .08; py += (typ - py) * .08;
				host.style.setProperty('--pointer-x', ((px - .72) * 12).toFixed(2) + 'deg');
				host.style.setProperty('--pointer-y', ((py - .48) * -10).toFixed(2) + 'deg');
				draw();
			}
			raf = requestAnimationFrame(frame);
		}
		function sync() {
			cancelAnimationFrame(raf); raf = 0;
			host.classList.toggle('lo-effects-paused', paused || !visible || document.hidden);
			button.textContent = paused ? 'Ativar efeitos' : 'Pausar efeitos';
			button.setAttribute('aria-pressed', String(paused));
			if (!paused && visible && !document.hidden) { last = performance.now(); raf = requestAnimationFrame(frame); } else draw();
		}
		button.addEventListener('click', function () { paused = !paused; sync(); });
		document.addEventListener('visibilitychange', sync);
		host.addEventListener('pointermove', function (e) { if (!fine.matches || paused) return; var r = host.getBoundingClientRect(); txp = (e.clientX - r.left) / r.width; typ = (e.clientY - r.top) / r.height; }, { passive: true });
		host.addEventListener('pointerleave', function () { txp = .72; typ = .48; });
		if ('ResizeObserver' in window) new ResizeObserver(resize).observe(host);
		if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { visible = en[0].isIntersecting; sync(); }, { threshold: .05 }).observe(host);
		resize(); sync();
	}

	/* Animação suave das seções ao entrar na tela */
	var sections = $$('.lo-shipping-campaign,.lo-category-section,.lo-catalog-section,.lo-feature-banners,.lo-interone-section,.lo-faq-section,.lo-bottom-cta');
	if (sections.length && 'IntersectionObserver' in window) {
		var obs = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				en.target.classList.toggle('lo-motion-idle', !en.isIntersecting);
				if (en.isIntersecting && !reduced.matches) en.target.classList.add('lo-motion-visible');
			});
		}, { threshold: .08 });
		sections.forEach(function (el) { el.classList.add('lo-motion-section'); obs.observe(el); });
	}
	if (window.matchMedia('(pointer:fine)').matches) {
		$$('.lo-category-cards>a').forEach(function (card) {
			card.addEventListener('pointermove', function (e) {
				if (reduced.matches) return;
				var r = card.getBoundingClientRect();
				card.style.setProperty('--glow-x', ((e.clientX - r.left) / r.width * 100) + '%');
				card.style.setProperty('--glow-y', ((e.clientY - r.top) / r.height * 100) + '%');
			}, { passive: true });
		});
	}
})();

/* Página Contato: mostra se o atendimento está aberto agora (seg. a sex., 8h às 18h, horário de Brasília). */
(function () {
	var box = document.querySelector('[data-lo-open]');
	var inline = document.querySelector('[data-lo-open-inline]');
	if (!box && !inline) return;
	var day, hour;
	try {
		var parts = new Intl.DateTimeFormat('en-US', { timeZone: 'America/Sao_Paulo', weekday: 'short', hour: 'numeric', hourCycle: 'h23' }).formatToParts(new Date());
		parts.forEach(function (p) { if (p.type === 'weekday') day = p.value; if (p.type === 'hour') hour = parseInt(p.value, 10); });
	} catch (e) { return; }
	var open = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'].indexOf(day) > -1 && hour >= 8 && hour < 18;
	var text = open ? 'Atendimento aberto agora' : 'Fora do horário · respondemos no próximo dia útil';
	if (box) {
		box.querySelector('span').textContent = text;
		box.classList.toggle('lo-closed', !open);
		box.hidden = false;
	}
	if (inline) inline.textContent = open ? '● Aberto agora' : '● Fechado agora';
})();
