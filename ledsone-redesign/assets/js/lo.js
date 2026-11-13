/**
 * Desenvolvido por Paulo Sergio
 * pboavadesouza@gmail.com
 */
(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	var cfg = window.LO_RD || {};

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

	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart', function () {
			notify('Produto adicionado ao carrinho.', 'Ver carrinho →', cfg.cartUrl || '/carrinho/');
		});
	}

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

	$$('.lo-back-top').forEach(function (a) {
		a.addEventListener('click', function (e) { e.preventDefault(); window.scrollTo({ top: 0, behavior: reduced.matches ? 'auto' : 'smooth' }); });
	});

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

	function lightField(host) {
		var canvas = document.createElement('canvas');
		canvas.className = 'lo-energy-canvas';
		canvas.setAttribute('aria-hidden', 'true');
		host.insertBefore(canvas, host.firstChild);
		var ctx = canvas.getContext('2d');
		if (!ctx) return;
		var fine = window.matchMedia('(pointer:fine)');
		var leve = document.documentElement.classList.contains('lo-aj-leve');
		var button = document.createElement('button');
		button.type = 'button'; button.className = 'lo-effects-toggle'; button.textContent = 'Pausar efeitos'; button.setAttribute('aria-pressed', 'false');
		$('.lo-carousel-bottom', host).insertBefore(button, $('.lo-carousel-bottom', host).firstChild);
		var w = 1, h = 1, raf = 0, last = 0, time = 0, visible = true, paused = reduced.matches, px = .72, py = .48, txp = .72, typ = .48, paths = [];
		function rand(n) { var v = Math.sin(n * 127.1 + 311.7) * 43758.5453; return v - Math.floor(v); }
		function resize() {
			var r = host.getBoundingClientRect(); w = r.width; h = r.height;
			var dpr = leve ? 1 : Math.min(window.devicePixelRatio || 1, 1.5);
			canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr); ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			paths = Array.from({ length: leve ? 5 : (w < 600 ? 8 : 14) }, function (_, i) { var y = 45 + rand(i + 1) * (h - 100), x = w * (.43 + rand(i + 20) * .35), end = w + 40; return { points: [{ x: x - 180, y: y + 85 }, { x: x, y: y + 85 }, { x: x + 85, y: y }, { x: end, y: y }], phase: rand(i + 50), speed: 35 + rand(i + 80) * 25 }; });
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
				ctx.strokeStyle = 'rgba(202,255,166,.8)'; ctx.shadowColor = '#9dec63'; ctx.shadowBlur = leve ? 0 : 10; ctx.lineWidth = 2; ctx.stroke(); ctx.restore();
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

(function () {
	var bc = document.body.classList;
	var kind = bc.contains('term-modulos-de-led') ? 'modulo' : bc.contains('term-fontes') ? 'fonte' : bc.contains('term-fita-de-led') ? 'fita' : bc.contains('term-mangueiras-led') ? 'neon' : '';
	var hero = kind && document.querySelector('.lo-category-hero');
	if (!hero || !document.createElement('canvas').getContext) return;
	var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	var css = document.createElement('style');
	css.textContent = '.lo-rain-canvas{position:absolute;inset:0;width:100%;height:100%;pointer-events:none;z-index:0}' +
		'.lo-rain-on .lo-category-hero-content>div>*{animation:lo-rain-in .9s cubic-bezier(.2,.7,.2,1) both}' +
		'.lo-rain-on .lo-category-hero-content>div>*:nth-child(2){animation-delay:.12s}' +
		'.lo-rain-on .lo-category-hero-content>div>*:nth-child(3){animation-delay:.24s}' +
		'@keyframes lo-rain-in{from{opacity:0;translate:0 18px}to{opacity:1;translate:0 0}}' +
		'@media (prefers-reduced-motion:reduce){.lo-rain-on .lo-category-hero-content>div>*{animation:none}}';
	document.head.appendChild(css);
	hero.classList.add('lo-rain-on');
	hero.style.isolation = 'isolate';

	var canvas = document.createElement('canvas');
	canvas.className = 'lo-rain-canvas';
	canvas.setAttribute('aria-hidden', 'true');
	hero.insertBefore(canvas, hero.firstChild);
	var ctx = canvas.getContext('2d');

	function sprite(lit) {
		var c = document.createElement('canvas');
		c.width = 300; c.height = 150;
		var x = c.getContext('2d');
		x.translate(150, 75);
		var lenses = [-64, 0, 64];
		if (lit) {
			lenses.forEach(function (lx) {
				var g = x.createRadialGradient(lx, 0, 0, lx, 0, 60);
				g.addColorStop(0, 'rgba(255,255,255,.95)');
				g.addColorStop(.25, 'rgba(225,255,205,.6)');
				g.addColorStop(1, 'rgba(160,255,120,0)');
				x.fillStyle = g;
				x.beginPath(); x.arc(lx, 0, 60, 0, Math.PI * 2); x.fill();
			});
			return c;
		}
		x.lineCap = 'round'; x.lineWidth = 6;
		[[-1, '#d8322f', -7], [-1, '#eef1ee', 7], [1, '#d8322f', -7], [1, '#eef1ee', 7]].forEach(function (f) {
			x.strokeStyle = f[1];
			x.beginPath(); x.moveTo(f[0] * 90, f[2]); x.lineTo(f[0] * 140, f[2] * 1.6); x.stroke();
		});
		var body = x.createLinearGradient(0, -32, 0, 32);
		body.addColorStop(0, '#ffffff'); body.addColorStop(.6, '#e4e8e5'); body.addColorStop(1, '#b9c0bb');
		x.fillStyle = body;
		x.beginPath();
		lenses.forEach(function (lx) { x.moveTo(lx + 31, 0); x.arc(lx, 0, 31, 0, Math.PI * 2); });
		x.rect(-86, -20, 172, 40);
		x.fill();
		lenses.forEach(function (lx) {
			var ring = x.createRadialGradient(lx - 5, -6, 2, lx, 0, 20);
			ring.addColorStop(0, '#ffffff'); ring.addColorStop(.7, '#dfe6f0'); ring.addColorStop(1, '#a9b4c0');
			x.fillStyle = ring;
			x.beginPath(); x.arc(lx, 0, 20, 0, Math.PI * 2); x.fill();
			x.fillStyle = '#f6e7a8'; x.fillRect(lx - 5, -5, 10, 10);
			x.fillStyle = 'rgba(255,255,255,.9)';
			x.beginPath(); x.arc(lx - 7, -8, 4, 0, Math.PI * 2); x.fill();
		});
		return c;
	}

	function spriteFonte(lit) {
		var c = document.createElement('canvas');
		c.width = 300; c.height = 150;
		var x = c.getContext('2d');
		x.translate(150, 75);
		if (lit) {
			x.save(); x.scale(1, .5);
			var g = x.createRadialGradient(0, 0, 0, 0, 0, 145);
			g.addColorStop(0, 'rgba(190,255,140,.45)');
			g.addColorStop(.6, 'rgba(150,240,100,.18)');
			g.addColorStop(1, 'rgba(150,240,100,0)');
			x.fillStyle = g;
			x.beginPath(); x.arc(0, 0, 145, 0, Math.PI * 2); x.fill();
			x.restore();
			var led = x.createRadialGradient(84, -14, 0, 84, -14, 16);
			led.addColorStop(0, 'rgba(220,255,190,1)');
			led.addColorStop(1, 'rgba(120,230,80,0)');
			x.fillStyle = led;
			x.beginPath(); x.arc(84, -14, 16, 0, Math.PI * 2); x.fill();
			return c;
		}
		x.lineCap = 'round';
		x.strokeStyle = '#1f2321'; x.lineWidth = 8;
		x.beginPath(); x.moveTo(-118, -6); x.quadraticCurveTo(-136, -6, -142, -26); x.stroke();
		x.beginPath(); x.moveTo(118, 6); x.quadraticCurveTo(136, 6, 142, 26); x.stroke();
		x.fillStyle = '#2b2f2d';
		x.fillRect(-124, -12, 14, 18); x.fillRect(110, 0, 14, 18);
		var body = x.createLinearGradient(0, -30, 0, 30);
		body.addColorStop(0, '#f6f8f7'); body.addColorStop(.45, '#c9cfcc'); body.addColorStop(1, '#8c9490');
		x.fillStyle = body;
		x.beginPath();
		x.moveTo(-104, -30); x.lineTo(104, -30); x.quadraticCurveTo(112, -30, 112, -22); x.lineTo(112, 22);
		x.quadraticCurveTo(112, 30, 104, 30); x.lineTo(-104, 30); x.quadraticCurveTo(-112, 30, -112, 22);
		x.lineTo(-112, -22); x.quadraticCurveTo(-112, -30, -104, -30); x.closePath();
		x.fill();
		x.strokeStyle = 'rgba(0,0,0,.16)'; x.lineWidth = 2;
		for (var fx = -90; fx <= 90; fx += 8) {
			x.beginPath(); x.moveTo(fx, -25); x.lineTo(fx, 25); x.stroke();
		}
		x.fillStyle = '#a3aba7';
		x.fillRect(-112, -30, 14, 60); x.fillRect(98, -30, 14, 60);
		x.fillStyle = '#6f7773';
		[[-105, -22], [-105, 22], [105, -22], [105, 22]].forEach(function (s) { x.beginPath(); x.arc(s[0], s[1], 3, 0, Math.PI * 2); x.fill(); });
		x.fillStyle = '#eef1ef';
		x.fillRect(-44, -16, 88, 32);
		x.fillStyle = '#3aa655';
		x.fillRect(-44, -16, 88, 7);
		x.fillStyle = 'rgba(40,46,43,.55)';
		x.fillRect(-36, -3, 50, 3); x.fillRect(-36, 4, 64, 3); x.fillRect(-36, 10, 40, 2);
		x.fillStyle = '#4f9a3c';
		x.beginPath(); x.arc(84, -14, 3.5, 0, Math.PI * 2); x.fill();
		return c;
	}

	function curve(x, k) {
		x.beginPath();
		x.moveTo(-130, 18 * k);
		x.bezierCurveTo(-60, -60 * k, 40, 70 * k, 130, -14 * k);
	}

	function spriteFita(lit, tone) {
		var c = document.createElement('canvas');
		c.width = 300; c.height = 150;
		var x = c.getContext('2d');
		x.translate(150, 75);
		x.lineCap = 'round';
		if (lit) {
			x.shadowColor = tone; x.shadowBlur = 44;
			x.strokeStyle = tone; x.lineWidth = 26; x.globalAlpha = .85;
			curve(x, 1); x.stroke();
			x.shadowBlur = 18; x.lineWidth = 12; x.globalAlpha = 1;
			x.strokeStyle = '#ffffff';
			curve(x, 1); x.stroke();
			return c;
		}
		x.shadowColor = tone; x.shadowBlur = 24;
		x.strokeStyle = '#f4f6f5'; x.lineWidth = 20;
		curve(x, 1); x.stroke();
		x.shadowBlur = 14;
		x.strokeStyle = tone; x.lineWidth = 11;
		curve(x, 1); x.stroke();
		x.shadowBlur = 0;
		x.strokeStyle = 'rgba(255,255,255,.95)'; x.lineWidth = 5;
		curve(x, 1); x.stroke();
		return c;
	}

	function spriteNeon(lit, tone) {
		var c = document.createElement('canvas');
		c.width = 300; c.height = 150;
		var x = c.getContext('2d');
		x.translate(150, 75);
		x.lineCap = 'round';
		if (lit) {
			x.shadowColor = tone; x.shadowBlur = 34;
			x.strokeStyle = tone; x.lineWidth = 18; x.globalAlpha = .7;
			curve(x, -1); x.stroke();
			return c;
		}
		x.shadowColor = tone; x.shadowBlur = 16;
		x.strokeStyle = tone; x.lineWidth = 13;
		curve(x, -1); x.stroke();
		x.shadowBlur = 0;
		x.strokeStyle = 'rgba(255,255,255,.85)'; x.lineWidth = 4;
		curve(x, -1); x.stroke();
		return c;
	}

	var sprites = [];
	if (kind === 'fonte') sprites.push([spriteFonte(false), spriteFonte(true)]);
	else if (kind === 'fita') ['#ffc861', '#fff1c9', '#bfe6ff', '#9dff6a', '#ff7be0'].forEach(function (t) { sprites.push([spriteFita(false, t), spriteFita(true, t)]); });
	else if (kind === 'neon') ['#7dff4f', '#ff4fd8', '#4fe3ff', '#ffd23f'].forEach(function (t) { sprites.push([spriteNeon(false, t), spriteNeon(true, t)]); });
	else sprites.push([sprite(false), sprite(true)]);
	var SW = sprites[0][0].width, SH = sprites[0][0].height;
	var W = 0, H = 0, drops = [], raf = 0, last = 0, visible = true, box = null;
	var text = hero.querySelector('.lo-category-hero-content > div');

	function spawn(start, z, p) {
		p = p || {};
		p.z = z;
		p.s = .13 + z * .23;
		p.x = Math.random() * W;
		p.y = start ? Math.random() * H : -SW * p.s / 2 - Math.random() * H * .4;
		p.v = 22 + z * 70;
		p.a = Math.random() * Math.PI * 2;
		p.va = (Math.random() - .5) * 1.4;
		p.sw = Math.random() * Math.PI * 2;
		p.amp = 6 + Math.random() * 16;
		p.alpha = (kind === 'fita' || kind === 'neon') ? .5 + z * .5 : .3 + z * .65;
		p.ph = Math.random() * Math.PI * 2;
		p.rate = 1.2 + Math.random() * 2.4;
		p.k = Math.floor(Math.random() * sprites.length);
		return p;
	}

	function textFactor(x, y) {
		if (!box) return 1;
		var dx = Math.max(box.l - x, 0, x - box.r), dy = Math.max(box.t - y, 0, y - box.b);
		return .4 + .6 * Math.min(1, Math.sqrt(dx * dx + dy * dy) / 60);
	}

	function draw(t, dt) {
		ctx.clearRect(0, 0, W, H);
		var pulse = .55 + .45 * Math.sin(t / 1400);
		var gx = W * .75, gy = H * .5, gr = Math.max(W, H) * .45;
		var g = ctx.createRadialGradient(gx, gy, 0, gx, gy, gr);
		g.addColorStop(0, 'rgba(140,230,90,' + (.16 * pulse) + ')');
		g.addColorStop(1, 'rgba(140,230,90,0)');
		ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
		for (var i = 0; i < drops.length; i++) {
			var p = drops[i];
			p.y += p.v * dt; p.a += p.va * dt; p.sw += dt * .8;
			if (p.y - SW * p.s / 2 > H) spawn(false, p.z, p);
			var x = p.x + Math.sin(p.sw) * p.amp, f = textFactor(x, p.y), w = SW * p.s, h = SH * p.s;
			ctx.save();
			ctx.translate(x, p.y); ctx.rotate(p.a);
			ctx.globalAlpha = p.alpha * f;
			ctx.drawImage(sprites[p.k][0], -w / 2, -h / 2, w, h);
			var b = (Math.sin(t / 1000 * p.rate + p.ph) + 1) / 2; b = b * b * b;
			if (kind === 'fita' || kind === 'neon') b = .55 + .45 * b;
			if (b > .03) {
				ctx.globalCompositeOperation = 'lighter';
				ctx.globalAlpha = p.alpha * f * b;
				ctx.drawImage(sprites[p.k][1], -w / 2, -h / 2, w, h);
			}
			ctx.restore();
		}
	}

	function resize() {
		var r = hero.getBoundingClientRect(), dpr = document.documentElement.classList.contains('lo-aj-leve') ? 1 : Math.min(window.devicePixelRatio || 1, 2);
		W = r.width; H = r.height;
		canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr);
		ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
		if (text) {
			var b = text.getBoundingClientRect();
			box = { l: b.left - r.left - 24, t: b.top - r.top - 24, r: b.right - r.left + 24, b: b.bottom - r.top + 24 };
		}
		var target = Math.max(12, Math.min(document.documentElement.classList.contains('lo-aj-leve') ? 20 : 45, Math.round(W * H / 22000)));
		while (drops.length < target) drops.push(spawn(true, Math.random()));
		if (drops.length > target) drops.length = target;
		drops.sort(function (a, b) { return a.z - b.z; });
		if (reduced) draw(0, 0);
	}

	function frame(now) {
		if (!last) last = now;
		var dt = Math.min((now - last) / 1000, .05);
		last = now;
		draw(now, dt);
		raf = requestAnimationFrame(frame);
	}

	function sync() {
		if (visible && !document.hidden && !reduced) {
			if (!raf) { last = 0; raf = requestAnimationFrame(frame); }
		} else if (raf) {
			cancelAnimationFrame(raf); raf = 0;
		}
	}

	resize();
	if ('ResizeObserver' in window) new ResizeObserver(resize).observe(hero);
	else window.addEventListener('resize', resize);
	if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { visible = en[0].isIntersecting; sync(); }).observe(hero);
	document.addEventListener('visibilitychange', sync);
	sync();
})();

(function () {
	if (!document.body.classList.contains('term-mangueiras-led')) return;
	var hero = document.querySelector('.lo-category-hero');
	var img = hero && hero.querySelector('.lo-category-hero-content img');
	if (!hero || !img) return;
	var cv = document.createElement('canvas');
	if (!cv.getContext) return;
	var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	cv.className = 'lo-strike-canvas';
	cv.setAttribute('aria-hidden', 'true');
	cv.style.cssText = 'position:absolute;left:0;top:0;width:100%;height:100%;pointer-events:none;z-index:2';
	hero.appendChild(cv);
	img.style.visibility = 'hidden';
	var ctx = cv.getContext('2d');

	var SHAPE = [[.825, 0], [0, .547], [.471, .553], [.157, 1], [1, .429], [.602, .424]];
	var CYCLE = 9, DELAY = .5;
	var W = 0, H = 0, box = null, pathA = [], pathB = [], lenA = 0, lenB = 0;
	var strike = null, sparks = [], lastCycle = -1, raf = 0, visible = true, t0 = 0, prev = 0;

	function polyLen(p) {
		var l = 0;
		for (var i = 1; i < p.length; i++) l += Math.hypot(p[i][0] - p[i - 1][0], p[i][1] - p[i - 1][1]);
		return l;
	}

	function layout() {
		var r = hero.getBoundingClientRect(), dpr = document.documentElement.classList.contains('lo-aj-leve') ? 1 : Math.min(window.devicePixelRatio || 1, 2);
		W = r.width; H = r.height;
		cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
		ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
		var ir = img.getBoundingClientRect(), bx, by, bw, bh;
		if (ir.width > 20 && ir.height > 20) {
			bx = ir.left - r.left; by = ir.top - r.top; bw = ir.width; bh = ir.height;
		} else {
			bw = Math.min(W * .3, 240); bh = Math.min(H * .7, 320); bx = W - bw - W * .08; by = (H - bh) / 2;
		}
		var h = Math.min(bh * .88, bw * .88 / .45), w = h * .45;
		var ox = bx + (bw - w) / 2, oy = by + (bh - h) / 2;
		var p = SHAPE.map(function (q) { return [ox + q[0] * w, oy + q[1] * h]; });
		pathA = [p[3], p[2], p[1], p[0]];
		pathB = [p[3], p[4], p[5], p[0]];
		lenA = polyLen(pathA); lenB = polyLen(pathB);
		box = {x: ox, y: oy, w: w, h: h, tip: p[3]};
		if (reduced) frame(performance.now());
	}

	function partial(p, len) {
		ctx.moveTo(p[0][0], p[0][1]);
		var acc = 0;
		for (var i = 1; i < p.length; i++) {
			var l = Math.hypot(p[i][0] - p[i - 1][0], p[i][1] - p[i - 1][1]);
			if (acc + l <= len) { ctx.lineTo(p[i][0], p[i][1]); acc += l; continue; }
			var k = (len - acc) / l, x = p[i - 1][0] + (p[i][0] - p[i - 1][0]) * k, y = p[i - 1][1] + (p[i][1] - p[i - 1][1]) * k;
			ctx.lineTo(x, y);
			return [x, y];
		}
		return null;
	}

	function neon(prog, k, dy) {
		if (k <= 0 || prog <= 0) return;
		var s = box.h / 300, heads = [];
		ctx.save();
		ctx.translate(0, dy);
		ctx.lineJoin = 'round'; ctx.lineCap = 'round';
		var halo = ctx.createRadialGradient(box.x + box.w / 2, box.y + box.h / 2, 0, box.x + box.w / 2, box.y + box.h / 2, box.h * .7);
		halo.addColorStop(0, 'rgba(70,255,100,' + (.22 * k * prog) + ')');
		halo.addColorStop(1, 'rgba(70,255,100,0)');
		ctx.fillStyle = halo;
		ctx.fillRect(box.x - box.h, box.y - box.h * .4, box.w + box.h * 2, box.h * 1.8);
		var layers = [[24 * s, 'rgba(60,255,90,' + (.22 * k) + ')', 44 * s], [11 * s, 'rgba(70,255,100,' + (.8 * k) + ')', 22 * s], [4.5 * s, 'rgba(230,255,230,' + k + ')', 8 * s]];
		layers.forEach(function (L) {
			ctx.shadowColor = '#3dff5c'; ctx.shadowBlur = L[2];
			ctx.strokeStyle = L[1]; ctx.lineWidth = L[0];
			ctx.beginPath();
			var a = partial(pathA, lenA * prog), b = partial(pathB, lenB * prog);
			ctx.stroke();
			heads = [a, b];
		});
		ctx.shadowBlur = 0;
		heads.forEach(function (hd) {
			if (!hd) return;
			var g = ctx.createRadialGradient(hd[0], hd[1], 0, hd[0], hd[1], 22 * s);
			g.addColorStop(0, 'rgba(255,255,255,' + k + ')');
			g.addColorStop(.35, 'rgba(160,255,170,' + (.6 * k) + ')');
			g.addColorStop(1, 'rgba(70,255,100,0)');
			ctx.fillStyle = g;
			ctx.beginPath(); ctx.arc(hd[0], hd[1], 22 * s, 0, Math.PI * 2); ctx.fill();
		});
		ctx.restore();
	}

	function jag(x1, y1, x2, y2, d, out) {
		if (d < 4) { out.push([x2, y2]); return; }
		var mx = (x1 + x2) / 2 + (Math.random() - .5) * d, my = (y1 + y2) / 2 + (Math.random() - .5) * d * .25;
		jag(x1, y1, mx, my, d / 2, out);
		jag(mx, my, x2, y2, d / 2, out);
	}

	function makeStrike() {
		var tip = box.tip, sx = tip[0] + (Math.random() - .5) * Math.min(W * .14, 120), main = [[sx, -12]];
		jag(sx, -12, tip[0], tip[1], Math.max(60, tip[1] * .32), main);
		var branches = [];
		for (var n = 0; n < 5; n++) {
			var i = Math.floor(main.length * (.15 + Math.random() * .5)), o = main[i];
			var ang = Math.PI / 2 + (Math.random() - .5) * 1.6, L = 40 + Math.random() * 70, br = [o];
			jag(o[0], o[1], o[0] + Math.cos(ang) * L, o[1] + Math.sin(ang) * L, 28, br);
			branches.push(br);
		}
		return {main: main, branches: branches};
	}

	function line(p) {
		ctx.beginPath(); ctx.moveTo(p[0][0], p[0][1]);
		for (var i = 1; i < p.length; i++) ctx.lineTo(p[i][0], p[i][1]);
		ctx.stroke();
	}

	function drawStrike(k) {
		if (!strike || k <= 0) return;
		ctx.save();
		ctx.globalCompositeOperation = 'lighter';
		ctx.lineJoin = 'round'; ctx.lineCap = 'round';
		[[14, 'rgba(120,255,160,' + (.3 * k) + ')', 40], [5, 'rgba(205,255,220,' + (.9 * k) + ')', 18], [2.2, 'rgba(255,255,255,' + k + ')', 6]].forEach(function (P) {
			ctx.shadowColor = '#9dffb0'; ctx.shadowBlur = P[2];
			ctx.strokeStyle = P[1]; ctx.lineWidth = P[0];
			line(strike.main);
			ctx.lineWidth = P[0] * .55;
			strike.branches.forEach(line);
		});
		ctx.restore();
	}

	function burst() {
		sparks = [];
		for (var i = 0; i < 34; i++) {
			var a = Math.random() * Math.PI * 2, v = 60 + Math.random() * 220;
			sparks.push({x: box.tip[0], y: box.tip[1], vx: Math.cos(a) * v, vy: Math.sin(a) * v - 60, life: .5 + Math.random() * .5, age: 0});
		}
	}

	function drawSparks(dt) {
		if (!sparks.length) return;
		ctx.save();
		ctx.globalCompositeOperation = 'lighter';
		sparks = sparks.filter(function (s) {
			s.age += dt; if (s.age > s.life) return false;
			s.vy += 420 * dt; s.x += s.vx * dt; s.y += s.vy * dt;
			var k = 1 - s.age / s.life;
			ctx.strokeStyle = 'rgba(200,255,210,' + k + ')'; ctx.lineWidth = 1.6;
			ctx.beginPath(); ctx.moveTo(s.x, s.y); ctx.lineTo(s.x - s.vx * .03, s.y - s.vy * .03); ctx.stroke();
			return true;
		});
		ctx.restore();
	}

	function strikeLevel(t) {
		if (t < .07) return 1;
		if (t < .12) return .15;
		if (t < .24) return 1;
		if (t < .29) return .35;
		if (t < .5) return 1 - (t - .29) / .21;
		return 0;
	}

	function neonState(t, now) {
		if (t < .3) return [0, 0];
		if (t < 1.25) { var q = (t - .3) / .95; return [1 - Math.pow(1 - q, 3), 1]; }
		if (t < 1.85) { var f = [1, .12, 1, .35, .9, .2, 1, 1][Math.floor((t - 1.25) * 13) % 8]; return [1, f]; }
		if (t < 7.6) { var k = .88 + .12 * Math.sin(now / 260); if (Math.random() < .006) k *= .45; return [1, k]; }
		if (t < 8.5) return [1, 1 - (t - 7.6) / .9];
		return [1, 0];
	}

	function frame(now) {
		raf = 0;
		if (!box) return;
		ctx.clearRect(0, 0, W, H);
		if (reduced) { neon(1, 1, 0); return; }
		if (!t0) t0 = now;
		var dt = Math.min((now - (prev || now)) / 1000, .05); prev = now;
		var el = (now - t0) / 1000 - DELAY;
		if (el < 0) { raf = requestAnimationFrame(frame); return; }
		var cyc = Math.floor(el / CYCLE), t = el - cyc * CYCLE;
		if (cyc !== lastCycle) { lastCycle = cyc; strike = makeStrike(); sparks = []; }
		var sk = strikeLevel(t);
		if (t < .7) {
			var fl = t < .12 ? .3 * (1 - t / .12) : (t < .3 ? .18 * (1 - (t - .12) / .18) : 0);
			if (fl > 0) { ctx.fillStyle = 'rgba(200,255,215,' + fl + ')'; ctx.fillRect(0, 0, W, H); }
		}
		if (t >= .24 && t - dt < .24) burst();
		var ns = neonState(t, now), dy = Math.sin(now / 900) * 5 * Math.min(1, Math.max(0, t - 1.85));
		neon(ns[0], ns[1], dy);
		drawStrike(sk);
		drawSparks(dt);
		raf = requestAnimationFrame(frame);
	}

	function sync() {
		if (reduced) return;
		if (visible && !document.hidden) { if (!raf) { prev = 0; raf = requestAnimationFrame(frame); } }
		else if (raf) { cancelAnimationFrame(raf); raf = 0; }
	}

	function start() {
		layout();
		if ('ResizeObserver' in window) new ResizeObserver(layout).observe(hero);
		else window.addEventListener('resize', layout);
		if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { visible = en[0].isIntersecting; sync(); }).observe(hero);
		document.addEventListener('visibilitychange', sync);
		sync();
	}

	if (img.complete) start(); else { img.addEventListener('load', start); img.addEventListener('error', start); }
})();

(function () {
	var stage = document.querySelector('[data-lo-ix-stage]');
	if (!stage) return;
	var shots = stage.querySelectorAll('[data-lo-ix-shot]');
	var bar = stage.querySelector('[data-lo-ix-bar]');
	var counter = stage.querySelector('[data-lo-ix-current]');
	var delay = 3600;
	var current = 0;
	var timer = null;
	var paused = false;
	var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	function prime(n) {
		var s = shots[(n + shots.length) % shots.length];
		var img = s && s.querySelector('img[data-src]');
		if (img) { img.src = img.getAttribute('data-src'); img.removeAttribute('data-src'); }
	}
	function restartBar() {
		if (!bar) return;
		bar.classList.remove('is-run');
		void bar.offsetWidth;
		if (!reduced) { bar.style.setProperty('--lo-ix-t', delay + 'ms'); bar.classList.add('is-run'); }
	}
	function show(n) {
		var prev = current;
		current = (n + shots.length) % shots.length;
		prime(current);
		prime(current + 1);
		shots.forEach(function (s, i) {
			s.classList.toggle('is-on', i === current);
			s.classList.toggle('is-out', i === prev && i !== current);
			var link = s.querySelector('a');
			if (link) link.setAttribute('tabindex', i === current ? '0' : '-1');
		});
		if (counter) counter.textContent = String(current + 1).padStart(2, '0');
		restartBar();
	}
	function tick() {
		clearTimeout(timer);
		if (reduced || shots.length < 2) return;
		timer = setTimeout(function () {
			if (!paused) show(current + 1);
			tick();
		}, delay);
	}
	var prevBtn = stage.querySelector('[data-lo-ix-prev]');
	var nextBtn = stage.querySelector('[data-lo-ix-next]');
	if (prevBtn) prevBtn.addEventListener('click', function () { show(current - 1); tick(); });
	if (nextBtn) nextBtn.addEventListener('click', function () { show(current + 1); tick(); });
	stage.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') paused = true; });
	stage.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') { paused = false; restartBar(); tick(); } });
	var startX = null;
	stage.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
	stage.addEventListener('touchend', function (e) {
		if (startX === null) return;
		var dx = e.changedTouches[0].clientX - startX;
		if (Math.abs(dx) > 40) { show(current + (dx < 0 ? 1 : -1)); tick(); }
		startX = null;
	}, { passive: true });
	prime(1);
	restartBar();
	tick();
})();
