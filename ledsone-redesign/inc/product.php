<?php
/**
 * Desenvolvido por Paulo Sergio
 * pboavadesouza@gmail.com
 */

defined( 'ABSPATH' ) || exit;

function lo_rd_v2_active() {
	static $active = null;
	if ( null !== $active ) {
		return $active;
	}
	if ( ! lo_rd_active() ) {
		return $active = false;
	}
	$is_admin_user = current_user_can( 'manage_options' );
	if ( $is_admin_user && isset( $_GET['lo_pdp'] ) && '0' === $_GET['lo_pdp'] ) {
		return $active = false;
	}
	if ( '1' === get_option( 'lo_rd_pdp_live', '0' ) ) {
		return $active = true;
	}
	return $active = $is_admin_user;
}

function lo_rd_pdp_active() {
	return lo_rd_v2_active() && function_exists( 'is_product' ) && is_product();
}

add_filter( 'woocommerce_get_price_html', function ( $html, $product ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $html;
	}
	return lo_rd_is_quote( $product ) ? '<span class="lo-price-quote">Sob orçamento</span>' : $html;
}, 20, 2 );

add_action( 'wp', function () {
	if ( function_exists( 'is_product' ) && is_product() && lo_rd_active() ) {
		add_action( 'woocommerce_single_product_summary', 'lo_rd_pdp_quote', 30 );
	}
	if ( lo_rd_v2_active() ) {
		add_filter( 'body_class', function ( $classes ) {
			$classes[] = 'lo-v2';
			return $classes;
		} );
	}
	if ( ! lo_rd_pdp_active() ) {
		return;
	}

	add_filter( 'body_class', function ( $classes ) {
		$classes[] = 'lo-pdp';
		$product   = wc_get_product( get_queried_object_id() );
		if ( $product && ! $product->is_in_stock() ) {
			$classes[] = 'lo-pdp-oos';
		}
		return $classes;
	} );

	add_action( 'wp_enqueue_scripts', function () {
		wp_enqueue_style( 'lo-product', LO_RD_URL . 'assets/css/lo-product.css', array( 'lo-site' ), LO_RD_VER );
		wp_enqueue_script( 'lo-product', LO_RD_URL . 'assets/js/lo-product.js', array( 'jquery' ), LO_RD_VER, true );
	}, 60 );

	add_action( 'woocommerce_before_single_product', 'lo_rd_pdp_crumb', 5 );
	add_action( 'woocommerce_single_product_summary', 'lo_rd_pdp_kicker', 1 );
	add_action( 'woocommerce_single_product_summary', 'lo_rd_pdp_out_notice', 31 );
	add_action( 'woocommerce_single_product_summary', 'lo_rd_pdp_trust', 32 );
	add_action( 'woocommerce_after_single_product_summary', 'lo_rd_pdp_section_nav', 1 );
}, 21 );

function lo_rd_pdp_is_interone( WC_Product $product ) {
	$slugs = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
	return ! is_wp_error( $slugs ) && in_array( 'interone', $slugs, true );
}

function lo_rd_pdp_main_term( WC_Product $product ) {
	$terms = wp_get_post_terms( $product->get_id(), 'product_cat' );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return null;
	}
	$slugs = wp_list_pluck( $terms, 'slug' );
	foreach ( array_merge( lo_rd_main_categories(), lo_rd_extra_categories() ) as $cat ) {
		$i = array_search( $cat['slug'], $slugs, true );
		if ( false !== $i && 'interone' !== $cat['slug'] ) {
			return array( 'term' => $terms[ $i ], 'label' => $cat['label'] );
		}
	}
	foreach ( $terms as $term ) {
		if ( 'interone' !== $term->slug && 'destaque' !== $term->slug ) {
			return array( 'term' => $term, 'label' => $term->name );
		}
	}
	return null;
}

function lo_rd_pdp_crumb() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$main = lo_rd_pdp_main_term( $product );
	?>
	<nav class="lo-scope lo-pdp-crumb" aria-label="Você está em">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Início</a>
		<span aria-hidden="true">/</span>
		<a href="<?php echo esc_url( lo_rd_shop_link() ); ?>">Loja</a>
		<?php if ( $main ) : $link = get_term_link( $main['term'] ); ?>
			<span aria-hidden="true">/</span>
			<a href="<?php echo esc_url( is_wp_error( $link ) ? lo_rd_shop_link() : $link ); ?>"><?php echo esc_html( $main['label'] ); ?></a>
		<?php endif; ?>
		<span aria-hidden="true">/</span>
		<span aria-current="page"><?php echo esc_html( $product->get_name() ); ?></span>
	</nav>
	<?php
}

function lo_rd_pdp_kicker() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$in_stock = $product->is_in_stock();
	$discount = lo_rd_discount_percent( $product );
	?>
	<div class="lo-scope lo-pdp-kicker">
		<span class="lo-eyebrow"><?php echo esc_html( lo_rd_product_kicker( $product ) ); ?></span>
		<span class="lo-pdp-chips">
			<?php if ( lo_rd_pdp_is_interone( $product ) ) : ?>
				<span class="lo-pdp-chip lo-chip-inter"><?php echo lo_rd_icon( 'chip' ); ?>INTERONE original</span>
			<?php endif; ?>
			<?php if ( $discount && $in_stock ) : ?>
				<span class="lo-pdp-chip lo-chip-sale">−<?php echo (int) $discount; ?>%</span>
			<?php endif; ?>
			<?php if ( $in_stock ) : ?>
				<span class="lo-pdp-chip lo-chip-stock"><i></i>Em estoque</span>
			<?php else : ?>
				<span class="lo-pdp-chip lo-chip-out"><i></i>Sem estoque no momento</span>
			<?php endif; ?>
		</span>
	</div>
	<?php
}

function lo_rd_pdp_out_notice() {
	global $product;
	if ( ! $product instanceof WC_Product || $product->is_in_stock() ) {
		return;
	}
	$text = sprintf( 'Olá! Quero saber quando o produto "%s" volta ao estoque.', $product->get_name() );
	?>
	<div class="lo-scope lo-pdp-out">
		<span class="lo-pdp-out-icon"><?php echo lo_rd_icon( 'clock' ); ?></span>
		<div>
			<b>Este produto está sem estoque por enquanto.</b>
			<p>Ele continua no catálogo porque vai voltar. Fale com a gente para saber a previsão de reposição.</p>
			<a href="<?php echo lo_rd_wa_url( $text ); ?>" target="_blank" rel="noopener"><?php echo lo_rd_icon( 'wa' ); ?> Consultar reposição</a>
		</div>
	</div>
	<?php
}

function lo_rd_pdp_quote() {
	global $product;
	if ( ! lo_rd_is_quote( $product ) ) {
		return;
	}
	?>
	<div class="lo-scope lo-pdp-quote">
		<p><b>Preço sob orçamento.</b> Fale com a nossa equipe para escolher medida e cor e receber o valor do seu pedido.</p>
		<a class="lo-pdp-quote-button" href="<?php echo lo_rd_quote_url( $product ); ?>" target="_blank" rel="noopener"><?php echo lo_rd_icon( 'wa' ); ?> Solicitar orçamento pelo WhatsApp</a>
		<small>Atendimento de segunda a sexta, das 8h às 18h</small>
	</div>
	<?php
}

function lo_rd_pdp_trust() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$inter = lo_rd_pdp_is_interone( $product );
	$items = array(
		array( 'shield', $inter ? 'Garantia de 5 anos' : 'Garantia de 90 dias', $inter ? 'Módulo INTERONE original' : 'Contra defeitos de fabricação' ),
		array( 'truck', 'Frete grátis', 'Em compras a partir de R$ 2.000' ),
		array( 'card', 'Pix ou cartão', 'Pagamento em ambiente seguro' ),
		array( 'swap', 'Troca em até 30 dias', 'Conforme a política de troca' ),
	);
	if ( lo_rd_is_quote( $product ) ) {
		$items[1] = array( 'chat', 'Atendimento direto', 'Orçamento feito por um especialista' );
		$items[2] = array( 'clock', 'Resposta rápida', 'Seg. a sex., das 8h às 18h' );
	}
	$text = sprintf( 'Olá! Tenho uma dúvida sobre o produto "%s".', $product->get_name() );
	?>
	<div class="lo-scope lo-pdp-trust">
		<ul>
			<?php foreach ( $items as $item ) : ?>
				<li><?php echo lo_rd_icon( $item[0] ); ?><span><b><?php echo esc_html( $item[1] ); ?></b><small><?php echo esc_html( $item[2] ); ?></small></span></li>
			<?php endforeach; ?>
		</ul>
		<a class="lo-pdp-help" href="<?php echo lo_rd_wa_url( $text ); ?>" target="_blank" rel="noopener">
			<?php echo lo_rd_icon( 'wa' ); ?>
			<span>Dúvidas sobre este produto? <b>Fale com a gente</b></span>
			<small>seg. a sex., 8h às 18h</small>
		</a>
	</div>
	<?php
}

function lo_rd_pdp_section_nav() {
	$tabs = apply_filters( 'woocommerce_product_tabs', array() );
	if ( ! $tabs ) {
		return;
	}
	$labels = array(
		'description'            => 'Descrição',
		'additional_information' => 'Especificações',
	);
	?>
	<nav class="lo-scope lo-pdp-sections" aria-label="Seções do produto">
		<?php foreach ( $tabs as $key => $tab ) : ?>
			<a href="#tab-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( isset( $labels[ $key ] ) ? $labels[ $key ] : wp_strip_all_tags( $tab['title'] ) ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php
}

function lo_rd_seletor_active() {
	if ( ! lo_rd_pdp_active() ) {
		return false;
	}
	if ( '1' === get_option( 'lo_rd_seletor_live', '1' ) ) {
		return true;
	}
	return current_user_can( 'manage_options' );
}

add_action( 'wp_footer', function () {
	if ( ! lo_rd_seletor_active() ) {
		return;
	}
	echo <<<'LOSX'
<style>
.lo-sx .wcboost-variation-swatches__wrapper{display:none!important}
.lo-dd{position:relative;width:100%;max-width:380px}
.lo-sx{width:100%}
.lo-dd-btn{width:100%;display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 14px;border:1px solid #d5dcd6;border-radius:10px;background:#fff;font-size:14px;font-weight:600;color:#0f2e22;cursor:pointer;text-align:left;font-family:inherit}
.lo-dd-btn:hover,.lo-dd.open .lo-dd-btn{border-color:#0f2e22}
.lo-dd-btn .lo-dd-val{display:flex;gap:10px;align-items:baseline}
.lo-dd-btn .lo-dd-val small{color:#2e7d32;font-weight:600;font-size:13px}
.lo-dd-btn .lo-dd-ph{color:#777;font-weight:500}
.lo-dd-car{width:8px;height:8px;border-right:2px solid #0f2e22;border-bottom:2px solid #0f2e22;transform:rotate(45deg);margin-top:-4px;transition:transform .15s}
.lo-dd.open .lo-dd-car{transform:rotate(225deg);margin-top:4px}
.lo-dd-list{position:absolute;z-index:40;top:calc(100% + 6px);left:0;right:0;background:#fff;border:1px solid #d5dcd6;border-radius:10px;box-shadow:0 12px 30px rgba(0,0,0,.12);max-height:320px;overflow:auto;padding:6px;margin:0;list-style:none;display:none}
.lo-dd.open .lo-dd-list{display:block}
.lo-dd-opt{white-space:nowrap;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 12px;border-radius:8px;cursor:pointer;font-size:14px;color:#0f2e22;margin:0}
.lo-dd-opt:hover,.lo-dd-opt:focus{background:#f2f7f2;outline:none}
.lo-dd-opt.sel{background:#eef5ef;font-weight:700}
.lo-dd-opt span{color:#2e7d32;font-weight:600;font-size:13px;white-space:nowrap}
.lo-dd-opt.off{opacity:.45;cursor:not-allowed}
.lo-sx-unit{font-size:12px;color:#555;margin:6px 0 0}
.lo-sx-dot{width:12px;height:12px;border-radius:50%;display:inline-block;margin-right:6px;vertical-align:-1px;border:1px solid rgba(0,0,0,.15)}
.lo-sx-tone .wcboost-variation-swatches__item{flex-direction:column;align-items:center;justify-content:center;line-height:1.2}
.lo-sx-tone .wcboost-variation-swatches__name{display:inline-flex;align-items:center}
.lo-sx-tone small{display:block;font-size:11px;color:#666;margin-top:2px;font-weight:400}
.lo-sx-tone [aria-pressed="true"] small,.lo-sx-tone .selected small{color:#cfe8d2}
.lo-sx-sum{margin:14px 0 12px;padding:12px 14px;background:#eef5ef;border:1px solid #d5e6d7;border-radius:10px;font-size:14px;color:#0f2e22}
.lo-sx-sum b{font-size:20px}
.lo-sx-sum[hidden]{display:none}
body .lo-unit-note{display:none!important}
</style>
<script>
jQuery(function ($) {
	var brl = window.Intl ? new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }) : null;
	function money(v) { return brl ? brl.format(v) : 'R$ ' + Number(v).toFixed(2).replace('.', ','); }
	function size(t) { var m = String(t || '').replace(/\./g, '').match(/(\d+)/); return m ? parseInt(m[1], 10) : 0; }
	function tone(k) {
		if (k <= 3500) return ['#ffc46b', 'quente'];
		if (k <= 5000) return ['#fff1d0', 'neutra'];
		if (k <= 7000) return ['#f7f9ff', 'branco'];
		return ['#bcd8ff', 'branco frio'];
	}
	var ajaxUrl = window.wc_add_to_cart_variation_params && wc_add_to_cart_variation_params.wc_ajax_url
		? wc_add_to_cart_variation_params.wc_ajax_url.toString().replace('%%endpoint%%', 'get_variation')
		: '/?wc-ajax=get_variation';

	$('form.variations_form').each(function () {
		var $form = $(this);
		var pid = $form.data('product_id');
		var $selects = $form.find('table.variations select');
		var $qSel = $selects.filter(function () { return /quant/i.test(this.name || ''); }).first();
		if (!$qSel.length) return;
		var qName = $qSel.attr('name');
		var $qWrap = $form.find('ul.wcboost-variation-swatches__wrapper[data-attribute_name="' + qName + '"]');
		if (!$qWrap.length) return;
		var $box = $qWrap.closest('.wcboost-variation-swatches').addClass('lo-sx');
		$qWrap[0].style.setProperty('display', 'none', 'important');
		var $items = $qWrap.children('li');
		var sizes = {}, prices = {};
		$items.each(function () { sizes[$(this).data('value')] = size($(this).attr('aria-label')); });

		var $dd = $('<div class="lo-dd"></div>');
		var $btn = $('<button type="button" class="lo-dd-btn" aria-haspopup="listbox" aria-expanded="false"><span class="lo-dd-val"></span><i class="lo-dd-car" aria-hidden="true"></i></button>');
		var $list = $('<ul class="lo-dd-list" role="listbox"></ul>');
		$items.each(function () {
			var v = $(this).data('value');
			$list.append('<li class="lo-dd-opt" role="option" tabindex="-1" data-value="' + v + '">' + $(this).attr('aria-label') + '<span></span></li>');
		});
		$dd.append($btn, $list);
		$qWrap.after($dd);

		function liOf(v) { return $items.filter(function () { return String($(this).data('value')) === String(v); }); }
		function sync() {
			var v = $qSel.val();
			$list.children().each(function () {
				var $o = $(this), $li = liOf($o.data('value'));
				$o.toggleClass('sel', String($o.data('value')) === String(v)).attr('aria-selected', String($o.data('value')) === String(v));
				$o.toggleClass('off', $li.hasClass('disabled') || $li.attr('aria-disabled') === 'true');
			});
			var $val = $btn.find('.lo-dd-val');
			if (v) {
				var label = liOf(v).attr('aria-label');
				$val.html('<b>' + label + '</b>' + (prices[v] ? '<small>' + money(prices[v]) + '</small>' : ''));
			} else {
				$val.html('<span class="lo-dd-ph">Escolha a quantidade</span>');
			}
		}
		function open(on) {
			$dd.toggleClass('open', on);
			$btn.attr('aria-expanded', on ? 'true' : 'false');
			if (on) {
				var $s = $list.children('.sel');
				if ($s.length) $list.scrollTop($s[0].offsetTop - 6);
			}
		}
		function pick($o) {
			if (!$o.length || $o.hasClass('off')) return;
			var $li = liOf($o.data('value'));
			if ($qSel.val() !== String($o.data('value'))) $li.trigger('click');
			open(false);
			setTimeout(sync, 30);
			$btn.trigger('focus');
		}
		$btn.on('click', function () { open(!$dd.hasClass('open')); if ($dd.hasClass('open')) $list.children().not('.off').first().trigger('focus'); });
		$list.on('click', '.lo-dd-opt', function () { pick($(this)); });
		$list.on('keydown', '.lo-dd-opt', function (e) {
			var $o = $(this);
			if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick($o); }
			else if (e.key === 'ArrowDown') { e.preventDefault(); $o.nextAll(':not(.off)').first().trigger('focus'); }
			else if (e.key === 'ArrowUp') { e.preventDefault(); $o.prevAll(':not(.off)').first().trigger('focus'); }
			else if (e.key === 'Escape') { open(false); $btn.trigger('focus'); }
		});
		$(document).on('click', function (e) { if (!$dd[0].contains(e.target)) open(false); });
		$form.on('woocommerce_variation_has_changed found_variation reset_data', function () { setTimeout(sync, 30); });
		sync();

		var others = {};
		$selects.not($qSel).each(function () {
			var v = $(this).val() || $(this).find('option[value!=""]').first().val();
			if (v) others[this.name] = v;
		});
		var units = [];
		var calls = $items.map(function () {
			var v = $(this).data('value');
			var data = $.extend({ product_id: pid }, others);
			data[qName] = v;
			return $.post(ajaxUrl, data).then(function (r) {
				if (!r || !r.display_price) return;
				var p = parseFloat(r.display_price);
				prices[v] = p;
				$list.children().filter(function () { return String($(this).data('value')) === String(v); }).find('span').text(money(p));
				if (sizes[v]) units.push(p / sizes[v]);
			});
		}).get();
		$.when.apply($, calls).always(function () {
			sync();
			if (!units.length) return;
			var min = Math.min.apply(null, units), max = Math.max.apply(null, units);
			var txt = Math.abs(max - min) < 0.005
				? money(min) + ' por unidade em qualquer pacote'
				: 'De ' + money(max) + ' a ' + money(min) + ' por unidade, conforme o pacote';
			$box.closest('td').append('<p class="lo-sx-unit">' + txt + '</p>');
		});

		var $tSel = $selects.filter(function () { return /tonal|temperatura/i.test(this.name || ''); }).first();
		if ($tSel.length) {
			var $tWrap = $form.find('ul.wcboost-variation-swatches__wrapper[data-attribute_name="' + $tSel.attr('name') + '"]');
			$tWrap.closest('.wcboost-variation-swatches').addClass('lo-sx-tone');
			$tWrap.children('li').each(function () {
				var k = size($(this).attr('aria-label'));
				if (k < 1000) return;
				var t = tone(k);
				$(this).find('.wcboost-variation-swatches__name').prepend('<span class="lo-sx-dot" style="background:' + t[0] + '"></span>');
				$(this).append('<small>' + t[1] + '</small>');
			});
		}

		var $qtyLabel = $form.find('.quantity label.label');
		if ($qtyLabel.length) $qtyLabel.text('Pacotes:');

		var $sum = $('<div class="lo-sx-sum" aria-live="polite" hidden></div>');
		var $btnRow = $form.find('.woocommerce-variation-add-to-cart');
		if ($btnRow.length) $btnRow.before($sum); else $form.find('.single_variation_wrap').prepend($sum);
		var cur = null;
		function render() {
			if (!cur) { $sum.prop('hidden', true).empty(); return; }
			var packs = Math.max(1, parseInt($form.find('input.qty').val(), 10) || 1);
			var s = sizes[cur.attributes[qName]] || 1;
			var parts = [];
			$selects.not($qSel).each(function () { if ($(this).val()) parts.push($(this).val()); });
			var html = '<span><b style="font-size:15px">' + (s * packs).toLocaleString('pt-BR') + '</b> unidades'
				+ (packs > 1 ? ' (' + packs + ' pacotes de ' + s + ')' : '')
				+ (parts.length ? ' · ' + parts.join(' · ') : '') + '</span><br>Total: <b>' + money(parseFloat(cur.display_price) * packs) + '</b>';
			$sum.html(html).prop('hidden', false);
		}
		$form.on('found_variation', function (e, v) { cur = v; render(); });
		$form.on('reset_data hide_variation', function () { cur = null; render(); });
		$form.on('change input', 'input.qty', render);
		$form.on('click', '.qty-box .increase, .qty-box .decrease', function () { setTimeout(render, 30); });
	});
});
</script>
LOSX;
}, 50 );

define( 'LO_RD_3D_META', '_lo_model_3d' );
define( 'LO_RD_3D_LIB', 'https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js' );

function lo_rd_3d_can_view() {
	return is_user_logged_in() && current_user_can( 'manage_woocommerce' );
}

function lo_rd_3d_url( $product_id ) {
	return esc_url( (string) get_post_meta( $product_id, LO_RD_3D_META, true ) );
}

add_filter( 'upload_mimes', function ( $mimes ) {
	if ( current_user_can( 'manage_woocommerce' ) ) {
		$mimes['glb'] = 'model/gltf-binary';
	}
	return $mimes;
} );

add_filter( 'wp_check_filetype_and_ext', function ( $data, $file, $filename ) {
	if ( current_user_can( 'manage_woocommerce' ) && 'glb' === strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
		$data['ext']  = 'glb';
		$data['type'] = 'model/gltf-binary';
		$data['proper_filename'] = false;
	}
	return $data;
}, 10, 3 );

add_action( 'add_meta_boxes_product', function () {
	add_meta_box( 'lo-model-3d', 'Modelo 3D', 'lo_rd_3d_metabox', 'product', 'side', 'low' );
} );

function lo_rd_3d_metabox( $post ) {
	wp_nonce_field( 'lo_model_3d', 'lo_model_3d_nonce' );
	$url = get_post_meta( $post->ID, LO_RD_3D_META, true );
	?>
	<p><label for="lo-model-3d-url">Endereço do arquivo .glb</label></p>
	<p><input type="url" id="lo-model-3d-url" name="lo_model_3d" value="<?php echo esc_attr( $url ); ?>" class="widefat" placeholder="https://…/modelo.glb"></p>
	<p class="description">Envie o .glb em Mídia › Adicionar novo e cole o endereço aqui. Por enquanto o botão “Ver em 3D” aparece só para administradores.</p>
	<?php
}

add_action( 'save_post_product', function ( $post_id ) {
	if ( ! isset( $_POST['lo_model_3d_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lo_model_3d_nonce'] ) ), 'lo_model_3d' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$url = isset( $_POST['lo_model_3d'] ) ? esc_url_raw( wp_unslash( $_POST['lo_model_3d'] ) ) : '';
	if ( $url ) {
		update_post_meta( $post_id, LO_RD_3D_META, $url );
	} else {
		delete_post_meta( $post_id, LO_RD_3D_META );
	}
} );

add_action( 'init', function () {
	register_post_meta( 'product', LO_RD_3D_META, array(
		'type'          => 'string',
		'single'        => true,
		'show_in_rest'  => true,
		'auth_callback' => function () {
			return current_user_can( 'manage_woocommerce' );
		},
	) );
} );

add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! lo_rd_3d_can_view() ) {
		return;
	}
	$url = lo_rd_3d_url( get_queried_object_id() );
	if ( ! $url ) {
		return;
	}
	$title = get_the_title( get_queried_object_id() );
	?>
	<style>
	.lo-3d-open{position:absolute;left:16px;bottom:16px;z-index:20;display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border:0;border-radius:999px;background:#123d26;color:#fff;font:700 14px/1 Manrope,'DM Sans',sans-serif;cursor:pointer;box-shadow:0 10px 24px #0c301d40;transition:background .2s,transform .2s}
	.lo-3d-open:hover{background:#1f5c37;transform:translateY(-1px)}
	.lo-3d-open svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
	.lo-3d-open small{font-size:11px;font-weight:600;opacity:.75}
	.lo-3d-stage{position:absolute;inset:0;z-index:30;display:none;border-radius:16px;overflow:hidden;background:radial-gradient(ellipse at 50% 40%,#ffffff,#eef3ee 70%)}
	.lo-3d-stage.is-open{display:block}
	.lo-3d-stage model-viewer{width:100%;height:100%;--poster-color:transparent;background:transparent}
	.lo-3d-close{position:absolute;top:12px;right:12px;z-index:2;width:40px;height:40px;border:0;border-radius:50%;background:#fff;color:#123d26;font-size:22px;line-height:40px;cursor:pointer;box-shadow:0 6px 16px #0c301d26}
	.lo-3d-bar{position:absolute;left:12px;bottom:12px;z-index:2;display:flex;gap:8px}
	.lo-3d-bar button{border:0;border-radius:999px;padding:8px 14px;background:#fff;color:#123d26;font:700 13px/1 'DM Sans',sans-serif;cursor:pointer;box-shadow:0 6px 16px #0c301d1f}
	.lo-3d-hint{position:absolute;right:12px;bottom:14px;z-index:2;font:600 12px/1 'DM Sans',sans-serif;color:#4c6656}
	.lo-3d-loading{position:absolute;inset:0;display:grid;place-items:center;font:700 14px 'DM Sans',sans-serif;color:#4c6656}
	</style>
	<script>
	(function(){
		var src=<?php echo wp_json_encode( $url ); ?>,lib=<?php echo wp_json_encode( LO_RD_3D_LIB ); ?>,title=<?php echo wp_json_encode( $title ); ?>;
		function gallery(){return document.querySelector('.woocommerce-product-gallery')||document.querySelector('.images');}
		function loadLib(cb){if(window.customElements&&customElements.get('model-viewer')){cb();return;}var s=document.createElement('script');s.type='module';s.src=lib;s.onload=cb;document.head.appendChild(s);}
		function init(){
			var g=gallery();if(!g)return;
			if(getComputedStyle(g).position==='static')g.style.position='relative';
			var btn=document.createElement('button');btn.type='button';btn.className='lo-3d-open';
			btn.innerHTML='<svg viewBox="0 0 24 24"><path d="M12 2 3 7v10l9 5 9-5V7l-9-5Z"/><path d="m3 7 9 5 9-5M12 12v10"/></svg>Ver em 3D <small>(só admin)</small>';
			var stage=document.createElement('div');stage.className='lo-3d-stage';
			g.appendChild(btn);g.appendChild(stage);
			btn.addEventListener('click',function(){
				stage.classList.add('is-open');
				if(stage.dataset.ready)return;
				stage.dataset.ready='1';
				stage.innerHTML='<div class="lo-3d-loading">Carregando modelo 3D…</div>';
				loadLib(function(){
					var mv=document.createElement('model-viewer');
					mv.setAttribute('src',src);mv.setAttribute('alt',title);
					mv.setAttribute('camera-controls','');mv.setAttribute('touch-action','pan-y');
					mv.setAttribute('autoplay','');mv.setAttribute('shadow-intensity','0.8');
					mv.setAttribute('exposure','1.05');mv.setAttribute('environment-image','neutral');
					mv.setAttribute('interaction-prompt','none');mv.setAttribute('ar','');
					stage.innerHTML='';stage.appendChild(mv);
					var close=document.createElement('button');close.type='button';close.className='lo-3d-close';close.setAttribute('aria-label','Fechar 3D');close.textContent='×';
					close.addEventListener('click',function(){stage.classList.remove('is-open');});
					var bar=document.createElement('div');bar.className='lo-3d-bar';
					var play=document.createElement('button');play.type='button';play.textContent='Pausar animação';
					play.addEventListener('click',function(){if(mv.paused){mv.play();play.textContent='Pausar animação';}else{mv.pause();play.textContent='Rodar animação';}});
					var reset=document.createElement('button');reset.type='button';reset.textContent='Recomeçar';
					reset.addEventListener('click',function(){mv.currentTime=0;mv.play();play.textContent='Pausar animação';});
					bar.appendChild(play);bar.appendChild(reset);
					var hint=document.createElement('div');hint.className='lo-3d-hint';hint.textContent='Arraste para girar · role para aproximar';
					stage.appendChild(close);stage.appendChild(bar);stage.appendChild(hint);
				});
			});
		}
		if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
	})();
	</script>
	<?php
}, 30 );
