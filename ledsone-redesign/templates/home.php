<?php
/**
 * Desenvolvido por Paulo Sergio
 * pboavadesouza@gmail.com
 */

defined( 'ABSPATH' ) || exit;

$lo_product_by_slug = function ( $slug ) {
	$post = get_page_by_path( $slug, OBJECT, 'product' );
	return $post ? wc_get_product( $post->ID ) : null;
};
$lo_display_price = function ( $p ) {
	if ( ! $p ) {
		return 0;
	}
	return $p->is_type( 'variable' ) ? (float) $p->get_variation_price( 'min', true ) : (float) wc_get_price_to_display( $p );
};
$lo_cat_min_price = function ( $cat ) use ( $lo_display_price ) {
	$min = 0;
	foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'category' => array( $cat ) ) ) as $p ) {
		$v = $lo_display_price( $p );
		if ( $v > 0 && $p->is_in_stock() && ( ! $min || $v < $min ) ) {
			$min = $v;
		}
	}
	return $min;
};
$lo_z3u = array();
foreach ( array( '160', '170', '180' ) as $lo_angle ) {
	$lo_z3u[ $lo_angle ] = $lo_product_by_slug( 'modulo-de-led-z3u-' . $lo_angle );
}
$lo_z3u_link = function ( $angle ) use ( $lo_z3u ) {
	return $lo_z3u[ $angle ] ? $lo_z3u[ $angle ]->get_permalink() : lo_rd_cat_link( 'modulos-de-led' );
};
$lo_fonte_img = lo_rd_img( 'cat-fontes' );
$lo_fonte     = $lo_product_by_slug( 'fonte-blindada-12v-100w-220v' );
if ( ! $lo_fonte ) {
	$lo_list  = wc_get_products( array( 'status' => 'publish', 'limit' => 1, 'category' => array( 'fonte-blindada' ) ) );
	$lo_fonte = $lo_list ? $lo_list[0] : null;
}

$lo_slides = array(
	array( 'type' => 'coupon', 'label' => 'Cupom ' . LO_RD_COUPON . ' — 10% de desconto' ),
	array( 'type' => 'product', 'link' => $lo_z3u_link( '160' ), 'price' => $lo_display_price( $lo_z3u['160'] ), 'img' => lo_rd_img( 'z3u-160' ), 'label' => 'INTERONE / Z3U 160°', 'eyebrow' => 'ϟ &nbsp; INTERONE ORIGINAL. EXCLUSIVO LEDS ONE.', 'title' => 'Seu projeto <br>merece <em>brilhar <br>mais.</em>', 'text' => 'Módulo Samsung INTERONE Z3U: tecnologia coreana para dar vida à sua comunicação visual.', 'cta' => 'Conhecer o Z3U 160°', 'specs' => array( 'IP68' => 'Proteção', '12V' => 'Alimentação', '160°' => 'Ângulo de luz' ), 'word' => 'ORIGINAL <br>INTERONE.', 'float' => array( 'LED Samsung original', '5 anos de garantia' ) ),
	array( 'type' => 'product', 'link' => lo_rd_cat_link( 'fita-de-led' ), 'price' => $lo_cat_min_price( 'fita-de-led' ), 'img' => lo_rd_img( 'cat-fitas' ), 'label' => 'FITAS DE LED', 'eyebrow' => 'ϟ &nbsp; LUZ EM CADA DETALHE', 'title' => 'Fita de LED <br>para <em>cada <br>ideia.</em>', 'text' => 'Fitas de LED, COB, maleáveis e sequenciais para letreiros, fachadas, sancas e vitrines.', 'cta' => 'Ver fitas de LED', 'specs' => array( '12V/24V' => 'Alimentação', 'IP20–IP68' => 'Proteção', '3000K–8000K' => 'Tonalidades' ), 'word' => 'LUZ EM <br>DETALHES.', 'float' => array( 'Rolos de 5 e 10 metros', 'Do branco quente ao frio' ) ),
	array( 'type' => 'product', 'link' => lo_rd_cat_link( 'fonte-blindada' ) ? lo_rd_cat_link( 'fonte-blindada' ) : lo_rd_cat_link( 'fontes' ), 'price' => $lo_cat_min_price( 'fonte-blindada' ), 'img' => $lo_fonte_img, 'label' => 'FONTES BLINDADAS INTERONE', 'eyebrow' => 'ϟ &nbsp; FONTES BLINDADAS INTERONE', 'title' => 'Energia certa. <br><em>Projeto <br>seguro.</em>', 'text' => 'Fontes blindadas INTERONE IP68, de 25W a 500W, para alimentar módulos e fitas com estabilidade e segurança.', 'cta' => 'Ver fontes INTERONE', 'specs' => array( '12V' => 'Saída', 'IP68' => 'Proteção', '25–500W' => 'Potência' ), 'word' => 'ENERGIA <br>INTERONE.', 'float' => array( 'Blindada e à prova d’água', 'Bivolt ou 220V' ) ),
	array( 'type' => 'product', 'link' => $lo_z3u_link( '170' ), 'price' => $lo_display_price( $lo_z3u['170'] ), 'img' => lo_rd_img( 'z3u-170' ), 'label' => 'INTERONE / Z3U 170°', 'eyebrow' => 'ϟ &nbsp; TECNOLOGIA COREANA PARA SUAS IDEIAS', 'title' => 'Mais ângulo. <br><em>Mais <br>possibilidades.</em>', 'text' => 'Conheça o módulo Samsung INTERONE Z3U 170° e encontre a solução para sua próxima comunicação visual.', 'cta' => 'Conhecer o Z3U 170°', 'specs' => array( '170°' => 'Ângulo de luz', '12V' => 'Alimentação', '0,72W' => 'Potência' ), 'word' => 'LUZ SEM <br>LIMITES.' ),
	array( 'type' => 'product', 'link' => $lo_z3u_link( '180' ), 'price' => $lo_display_price( $lo_z3u['180'] ), 'img' => lo_rd_img( 'z3u-180' ), 'label' => 'INTERONE / Z3U 180°', 'eyebrow' => 'ϟ &nbsp; DESTAQUE SUA MARCA COM INTERONE', 'title' => 'Tecnologia <br>original. <br><em>Presença real.</em>', 'text' => 'Módulo Samsung INTERONE Z3U 180°: 1,2W de potência para fazer parte do seu próximo projeto.', 'cta' => 'Conhecer o Z3U 180°', 'specs' => array( '180°' => 'Ângulo de luz', '12V' => 'Alimentação', '1,2W' => 'Potência' ), 'word' => 'DEIXE SUA <br>MARCA.' ),
);
$lo_bonus = function_exists( 'lo_rd_bonus' ) ? lo_rd_bonus() : array( 'on' => false, 'ids' => array() );
if ( $lo_bonus['on'] && $lo_bonus['ids'] ) {
	$lo_bonus_p = wc_get_product( $lo_bonus['ids'][0] );
	if ( $lo_bonus_p ) {
		$lo_bonus_img = $lo_bonus_p->get_image_id() ? wp_get_attachment_image_url( $lo_bonus_p->get_image_id(), 'large' ) : '';
		array_unshift( $lo_slides, array( 'type' => 'bonus', 'link' => $lo_bonus_p->get_permalink(), 'img' => $lo_bonus_img ? $lo_bonus_img : wc_placeholder_img_src( 'large' ), 'label' => 'Black Friday: bônus no Módulo Chocolate', 'b' => $lo_bonus ) );
	}
}
$lo_total_slides  = count( $lo_slides );
$lo_allowed_title = array( 'br' => array(), 'em' => array() );

$lo_products = wc_get_products( array(
	'status'     => 'publish',
	'limit'      => -1,
	'visibility' => 'catalog',
	'category'   => array( 'modulos-de-led' ),
	'orderby'    => 'popularity',
	'order'      => 'DESC',
) );
$lo_products = array_values( array_filter( $lo_products, function ( $p ) {
	return in_array( 'INTERONE', lo_rd_product_filters( $p ), true );
} ) );
$lo_pos = array();
foreach ( $lo_products as $lo_n => $lo_p ) {
	$lo_pos[ $lo_p->get_id() ] = $lo_n;
}
usort( $lo_products, function ( $a, $b ) use ( $lo_pos ) {
	$lo_ca = false !== stripos( $a->get_name(), 'chocolate' );
	$lo_cb = false !== stripos( $b->get_name(), 'chocolate' );
	if ( $lo_ca !== $lo_cb ) {
		return $lo_ca ? -1 : 1;
	}
	if ( $lo_ca ) {
		return $a->get_id() - $b->get_id();
	}
	$lo_sa = (int) ! $a->is_in_stock();
	$lo_sb = (int) ! $b->is_in_stock();
	if ( $lo_sa !== $lo_sb ) {
		return $lo_sa - $lo_sb;
	}
	return $lo_pos[ $a->get_id() ] - $lo_pos[ $b->get_id() ];
} );
$lo_seen = array();
foreach ( $lo_products as $lo_p ) {
	foreach ( lo_rd_product_filters( $lo_p ) as $lo_f ) {
		$lo_seen[ $lo_f ] = true;
	}
}
$lo_filter_buttons = array( 'Todos' => 'Todos', 'Ofertas' => 'ϟ Ofertas' );
foreach ( array( 'Módulos' => 'Módulos', 'INTERONE' => 'INTERONE', 'Fitas' => 'Fitas', 'Fontes' => 'Fontes', 'Neon' => 'Neon' ) as $lo_k => $lo_l ) {
	if ( isset( $lo_seen[ $lo_k ] ) ) {
		$lo_filter_buttons[ $lo_k ] = $lo_l;
	}
}

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#092b1e">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'lo-home' ); ?>>
<?php wp_body_open(); ?>
<main class="lo-scope lo-home-main">
	<section class="lo-hero lo-wrap" aria-label="Destaques da loja" aria-roledescription="carrossel" tabindex="0">
		<div class="lo-slides">
			<?php foreach ( $lo_slides as $i => $s ) : $tag = 0 === $i ? 'h1' : 'h2'; ?>
			<?php if ( 'coupon' === $s['type'] ) : ?>
			<article class="lo-slide lo-coupon-slide<?php echo 0 === $i ? ' lo-active' : ''; ?>" aria-label="<?php echo esc_attr( ( $i + 1 ) . ' de ' . $lo_total_slides . ': ' . $s['label'] ); ?>"<?php echo $i ? ' hidden' : ''; ?>>
				<div class="lo-hero-grid"></div>
				<div class="lo-slide-copy">
					<div class="lo-eyebrow">UM INCENTIVO EXTRA PARA SUA PRIMEIRA COMPRA</div>
					<<?php echo $tag; ?>>Seu projeto <br>com <em>10% <br>de desconto.</em></<?php echo $tag; ?>>
					<p>Use o cupom <strong><?php echo esc_html( LO_RD_COUPON ); ?></strong> ao finalizar sua primeira compra no site.</p>
					<div class="lo-coupon-copy-row">
						<label class="lo-sr" for="lo-coupon-code">Código do cupom</label>
						<input id="lo-coupon-code" value="<?php echo esc_attr( LO_RD_COUPON ); ?>" readonly>
						<button class="lo-button lo-leaf" id="lo-copy-coupon" type="button">Copiar cupom</button>
					</div>
					<a class="lo-text-link lo-coupon-shop" href="#lo-catalogo">Escolher produtos <?php echo lo_rd_icon( 'arrow' ); ?></a>
					<p class="lo-coupon-feedback" id="lo-coupon-feedback" role="status" aria-live="polite"></p>
				</div>
				<div class="lo-hero-visual lo-coupon-visual">
					<div class="lo-orbital"></div>
					<div class="lo-coupon-ticket">
						<span class="lo-ticket-kicker">LEDS ONE × INTERONE</span>
						<div class="lo-ticket-discount">10<span>%</span></div>
						<strong class="lo-ticket-off">DE DESCONTO</strong>
						<div class="lo-ticket-divider"></div>
						<span class="lo-ticket-label">SEU CÓDIGO PARA ECONOMIZAR</span>
						<b class="lo-ticket-code"><?php echo esc_html( LO_RD_COUPON ); ?></b>
						<span class="lo-ticket-footer">VÁLIDO NA PRIMEIRA COMPRA</span>
					</div>
					<span class="lo-coupon-spark lo-spark-one" aria-hidden="true">✳</span><span class="lo-coupon-spark lo-spark-two" aria-hidden="true">✦</span>
				</div>
			</article>
			<?php elseif ( 'bonus' === $s['type'] ) : $lo_b = $s['b']; ?>
			<article class="lo-slide lo-slide-0 lo-bonus-slide<?php echo 0 === $i ? ' lo-active' : ''; ?>" aria-label="<?php echo esc_attr( ( $i + 1 ) . ' de ' . $lo_total_slides . ': ' . $s['label'] ); ?>"<?php echo $i ? ' hidden' : ''; ?>>
				<div class="lo-hero-grid"></div>
				<div class="lo-slide-copy">
					<div class="lo-eyebrow">🎁&nbsp; BLACK FRIDAY · BÔNUS NO MÓDULO CHOCOLATE</div>
					<<?php echo $tag; ?>>Leve Chocolate. <br><em class="lo-bonus-neon">Ganhe até <br><?php echo esc_html( lo_rd_bonus_valor( $lo_b['f2v'] ) ); ?>.</em></<?php echo $tag; ?>>
					<p><?php echo wp_kses( sprintf( 'Comprando %s Módulos Chocolate, você ganha um <strong>cupom de %s</strong>. Comprando %s, o <strong>cupom é de %s</strong>. Use em qualquer produto da loja, e ele chega na hora no seu e-mail.', esc_html( lo_rd_bonus_qtd( $lo_b['f1q'] ) ), esc_html( lo_rd_bonus_valor( $lo_b['f1v'] ) ), esc_html( lo_rd_bonus_qtd( $lo_b['f2q'] ) ), esc_html( lo_rd_bonus_valor( $lo_b['f2v'] ) ) ), array( 'strong' => array() ) ); ?></p>
					<div class="lo-hero-ctas">
						<a class="lo-button lo-leaf" href="<?php echo esc_url( $s['link'] ); ?>">Quero meu bônus <?php echo lo_rd_icon( 'arrow' ); ?></a>
					</div>
					<div class="lo-hero-specs">
						<span><b><?php echo esc_html( lo_rd_bonus_qtd( $lo_b['f1q'] ) ); ?> un.</b><?php echo esc_html( lo_rd_bonus_valor( $lo_b['f1v'] ) ); ?> de bônus</span>
						<span><b><?php echo esc_html( lo_rd_bonus_qtd( $lo_b['f2q'] ) ); ?> un.</b><?php echo esc_html( lo_rd_bonus_valor( $lo_b['f2v'] ) ); ?> de bônus</span>
						<span><b>Sem validade</b>Enquanto durar o estoque</span>
					</div>
				</div>
				<div class="lo-hero-visual">
					<div class="lo-orbital"></div>
					<div class="lo-hero-word" aria-hidden="true">BÔNUS <br>CHOCOLATE.</div>
					<div class="lo-product-stage">
						<div class="lo-stage-label"><i class="lo-status-dot"></i> BLACK FRIDAY LEDS ONE</div>
						<img src="<?php echo esc_url( $s['img'] ); ?>" alt="Módulo Chocolate INTERONE K3C" loading="lazy">
						<div class="lo-stage-bottom"><span>INTERONE / CHOCOLATE K3C</span><?php echo lo_rd_icon( 'bolt' ); ?></div>
					</div>
					<div class="lo-floating-spec"><span>✓</span><div>Qualquer tonalidade conta<small>3000K, 6500K, 9000K e verde somam no pedido</small></div></div>
					<div class="lo-price-float lo-bonus-float">
						<small>Ganhe até</small><b><?php echo esc_html( lo_rd_bonus_valor( $lo_b['f2v'] ) ); ?></b>
						<a href="<?php echo esc_url( $s['link'] ); ?>">Quero meu bônus ↗</a>
					</div>
				</div>
			</article>
			<?php else : ?>
			<article class="lo-slide lo-slide-<?php echo (int) ( $i % 3 ); ?><?php echo 0 === $i ? ' lo-active' : ''; ?>" aria-label="<?php echo esc_attr( ( $i + 1 ) . ' de ' . $lo_total_slides . ': ' . $s['label'] ); ?>"<?php echo $i ? ' hidden' : ''; ?>>
				<div class="lo-hero-grid"></div>
				<div class="lo-slide-copy">
					<div class="lo-eyebrow"><?php echo wp_kses( $s['eyebrow'], array() ); ?></div>
					<<?php echo $tag; ?>><?php echo wp_kses( $s['title'], $lo_allowed_title ); ?></<?php echo $tag; ?>>
					<p><?php echo esc_html( $s['text'] ); ?></p>
					<div class="lo-hero-ctas">
						<a class="lo-button lo-leaf" href="<?php echo esc_url( $s['link'] ); ?>"><?php echo esc_html( $s['cta'] ); ?> <?php echo lo_rd_icon( 'arrow' ); ?></a>
					</div>
					<div class="lo-hero-specs">
						<?php foreach ( $s['specs'] as $v => $l ) : ?><span><b><?php echo esc_html( $v ); ?></b><?php echo esc_html( $l ); ?></span><?php endforeach; ?>
					</div>
				</div>
				<div class="lo-hero-visual">
					<div class="lo-orbital"></div>
					<div class="lo-hero-word" aria-hidden="true"><?php echo wp_kses( $s['word'], array( 'br' => array() ) ); ?></div>
					<div class="lo-product-stage">
						<div class="lo-stage-label"><i class="lo-status-dot"></i> TECNOLOGIA QUE TRANSFORMA</div>
						<img src="<?php echo $s['img']; ?>" alt="<?php echo esc_attr( $s['label'] ); ?>" loading="lazy">
						<div class="lo-stage-bottom"><span><?php echo esc_html( $s['label'] ); ?></span><?php echo lo_rd_icon( 'bolt' ); ?></div>
					</div>
					<?php if ( ! empty( $s['float'] ) ) : ?><div class="lo-floating-spec"><span>✓</span><div><?php echo esc_html( $s['float'][0] ); ?><small><?php echo esc_html( $s['float'][1] ); ?></small></div></div><?php endif; ?>
					<div class="lo-price-float">
						<?php if ( $s['price'] ) : $parts = explode( ',', number_format( $s['price'], 2, ',', '.' ) ); ?>
							<small>A partir de</small><b>R$ <?php echo esc_html( $parts[0] ); ?><span>,<?php echo esc_html( $parts[1] ); ?></span></b>
						<?php else : ?>
							<small>LEDS ONE</small><b><?php echo esc_html( $s['label'] ); ?></b>
						<?php endif; ?>
						<a href="<?php echo esc_url( $s['link'] ); ?>">Ver produtos ↗</a>
					</div>
				</div>
			</article>
			<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<div class="lo-carousel-bottom">
			<span>TECNOLOGIA QUE ACENDE POSSIBILIDADES</span>
			<div class="lo-slide-controls">
				<button class="lo-previous" type="button" aria-label="Destaque anterior">←</button>
				<div class="lo-dots" role="group" aria-label="Selecionar destaque">
					<?php foreach ( $lo_slides as $d => $s ) : ?>
						<button type="button" data-go="<?php echo (int) $d; ?>" aria-label="<?php echo esc_attr( 'Destaque ' . ( $d + 1 ) . ': ' . $s['label'] ); ?>"<?php echo 0 === $d ? ' aria-current="true"' : ''; ?>></button>
					<?php endforeach; ?>
				</div>
				<button class="lo-next" type="button" aria-label="Próximo destaque">→</button>
				<button class="lo-play-toggle" type="button" aria-label="Pausar carrossel">Ⅱ</button>
			</div>
			<span id="lo-slide-status" class="lo-sr" aria-live="polite"></span>
		</div>
	</section>
	<?php do_action( 'lo_rd_depois_hero' ); ?>

	<div class="lo-trust lo-wrap">
		<div><?php echo lo_rd_icon( 'truck' ); ?><span><b>Frete grátis</b><small>Em compras a partir de R$ 2.000</small></span></div>
		<div><?php echo lo_rd_icon( 'shield' ); ?><span><b>Garantia de 90 dias</b><small>5 anos nos módulos INTERONE</small></span></div>
		<div><?php echo lo_rd_icon( 'bolt' ); ?><span><b>Pix e cartão</b><small>Pagamento 100% seguro</small></span></div>
		<a href="<?php echo lo_rd_wa_url(); ?>" target="_blank" rel="noopener"><?php echo lo_rd_icon( 'wa' ); ?><span><b>Atendimento especializado</b><small>Seg. a sex., das 8h às 18h ↗</small></span></a>
	</div>

	<section class="lo-shipping-campaign lo-wrap" aria-label="Frete grátis a partir de dois mil reais">
		<div class="lo-shipping-icon"><?php echo lo_rd_icon( 'truck' ); ?></div>
		<div class="lo-shipping-copy">
			<div class="lo-eyebrow">SEU PROJETO VAI MAIS LONGE</div>
			<h2>O brilho é seu. <br><em>O frete é por nossa conta.</em></h2>
			<p><strong>Frete grátis</strong> em compras a partir de <b>R$ 2.000</b>.</p>
			<small>Confira as condições para o seu endereço no carrinho.</small>
		</div>
		<div class="lo-shipping-action">
			<span class="lo-shipping-stamp">FRETE <br><b>GRÁTIS</b><span>A PARTIR DE R$ 2.000</span></span>
			<a class="lo-button lo-dark" href="#lo-catalogo">Escolher produtos <?php echo lo_rd_icon( 'arrow' ); ?></a>
		</div>
	</section>

	<section class="lo-category-section lo-wrap">
		<div class="lo-section-heading">
			<div><div class="lo-eyebrow lo-green">ENCONTRE SUA SOLUÇÃO</div><h2>O que vamos iluminar hoje?</h2></div>
			<a href="<?php echo esc_url( lo_rd_shop_link() ); ?>" class="lo-under-link">Ver todos os produtos ↗</a>
		</div>
		<div class="lo-category-cards">
			<?php foreach ( lo_rd_main_categories() as $n => $cat ) : $link = lo_rd_cat_link( $cat['slug'] ); if ( ! $link ) { continue; } ?>
				<a href="<?php echo esc_url( $link ); ?>">
					<span class="lo-category-index"><?php echo esc_html( sprintf( '%02d', $n + 1 ) ); ?></span>
					<img src="<?php echo lo_rd_img( $cat['img'] ); ?>" alt="" loading="lazy">
					<div><h3><?php echo esc_html( $cat['label'] ); ?></h3><p><?php echo esc_html( $cat['desc'] ); ?></p></div>
					<span class="lo-round-arrow">↗</span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="lo-catalog-section lo-wrap" id="lo-catalogo">
		<div class="lo-section-heading">
			<div><div class="lo-eyebrow lo-green">SELEÇÃO LEDS ONE</div><h2>Prontos para o seu próximo projeto<span class="lo-green-dot">.</span></h2></div>
			<div class="lo-catalog-note">Preços e estoque <br><small>atualizados em tempo real</small></div>
		</div>
		<div class="lo-catalog-toolbar">
			<div class="lo-filters" role="group" aria-label="Filtrar produtos">
				<?php foreach ( $lo_filter_buttons as $key => $label ) : ?>
					<button type="button" data-filter="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo 'Todos' === $key ? 'true' : 'false'; ?>"<?php echo 'Todos' === $key ? ' class="lo-selected"' : ''; ?>><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>
			<label class="lo-sort-label">Ordenar
				<select id="lo-sort">
					<option value="featured">Destaques</option>
					<option value="low">Menor preço</option>
					<option value="high">Maior preço</option>
					<option value="discount">Maior desconto</option>
				</select>
			</label>
		</div>
		<div class="lo-results-row"><span id="lo-results-count" aria-live="polite"></span></div>
		<div id="lo-products" class="lo-products">
			<?php foreach ( $lo_products as $n => $lo_product ) { echo lo_rd_product_card( $lo_product, $n ); }?>
		</div>
		<button type="button" class="lo-full-catalog" id="lo-show-more" hidden>Mostrar mais produtos <?php echo lo_rd_icon( 'arrow' ); ?></button>
		<a class="lo-full-catalog" href="<?php echo esc_url( lo_rd_shop_link() ); ?>">Ver o catálogo completo por categoria <?php echo lo_rd_icon( 'arrow' ); ?></a>
	</section>

	<?php
	$lo_offer_ids = function_exists( 'wc_get_product_ids_on_sale' ) ? array_map( 'absint', wc_get_product_ids_on_sale() ) : array();
	$lo_offers    = $lo_offer_ids ? wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'visibility' => 'catalog', 'include' => $lo_offer_ids ) ) : array();
	usort( $lo_offers, function ( $a, $b ) {
		$lo_sa = (int) ! $a->is_in_stock();
		$lo_sb = (int) ! $b->is_in_stock();
		if ( $lo_sa !== $lo_sb ) {
			return $lo_sa - $lo_sb;
		}
		return (int) lo_rd_discount_percent( $b ) - (int) lo_rd_discount_percent( $a );
	} );
	if ( $lo_offers ) :
	?>
	<section class="lo-catalog-section lo-offers-section lo-wrap" id="lo-ofertas" aria-label="Produtos em promoção">
		<div class="lo-section-heading">
			<div><div class="lo-eyebrow lo-green">ϟ OFERTAS LEDS ONE</div><h2>Em promoção agora<span class="lo-green-dot">.</span></h2></div>
			<div class="lo-catalog-note"><?php echo esc_html( sprintf( _n( '%d produto', '%d produtos', count( $lo_offers ), 'ledsone-redesign' ), count( $lo_offers ) ) ); ?> <br><small>com preço reduzido</small></div>
		</div>
		<div class="lo-products lo-offers-grid">
			<?php foreach ( $lo_offers as $n => $lo_offer ) { echo lo_rd_product_card( $lo_offer, $n ); } ?>
		</div>
	</section>
	<?php endif; ?>

	<section class="lo-feature-banners lo-wrap">
		<a href="<?php echo esc_url( lo_rd_cat_link( 'mangueiras-led' ) ); ?>" class="lo-neon-banner lo-fx-card">
			<span class="lo-fx-border" aria-hidden="true"></span><span class="lo-fx-grid" aria-hidden="true"></span><span class="lo-neon-glow" aria-hidden="true"></span>
			<span class="lo-eyebrow">FORMAS LIVRES. IDEIAS ACESAS.</span>
			<h2>Sua ideia não tem <br>limites. Sua luz <br><em>também não.</em></h2>
			<span class="lo-fx-chips"><span>NEON 2ª GERAÇÃO</span><span>6MM</span><span>KIT COM FITA DE 10 M</span></span>
			<span class="lo-banner-cta">Conheça a linha Neon <span>↗</span></span>
			<div class="lo-neon-drawing" aria-hidden="true"></div>
		</a>
		<a href="<?php echo esc_url( lo_rd_cat_link( 'fonte-blindada' ) ? lo_rd_cat_link( 'fonte-blindada' ) : lo_rd_cat_link( 'fontes' ) ); ?>" class="lo-power-banner lo-fx-card">
			<span class="lo-fx-border" aria-hidden="true"></span><span class="lo-fx-grid" aria-hidden="true"></span>
			<svg class="lo-circuit" viewBox="0 0 600 340" preserveAspectRatio="none" aria-hidden="true">
				<path class="lo-trace" d="M0 290 H180 L220 250 H360 L400 210 H600"/><path class="lo-pulse" d="M0 290 H180 L220 250 H360 L400 210 H600"/>
				<path class="lo-trace" d="M600 70 H470 L440 100 H300 L270 130 H140"/><path class="lo-pulse lo-p2" d="M600 70 H470 L440 100 H300 L270 130 H140"/>
				<path class="lo-trace" d="M330 340 V300 L360 270 H600"/><path class="lo-pulse lo-p3" d="M330 340 V300 L360 270 H600"/>
				<circle class="lo-node" cx="220" cy="250" r="3"/><circle class="lo-node" cx="440" cy="100" r="3"/><circle class="lo-node" cx="360" cy="270" r="3"/>
			</svg>
			<span class="lo-power-glow" aria-hidden="true"></span>
			<span class="lo-eyebrow">A BASE DE UM GRANDE PROJETO</span>
			<h2>Energia certa. <br>Resultado <br><em>extraordinário.</em></h2>
			<span class="lo-fx-chips"><span>INTERONE</span><span>IP68</span><span>25W A 500W</span></span>
			<span class="lo-banner-cta">Encontre sua fonte <span>↗</span></span>
			<img src="<?php echo lo_rd_img( 'banner-fonte' ); ?>" alt="" loading="lazy">
		</a>
	</section>

	<section class="lo-interone-section lo-fx-dark">
		<span class="lo-fx-grid" aria-hidden="true"></span>
		<div class="lo-wrap lo-interone-inner">
			<div class="lo-interone-art">
				<div class="lo-circuit-ring"></div><div class="lo-circuit-ring lo-ring-2"></div>
				<span class="lo-orbit" aria-hidden="true"></span><span class="lo-orbit lo-o2" aria-hidden="true"></span>
				<div class="lo-official-plate lo-plate-glass"><img src="<?php echo lo_rd_img( 'logo-light' ); ?>" alt="LEDS ONE — distribuidor exclusivo INTERONE" width="520" height="269" loading="lazy"></div>
				<span class="lo-art-corner">TECNOLOGIA ORIGINAL / POSSIBILIDADES REAIS</span>
			</div>
			<div class="lo-interone-copy">
				<div class="lo-eyebrow lo-green">TECNOLOGIA QUE VOCÊ RECONHECE</div>
				<h2>O original faz <br>toda a <em>diferença.</em></h2>
				<p>Da escolha do módulo ao último detalhe da instalação, a luz certa valoriza o seu trabalho. Conheça a linha INTERONE, com distribuição exclusiva da LEDS ONE.</p>
				<div class="lo-stats">
					<div><b>5 anos</b><small>de garantia nos módulos INTERONE</small></div>
					<div><b>Samsung</b><small>LED original em cada módulo</small></div>
					<div><b>Exclusiva</b><small>distribuição LEDS ONE</small></div>
				</div>
				<a class="lo-button lo-leaf" href="<?php echo esc_url( lo_rd_cat_link( 'interone' ) ); ?>">Conhecer a linha INTERONE <?php echo lo_rd_icon( 'arrow' ); ?></a>
			</div>
		</div>
	</section>

	<section class="lo-faq-section lo-wrap">
		<div>
			<div class="lo-eyebrow lo-green">PODE CONTAR COM A GENTE</div>
			<h2>Uma luz nas <br>suas dúvidas.</h2>
			<p>Ficou alguma dúvida? Nossa equipe atende de segunda a sexta, das 8h às 18h.</p>
			<a class="lo-under-link" href="<?php echo lo_rd_wa_url( 'Olá! Tenho uma dúvida sobre um produto.' ); ?>" target="_blank" rel="noopener">Falar com um especialista ↗</a>
		</div>
		<div class="lo-faqs">
			<details><summary>Como faço meu pedido?<span>+</span></summary><p>Escolha o produto, selecione a opção (tonalidade ou quantidade, quando houver) e clique em “Adicionar ao carrinho”. No carrinho você calcula o frete, aplica cupom e finaliza com Pix ou cartão.</p></details>
			<details><summary>Qual é a garantia dos produtos?<span>+</span></summary><p>Todos os produtos têm 90 dias de garantia contra defeitos. Os módulos de LED INTERONE têm 5 anos de garantia.</p></details>
			<details><summary>Posso trocar ou devolver?<span>+</span></summary><p>Sim. Você pode pedir troca ou devolução em até 30 dias após o recebimento. Veja todos os detalhes na nossa política de troca e devolução.</p></details>
			<details><summary>Tem frete grátis?<span>+</span></summary><p>Sim, em compras a partir de R$ 2.000. O valor e o prazo do frete para o seu endereço aparecem no carrinho, antes de finalizar.</p></details>
			<details><summary>Como escolher o LED ideal para meu projeto?<span>+</span></summary><p>Considere o uso, a tensão, a potência, a temperatura de cor e a proteção necessária. Cada página de produto traz a ficha técnica completa, e nossa equipe ajuda pelo WhatsApp se precisar.</p></details>
		</div>
	</section>

	<section class="lo-bottom-cta"><div class="lo-wrap">
		<div><span class="lo-eyebrow">DO PRIMEIRO LED AO PROJETO COMPLETO</span><h2>Vamos fazer sua ideia brilhar?</h2></div>
		<a class="lo-button lo-leaf" href="#lo-catalogo">Escolher meus produtos <?php echo lo_rd_icon( 'arrow' ); ?></a>
	</div></section>
</main>
<?php wp_footer(); ?>
</body>
</html>
