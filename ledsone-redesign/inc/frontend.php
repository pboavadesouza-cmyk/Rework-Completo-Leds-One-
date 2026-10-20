<?php
/**
 * Camada visual no site. Nada aqui altera dados ou regras do WooCommerce:
 * só troca header, rodapé, home, cards e estilos quando lo_rd_active() é verdadeiro.
 */

defined( 'ABSPATH' ) || exit;

/* Contador do carrinho no header novo, atualizado pelo próprio WooCommerce após "adicionar ao carrinho". */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$count = lo_rd_cart_count();
	$fragments['span.lo-cart-count'] = '<span class="lo-cart-count lo-count">' . (int) $count . '</span>';
	$fragments['b.lo-cart-total']    = '<b class="lo-cart-total">' . ( $count ? lo_rd_cart_total_html() : 'Vazio' ) . '</b>';
	return $fragments;
} );

/* Página "Ofertas": a própria loja filtrada pelos produtos em promoção. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! lo_rd_is_offers() || ! function_exists( 'wc_get_product_ids_on_sale' ) ) {
		return;
	}
	if ( $q->is_post_type_archive( 'product' ) || $q->get( 'post_type' ) === 'product' || (int) $q->get( 'page_id' ) === wc_get_page_id( 'shop' ) ) {
		$ids = wc_get_product_ids_on_sale();
		$q->set( 'post__in', $ids ? array_map( 'absint', $ids ) : array( 0 ) );
	}
} );

add_action( 'wp', function () {
	if ( ! lo_rd_active() ) {
		return;
	}

	add_filter( 'body_class', function ( $classes ) {
		$classes[] = 'lo-body';
		$classes[] = 'lo-on';
		return $classes;
	} );

	add_action( 'wp_enqueue_scripts', 'lo_rd_enqueue', 50 );
	add_action( 'wp_body_open', 'lo_rd_render_header', 1 );
	add_action( 'wp_body_open', 'lo_rd_render_archive_hero', 5 );
	add_action( 'wp_body_open', 'lo_rd_render_buy_hero', 5 );
	add_action( 'woocommerce_review_order_after_submit', 'lo_rd_checkout_secure_note' );
	add_action( 'wp_footer', 'lo_rd_render_footer', 5 );

	/* Home nova. */
	add_filter( 'template_include', function ( $template ) {
		return is_front_page() ? LO_RD_DIR . 'templates/home.php' : $template;
	}, 99 );

	/* Card novo nas listagens do WooCommerce (categorias, busca, loja, relacionados). */
	add_filter( 'wc_get_template_part', function ( $template, $slug, $name ) {
		if ( 'content' === $slug && 'product' === $name ) {
			return LO_RD_DIR . 'templates/content-product.php';
		}
		return $template;
	}, 99, 3 );

	/* Página do produto: preço e botão de compra antes do texto longo. */
	if ( is_product() ) {
		$prio = has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt' );
		if ( false !== $prio ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', $prio );
			add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 45 );
		}
	}
}, 20 );

function lo_rd_enqueue() {
	wp_enqueue_style( 'lo-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&family=Manrope:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'lo-design', LO_RD_URL . 'assets/css/lo-design.css', array(), LO_RD_VER );
	wp_enqueue_style( 'lo-site', LO_RD_URL . 'assets/css/lo-site.css', array( 'lo-design' ), LO_RD_VER );
	wp_enqueue_script( 'lo-site', LO_RD_URL . 'assets/js/lo.js', array( 'jquery' ), LO_RD_VER, true );
	wp_localize_script( 'lo-site', 'LO_RD', array(
		'cartUrl' => esc_url_raw( wc_get_cart_url() ),
		'coupon'  => LO_RD_COUPON,
	) );
	if ( function_exists( 'is_woocommerce' ) && ! wp_script_is( 'wc-add-to-cart', 'enqueued' ) ) {
		wp_enqueue_script( 'wc-add-to-cart' );
	}
	if ( ! wp_script_is( 'wc-cart-fragments', 'enqueued' ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}
}

/** Header novo: topo, logo, busca da loja, conta, favoritos, carrinho e menu de categorias. */
function lo_rd_render_header() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	lo_rd_svg_defs();
	$count       = lo_rd_cart_count();
	$current_cat = is_product_category() ? get_queried_object()->slug : '';
	$wishlist    = lo_rd_wishlist_url();
	$account     = wc_get_page_permalink( 'myaccount' );
	?>
	<div class="lo-scope lo-site-header">
		<a class="lo-skip" href="#lo-content-start">Pular para o conteúdo</a>
		<div class="lo-topbar"><div class="lo-wrap">
			<span><i class="lo-status-dot"></i> DISTRIBUIDOR EXCLUSIVO INTERONE</span>
			<span>Frete grátis em compras a partir de <b>R$ 2.000</b></span>
			<a href="<?php echo lo_rd_wa_url(); // phpcs:ignore WordPress.Security.EscapeOutput ?>" target="_blank" rel="noopener">Atendimento seg. a sex., 8h às 18h</a>
		</div></div>
		<header>
			<div class="lo-wrap lo-header-main">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="lo-logo" aria-label="LEDS ONE — início"><img src="<?php echo lo_rd_img( 'logo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" alt="LEDS ONE — distribuidor exclusivo INTERONE" width="700" height="328"></a>
				<form id="lo-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<label class="lo-sr" for="lo-q">Buscar produtos</label>
					<input type="search" id="lo-q" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" autocomplete="off" placeholder="Encontre a luz certa para o seu projeto">
					<input type="hidden" name="post_type" value="product">
					<button type="submit" aria-label="Buscar produtos"><?php echo lo_rd_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				</form>
				<div class="lo-header-actions">
					<a class="lo-account" href="<?php echo esc_url( $account ); ?>">
						<?php echo is_user_logged_in() ? 'Olá!' : 'Entrar ou cadastrar'; ?><b>Minha conta</b>
					</a>
					<?php if ( $wishlist ) : ?>
						<a class="lo-icon-button" href="<?php echo esc_url( $wishlist ); ?>" aria-label="Meus favoritos"><?php echo lo_rd_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php endif; ?>
					<a class="lo-quote-open lo-cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="Abrir carrinho">
						<span class="lo-cart-icon"><?php echo lo_rd_icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="lo-cart-count lo-count"><?php echo (int) $count; ?></span></span>
						<span>Meu carrinho<b class="lo-cart-total"><?php echo $count ? lo_rd_cart_total_html() : 'Vazio'; // phpcs:ignore WordPress.Security.EscapeOutput ?></b></span>
					</a>
				</div>
			</div>
		</header>
		<nav class="lo-nav lo-wrap" aria-label="Menu principal">
			<button class="lo-department-button" type="button" aria-expanded="false" aria-controls="lo-departments"><?php echo lo_rd_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span>Todas as categorias</span> ⌄</button>
			<?php foreach ( lo_rd_main_categories() as $cat ) : $link = lo_rd_cat_link( $cat['slug'] ); if ( ! $link ) { continue; } ?>
				<a href="<?php echo esc_url( $link ); ?>"<?php echo $current_cat === $cat['slug'] ? ' aria-current="page"' : ''; ?>><?php echo lo_rd_icon( $cat['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $cat['label'] ); ?></span></a>
			<?php endforeach; ?>
			<?php $inter = lo_rd_cat_link( 'interone' ); if ( $inter ) : ?>
				<a href="<?php echo esc_url( $inter ); ?>"<?php echo 'interone' === $current_cat ? ' aria-current="page"' : ''; ?>><?php echo lo_rd_icon( 'chip' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Linha INTERONE <span class="lo-mini-tag">EXCLUSIVO</span></a>
			<?php endif; ?>
			<a class="lo-nav-offers" href="<?php echo esc_url( lo_rd_shop_link( true ) ); ?>"<?php echo lo_rd_is_offers() ? ' aria-current="page"' : ''; ?>><?php echo lo_rd_icon( 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Ofertas</a>
			<div id="lo-departments" hidden>
				<a href="<?php echo esc_url( lo_rd_shop_link() ); ?>"><?php echo lo_rd_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Todos os produtos ↗</a>
				<?php foreach ( array_merge( lo_rd_main_categories(), lo_rd_extra_categories() ) as $cat ) : $link = lo_rd_cat_link( $cat['slug'] ); if ( ! $link ) { continue; } ?>
					<a href="<?php echo esc_url( $link ); ?>"><?php echo lo_rd_icon( $cat['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $cat['label'] ); ?> ↗</a>
				<?php endforeach; ?>
				<a href="<?php echo esc_url( lo_rd_shop_link( true ) ); ?>"><?php echo lo_rd_icon( 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Ofertas ↗</a>
			</div>
		</nav>
	</div>
	<div class="lo-scope lo-mini-bar">
		<button type="button" class="lo-mini-btn lo-mini-cats" aria-label="Ver categorias"><?php echo lo_rd_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<a class="lo-mini-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="LEDS ONE — início"><img src="<?php echo lo_rd_img( 'logo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" alt="" width="700" height="328"></a>
		<button type="button" class="lo-mini-btn lo-mini-search" aria-label="Buscar produtos"><?php echo lo_rd_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<a class="lo-mini-btn lo-mini-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="Abrir carrinho"><?php echo lo_rd_icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="lo-cart-count lo-count"><?php echo (int) $count; ?></span></a>
	</div>
	<span id="lo-content-start"></span>
	<?php
}

/** Faixa de topo das páginas de categoria, loja, ofertas e busca. */
function lo_rd_render_archive_hero() {
	if ( ! ( is_shop() || is_product_category() || is_product_tag() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) ) {
		return;
	}
	$eyebrow = 'CATÁLOGO LEDS ONE';
	$title   = 'Todos os produtos';
	$text    = 'Módulos INTERONE, fitas, neon, fontes e acessórios para o seu projeto de comunicação visual.';
	$img     = 'cat-modulos';
	$hero_icon = 'grid';
	$crumb   = '';

	if ( is_product_category() || is_product_tag() ) {
		$term    = get_queried_object();
		$title   = $term->name;
		$eyebrow = 'CATEGORIA';
		$desc    = wp_strip_all_tags( term_description( $term ) );
		$text    = $desc ? wp_trim_words( $desc, 28, '…' ) : 'Encontre a luz certa para o seu projeto.';
		$crumb   = $term->name;
		foreach ( lo_rd_main_categories() as $cat ) {
			if ( $cat['slug'] === $term->slug ) {
				$title = $cat['label'];
				$img   = $cat['img'];
				if ( ! $desc ) {
					$text = $cat['desc'] . '.';
				}
			}
		}
		// Subcategorias e categorias extras: imagem do próprio tipo de produto, ou um ícone quando não houver foto adequada.
		if ( ! in_array( $term->slug, wp_list_pluck( lo_rd_main_categories(), 'slug' ), true ) ) {
			$lo_visual = lo_rd_term_visual( $term );
			$img       = $lo_visual['img'];
			$hero_icon = $lo_visual['icon'];
		}
		if ( 'interone' === $term->slug ) {
			$title = 'Linha INTERONE';
			$text  = 'Módulos com LED Samsung original, distribuídos com exclusividade pela LEDS ONE. 5 anos de garantia.';
			$img   = 'z3u-160';
		}
	} elseif ( lo_rd_is_offers() ) {
		$eyebrow = 'ϟ OFERTAS';
		$title   = 'Ofertas da semana';
		$text    = 'Produtos com preço especial. Use também o cupom ' . LO_RD_COUPON . ' na primeira compra.';
		$crumb   = 'Ofertas';
		$img     = 'cat-fitas';
	} elseif ( is_search() ) {
		$eyebrow = 'BUSCA';
		$title   = sprintf( 'Resultados para “%s”', get_search_query() );
		$text    = 'Não encontrou? Fale com a nossa equipe pelo WhatsApp.';
		$crumb   = 'Busca';
	}
	?>
	<div class="lo-scope lo-wrap">
		<section class="lo-category-hero">
			<div class="lo-collection-orbit" aria-hidden="true"></div>
			<nav aria-label="Você está em"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Início</a> / <?php if ( $crumb ) : ?><a href="<?php echo esc_url( lo_rd_shop_link() ); ?>">Loja</a> / <?php echo esc_html( $crumb ); ?><?php else : ?>Loja<?php endif; ?></nav>
			<div class="lo-category-hero-content">
				<div>
					<div class="lo-eyebrow"><?php echo esc_html( $eyebrow ); ?></div>
					<h1><?php echo esc_html( $title ); ?></h1>
					<p><?php echo esc_html( $text ); ?></p>
				</div>
				<?php if ( $img ) : ?>
				<img src="<?php echo lo_rd_img( $img ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" alt="" aria-hidden="true">
				<?php else : ?>
				<span class="lo-category-hero-mark" aria-hidden="true"><?php echo lo_rd_icon( $hero_icon ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<?php endif; ?>
			</div>
		</section>
	</div>
	<?php
}

/** Faixa de topo do carrinho, do checkout e da confirmação do pedido, com as etapas da compra. */
function lo_rd_render_buy_hero() {
	if ( ! function_exists( 'is_cart' ) ) {
		return;
	}
	$received = is_checkout() && is_wc_endpoint_url( 'order-received' );
	if ( is_cart() ) {
		$step    = 1;
		$eyebrow = 'COMPRA SEGURA';
		$title   = 'Seu carrinho';
		$text    = 'Confira os itens, ajuste as quantidades e siga para a entrega e o pagamento.';
		$crumb   = 'Carrinho';
	} elseif ( $received ) {
		$step    = 3;
		$eyebrow = 'PEDIDO CONFIRMADO';
		$title   = 'Obrigado pela compra!';
		$text    = 'Recebemos o seu pedido. Os detalhes estão logo abaixo.';
		$crumb   = 'Pedido recebido';
	} elseif ( is_checkout() ) {
		$step    = 2;
		$eyebrow = 'ÚLTIMA ETAPA';
		$title   = 'Finalizar pedido';
		$text    = 'Preencha seus dados, escolha a entrega e a forma de pagamento.';
		$crumb   = 'Finalizar pedido';
	} else {
		return;
	}
	$steps = array(
		1 => 'Carrinho',
		2 => 'Entrega e pagamento',
		3 => 'Confirmação',
	);
	?>
	<div class="lo-scope lo-wrap">
		<section class="lo-buy-hero">
			<nav class="lo-buy-crumb" aria-label="Você está em"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Início</a> / <?php echo esc_html( $crumb ); ?></nav>
			<div class="lo-buy-hero-row">
				<div class="lo-buy-hero-text">
					<div class="lo-eyebrow"><?php echo esc_html( $eyebrow ); ?></div>
					<h1><?php echo esc_html( $title ); ?></h1>
					<p><?php echo esc_html( $text ); ?></p>
				</div>
				<ol class="lo-steps" aria-label="Etapas da compra">
					<?php foreach ( $steps as $n => $label ) : $state = $n < $step ? 'is-done' : ( $n === $step ? 'is-current' : '' ); ?>
						<li class="<?php echo esc_attr( $state ); ?>"<?php echo $n === $step ? ' aria-current="step"' : ''; ?>>
							<?php if ( 1 === $n && 2 === $step ) : ?><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php endif; ?>
							<span class="lo-step-num"><?php echo $n < $step ? '✓' : (int) $n; ?></span>
							<span class="lo-step-label"><?php echo esc_html( $label ); ?></span>
							<?php if ( 1 === $n && 2 === $step ) : ?></a><?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
			<?php if ( ! $received ) : ?>
				<ul class="lo-buy-trust">
					<li><?php echo lo_rd_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Ambiente seguro</li>
					<li><?php echo lo_rd_icon( 'card' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Pix ou cartão de crédito</li>
					<li><?php echo lo_rd_icon( 'truck' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Frete grátis acima de R$ 2.000</li>
					<li><a href="<?php echo lo_rd_wa_url( 'Olá! Estou finalizando uma compra no site e tenho uma dúvida.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" target="_blank" rel="noopener"><?php echo lo_rd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Dúvidas? <?php echo esc_html( LO_RD_WA_LABEL ); ?></a></li>
				</ul>
			<?php endif; ?>
		</section>
	</div>
	<?php
}

/** Aviso de segurança logo abaixo do botão "Finalizar pedido". */
function lo_rd_checkout_secure_note() {
	echo '<p class="lo-secure-note">' . lo_rd_icon( 'lock' ) . '<span>Ambiente seguro. O pagamento é processado pelo Asaas.</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/** Rodapé novo e botão do WhatsApp. */
function lo_rd_render_footer() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	$pages = array(
		'Quem somos'                   => home_url( '/quem-somos/' ),
		'Contato'                      => home_url( '/contato/' ),
		'Rastrear encomenda'           => home_url( '/rastrear-encomenda/' ),
		'Perguntas frequentes'         => home_url( '/perguntas-e-respostas/' ),
		'Política de troca e devolução'=> home_url( '/politica-de-troca-e-devolucao/' ),
		'Política de privacidade'      => home_url( '/politica-de-privacidade/' ),
	);
	?>
	<footer class="lo-scope lo-site-footer"><div class="lo-wrap">
		<div class="lo-footer-main">
			<div class="lo-footer-brand">
				<img src="<?php echo lo_rd_img( 'logo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" alt="LEDS ONE — distribuidor exclusivo INTERONE" width="700" height="328" loading="lazy">
				<p>Tecnologia, iluminação e possibilidades.<br>Seu próximo projeto começa aqui.</p>
				<p class="lo-footer-legal">LEDS ONE · CNPJ 22.895.556/0001-26</p>
			</div>
			<div>
				<h3>Explore</h3>
				<?php foreach ( lo_rd_main_categories() as $cat ) : $link = lo_rd_cat_link( $cat['slug'] ); if ( $link ) : ?>
					<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $cat['label'] ); ?></a>
				<?php endif; endforeach; ?>
				<a href="<?php echo esc_url( lo_rd_shop_link( true ) ); ?>">Ofertas</a>
				<a href="<?php echo esc_url( lo_rd_shop_link() ); ?>">Todos os produtos</a>
			</div>
			<div>
				<h3>LEDS ONE</h3>
				<?php foreach ( $pages as $label => $url ) : ?>
					<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">Minha conta</a>
			</div>
			<div>
				<h3>Vamos conversar</h3>
				<a href="<?php echo lo_rd_wa_url(); // phpcs:ignore WordPress.Security.EscapeOutput ?>" target="_blank" rel="noopener">WhatsApp <?php echo esc_html( LO_RD_WA_LABEL ); ?> ↗</a>
				<p>Atendimento de segunda a sexta,<br>das 8h às 18h.</p>
				<p>Av. Prudente de Morais, 493 - 02<br>Zona 7 · Maringá, PR</p>
				<span class="lo-payment-label">PAGAMENTO: PIX · VISA · MASTERCARD · ELO</span>
			</div>
		</div>
		<div class="lo-footer-bottom">
			<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> LEDS ONE. Todos os direitos reservados.</span>
			<span>Garantia de 90 dias · 5 anos nos módulos INTERONE · Troca em até 30 dias</span>
			<a href="#" class="lo-back-top">Voltar ao topo ↑</a>
		</div>
	</div></footer>

	<div class="lo-scope lo-whatsapp-widget">
		<a class="lo-mascot" href="<?php echo lo_rd_wa_url( 'Olá! Vim pelo site da LEDS ONE e preciso de ajuda.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">
			<div class="lo-mascot-bubble">Precisa de ajuda?</div>
			<svg class="lo-robot" viewBox="0 0 150 150" fill="none"><ellipse cx="63" cy="140" rx="35" ry="5" fill="#082b2020"/><g class="lo-robot-body"><path d="M43 120 37 134h21l5-11m16-3 8 14H67l-3-11" fill="#163e2a"/><rect x="36" y="83" width="55" height="43" rx="18" fill="#a5e96d" stroke="#173f2b" stroke-width="3"/><path d="m65 92-10 14h9l-3 12 15-16H65l4-10" fill="#245b35"/><path d="M34 93c-15 3-18 16-9 22" stroke="#173f2b" stroke-width="9" stroke-linecap="round"/><g class="lo-pointing-arm"><path d="M91 95c14 2 18 6 28 6" stroke="#173f2b" stroke-width="9" stroke-linecap="round"/><path d="M115 94h15m-15 5 23 1m-21 5 14 1" stroke="#a5e96d" stroke-width="7" stroke-linecap="round"/></g><path d="M62 32V21" stroke="#173f2b" stroke-width="4"/><circle class="lo-antenna" cx="62" cy="17" r="7" fill="#8ce549" stroke="#173f2b" stroke-width="3"/><rect x="18" y="43" width="14" height="26" rx="7" fill="#70be48"/><rect x="95" y="43" width="14" height="26" rx="7" fill="#70be48"/><rect x="25" y="31" width="77" height="57" rx="23" fill="#eaffdf" stroke="#173f2b" stroke-width="3"/><rect x="34" y="41" width="59" height="36" rx="13" fill="#103a28"/><g class="lo-normal-eyes" fill="#b7ff7d"><ellipse cx="48" cy="54" rx="4" ry="6"/><ellipse cx="79" cy="54" rx="4" ry="6"/></g><g class="lo-happy-eyes" stroke="#b7ff7d" stroke-width="4" stroke-linecap="round"><path d="M43 55q5-10 10 0M74 55q5-10 10 0"/></g><path d="M56 65q8 7 16 0" stroke="#b7ff7d" stroke-width="3" stroke-linecap="round"/><ellipse class="lo-blush" cx="42" cy="65" rx="5" ry="3" fill="#fca994"/><ellipse class="lo-blush" cx="84" cy="65" rx="5" ry="3" fill="#fca994"/></g></svg>
		</a>
		<a class="lo-whatsapp-button" href="<?php echo lo_rd_wa_url( 'Olá! Vim pelo site da LEDS ONE e tenho uma dúvida.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" target="_blank" rel="noopener" aria-label="Tirar dúvidas com a LEDS ONE no WhatsApp"><?php echo lo_rd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
	</div>
	<div id="lo-toast" class="lo-scope" role="status" aria-live="polite"></div>
	<?php
}


/* Página Contato no visual novo. */
add_action( 'template_redirect', function () {
	if ( ! lo_rd_active() || ! is_page( 'contato' ) ) {
		return;
	}
	lo_rd_render_contact_page();
	exit;
}, 20 );

function lo_rd_render_contact_page() {
	$address  = 'Av. Prudente de Morais, 493 - 02, Zona 7, Maringá - PR';
	$maps_q   = rawurlencode( 'Av. Prudente de Morais, 493 - 02 - Zona 7, Maringá - PR' );
	$email    = 'ecommerceledsone@gmail.com';
	$wa_text  = 'Olá! Vim pela página de contato da LEDS ONE.';
	$helpers  = array(
		array( 'icon' => 'truck', 'title' => 'Rastrear encomenda', 'text' => 'Acompanhe a entrega do seu pedido.', 'url' => home_url( '/rastrear-encomenda/' ) ),
		array( 'icon' => 'shield', 'title' => 'Trocas e devoluções', 'text' => 'Troca em até 30 dias e garantia de 90 dias.', 'url' => home_url( '/politica-de-troca-e-devolucao/' ) ),
		array( 'icon' => 'chat', 'title' => 'Perguntas frequentes', 'text' => 'Respostas rápidas sobre pedidos e entregas.', 'url' => home_url( '/perguntas-e-respostas/' ) ),
		array( 'icon' => 'user', 'title' => 'Minha conta', 'text' => 'Pedidos, endereços e dados de acesso.', 'url' => wc_get_page_permalink( 'myaccount' ) ),
	);
	?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#092b1e">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'lo-contact' ); ?>>
<?php wp_body_open(); ?>
<main class="lo-scope lo-contact-main">
	<section class="lo-wrap">
		<div class="lo-contact-hero lo-fx-card">
			<span class="lo-fx-border" aria-hidden="true"></span><span class="lo-fx-grid" aria-hidden="true"></span>
			<nav class="lo-contact-crumb" aria-label="Você está em"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Início</a> / Contato</nav>
			<div class="lo-contact-hero-grid">
				<div>
					<div class="lo-eyebrow">FALE COM A LEDS ONE</div>
					<h1>Vamos iluminar <br><em>o seu projeto?</em></h1>
					<p>Tire dúvidas sobre produtos, peça orçamento para grandes quantidades ou acompanhe o seu pedido. Nossa equipe responde de segunda a sexta, das 8h às 18h.</p>
					<div class="lo-contact-ctas">
						<a class="lo-button lo-leaf" href="<?php echo lo_rd_wa_url( $wa_text ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" target="_blank" rel="noopener"><?php echo lo_rd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Chamar no WhatsApp <?php echo lo_rd_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
						<a class="lo-contact-mail" href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo lo_rd_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Enviar e-mail</a>
					</div>
					<span class="lo-open-status" data-lo-open hidden><i></i><span></span></span>
				</div>
				<div class="lo-contact-orb" aria-hidden="true">
					<span class="lo-orb-ring"></span><span class="lo-orb-ring lo-orb-2"></span><span class="lo-orbit"></span>
					<img src="<?php echo lo_rd_img( 'logo-light' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" alt="" width="520" height="269">
				</div>
			</div>
		</div>
	</section>

	<section class="lo-wrap lo-contact-cards">
		<a class="lo-contact-card lo-card-wa" href="<?php echo lo_rd_wa_url( $wa_text ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" target="_blank" rel="noopener">
			<span class="lo-card-icon"><?php echo lo_rd_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="lo-card-label">WhatsApp</span>
			<b><?php echo esc_html( LO_RD_WA_LABEL ); ?></b>
			<small>O jeito mais rápido de falar com a gente.</small>
			<span class="lo-card-go">Iniciar conversa ↗</span>
		</a>
		<a class="lo-contact-card" href="<?php echo esc_url( 'mailto:' . $email ); ?>">
			<span class="lo-card-icon"><?php echo lo_rd_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="lo-card-label">E-mail</span>
			<b><?php echo esc_html( $email ); ?></b>
			<small>Para orçamentos detalhados e documentos.</small>
			<span class="lo-card-go">Enviar e-mail ↗</span>
		</a>
		<a class="lo-contact-card" href="<?php echo esc_url( 'https://www.google.com/maps/search/?api=1&query=' . $maps_q ); ?>" target="_blank" rel="noopener">
			<span class="lo-card-icon"><?php echo lo_rd_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="lo-card-label">Endereço</span>
			<b>Av. Prudente de Morais, 493 - 02</b>
			<small>Zona 7 · Maringá, PR</small>
			<span class="lo-card-go">Ver no mapa ↗</span>
		</a>
		<div class="lo-contact-card">
			<span class="lo-card-icon"><?php echo lo_rd_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="lo-card-label">Horário de atendimento</span>
			<b>Segunda a sexta</b>
			<small>Das 8h às 18h</small>
			<span class="lo-card-go lo-open-inline" data-lo-open-inline></span>
		</div>
	</section>

	<section class="lo-wrap lo-contact-map-section">
		<div class="lo-contact-map">
			<iframe src="<?php echo esc_url( 'https://maps.google.com/maps?q=' . $maps_q . '&t=m&z=15&output=embed' ); ?>" title="Mapa: LEDS ONE em Maringá" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
			<div class="lo-map-card">
				<div class="lo-eyebrow lo-green">NOSSA SEDE</div>
				<h2>LEDS ONE · Maringá</h2>
				<p><?php echo esc_html( $address ); ?></p>
				<a class="lo-button lo-dark" href="<?php echo esc_url( 'https://www.google.com/maps/dir/?api=1&destination=' . $maps_q ); ?>" target="_blank" rel="noopener">Como chegar <?php echo lo_rd_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		</div>
	</section>

	<section class="lo-wrap lo-contact-help">
		<div class="lo-section-heading"><div><div class="lo-eyebrow lo-green">ATALHOS ÚTEIS</div><h2>Talvez a resposta já esteja aqui<span class="lo-green-dot">.</span></h2></div></div>
		<div class="lo-help-grid">
			<?php foreach ( $helpers as $h ) : ?>
				<a href="<?php echo esc_url( $h['url'] ); ?>"><span class="lo-card-icon"><?php echo lo_rd_icon( $h['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span><b><?php echo esc_html( $h['title'] ); ?></b><small><?php echo esc_html( $h['text'] ); ?></small></span><span class="lo-round-arrow">↗</span></a>
			<?php endforeach; ?>
		</div>
	</section>
</main>
<?php wp_footer(); ?>
</body>
</html>
	<?php
}
