/**
 * Desenvolvido por Paulo Sergio
 * pboavadesouza@gmail.com
 */
(function ($) {
	'use strict';
	if (!$ || !document.body.classList.contains('lo-pdp')) return;

	var brl = window.Intl ? new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }) : null;
	function money(v) { return brl ? brl.format(v) : 'R$ ' + v.toFixed(2).replace('.', ','); }

	function packSize(text) {
		var m = String(text || '').replace(/\./g, '').match(/(\d+)\s*(un|unidade|unidades|pe[cç]as?|p[cç]s?)\b/i);
		return m ? parseInt(m[1], 10) : 0;
	}

	function placeKicker() {
		var kicker = document.querySelector('.lo-pdp-kicker');
		var header = document.querySelector('.mf-entry-product-header');
		if (kicker && header && kicker.parentNode !== header) header.insertBefore(kicker, header.firstChild);
	}
	placeKicker();
	$(placeKicker);
	$(window).on('load', function () {
		placeKicker();
		setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 60);
	});

	$('form.variations_form').each(function () {
		var $form = $(this);
		var variations = $form.data('product_variations');
		var $selects = $form.find('table.variations select');
		var $qtySelect = $selects.filter(function () { return /quant/i.test(this.name || ''); }).first();
		if (!$qtySelect.length) return;

		var attr = $qtySelect.attr('name');
		var labels = {};
		$qtySelect.find('option').each(function () { if (this.value) labels[this.value] = $(this).text(); });

		var basePrice = 0;
		if ($.isArray(variations)) {
			$.each(variations, function (i, v) {
				var size = packSize(labels[v.attributes[attr]]);
				if (size === 1 && v.is_purchasable && v.display_price) basePrice = parseFloat(v.display_price);
			});
		}

		var $note = $('<p class="lo-unit-note" aria-live="polite" hidden></p>');
		$form.find('.single_variation_wrap').prepend($note);

		$form.on('found_variation', function (e, v) {
			var size = packSize(labels[v.attributes[attr]]);
			var price = parseFloat(v.display_price);
			if (size > 1 && price > 0 && v.is_in_stock !== false && v.is_purchasable !== false) {
				var unit = price / size;
				var html = '<b>' + money(unit) + '</b> por unidade no pacote com ' + size + ' unidades';
				if (basePrice > 0 && unit < basePrice) {
					var off = Math.round((1 - unit / basePrice) * 100);
					if (off >= 1) html += ' <span class="lo-unit-save">' + off + '% mais barato que avulso</span>';
				}
				$note.html(html).prop('hidden', false);
			} else {
				$note.prop('hidden', true).empty();
			}
		});
		$form.on('reset_data hide_variation', function () { $note.prop('hidden', true).empty(); });
	});

	var nav = document.querySelector('.lo-pdp-sections');
	if (nav && 'IntersectionObserver' in window) {
		var links = Array.prototype.slice.call(nav.querySelectorAll('a'));
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (!en.isIntersecting) return;
				links.forEach(function (a) { a.classList.toggle('lo-current', a.getAttribute('href') === '#' + en.target.id); });
			});
		}, { rootMargin: '-35% 0px -55% 0px' });
		links.forEach(function (a) { var t = document.querySelector(a.getAttribute('href')); if (t) io.observe(t); });
	}
})(window.jQuery);
