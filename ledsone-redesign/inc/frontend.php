<?php
/**
 * Desenvolvido por Paulo Sergio
 * pboavadesouza@gmail.com
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$count = lo_rd_cart_count();
	$fragments['span.lo-cart-count'] = '<span class="lo-cart-count lo-count">' . (int) $count . '</span>';
	$fragments['b.lo-cart-total']    = '<b class="lo-cart-total">' . ( $count ? lo_rd_cart_total_html() : 'Vazio' ) . '</b>';
	return $fragments;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || wp_doing_ajax() || ! lo_rd_is_offers() || ! function_exists( 'wc_get_product_ids_on_sale' ) ) {
		return;
	}
	$type = (array) $q->get( 'post_type' );
	$main = $q->is_main_query() && ( $q->is_post_type_archive( 'product' ) || (int) $q->get( 'page_id' ) === wc_get_page_id( 'shop' ) );
	if ( ! $main && ! in_array( 'product', $type, true ) ) {
		return;
	}
	$ids = array_map( 'absint', wc_get_product_ids_on_sale() );
	$in  = array_filter( array_map( 'absint', (array) $q->get( 'post__in' ) ) );
	if ( $in ) {
		$ids = array_values( array_intersect( $in, $ids ) );
	}
	$q->set( 'post__in', $ids ? $ids : array( 0 ) );
}, 99 );

add_filter( 'woocommerce_shortcode_products_query', function ( $args ) {
	if ( is_admin() || ! lo_rd_is_offers() || ! function_exists( 'wc_get_product_ids_on_sale' ) ) {
		return $args;
	}
	$ids = array_map( 'absint', wc_get_product_ids_on_sale() );
	$in  = isset( $args['post__in'] ) ? array_filter( array_map( 'absint', (array) $args['post__in'] ) ) : array();
	if ( $in ) {
		$ids = array_values( array_intersect( $in, $ids ) );
	}
	$args['post__in'] = $ids ? $ids : array( 0 );
	return $args;
}, 99 );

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

	add_filter( 'template_include', function ( $template ) {
		return is_front_page() ? LO_RD_DIR . 'templates/home.php' : $template;
	}, 99 );

	add_filter( 'wc_get_template_part', function ( $template, $slug, $name ) {
		if ( 'content' === $slug && 'product' === $name ) {
			return LO_RD_DIR . 'templates/content-product.php';
		}
		return $template;
	}, 99, 3 );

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
	$suffix = lo_rd_v2_active() ? '' : '-classic';
	wp_enqueue_style( 'lo-design', LO_RD_URL . 'assets/css/lo-design' . $suffix . '.css', array(), LO_RD_VER );
	wp_enqueue_style( 'lo-site', LO_RD_URL . 'assets/css/lo-site' . $suffix . '.css', array( 'lo-design' ), LO_RD_VER );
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
			<a href="<?php echo lo_rd_wa_url(); ?>" target="_blank" rel="noopener">Atendimento seg. a sex., 8h às 18h</a>
		</div></div>
		<header>
			<div class="lo-wrap lo-header-main">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="lo-logo" aria-label="LEDS ONE — início"><img src="<?php echo lo_rd_img( 'logo' ); ?>" alt="LEDS ONE — distribuidor exclusivo INTERONE" width="700" height="328"></a>
				<form id="lo-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<label class="lo-sr" for="lo-q">Buscar produtos</label>
					<input type="search" id="lo-q" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" autocomplete="off" placeholder="Encontre a luz certa para o seu projeto">
					<input type="hidden" name="post_type" value="product">
					<button type="submit" aria-label="Buscar produtos"><?php echo lo_rd_icon( 'search' ); ?></button>
				</form>
				<div class="lo-header-actions">
					<a class="lo-account" href="<?php echo esc_url( $account ); ?>">
						<?php echo is_user_logged_in() ? 'Olá!' : 'Entrar ou cadastrar'; ?><b>Minha conta</b>
					</a>
					<?php if ( $wishlist ) : ?>
						<a class="lo-icon-button" href="<?php echo esc_url( $wishlist ); ?>" aria-label="Meus favoritos"><?php echo lo_rd_icon( 'heart' ); ?></a>
					<?php endif; ?>
					<a class="lo-quote-open lo-cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="Abrir carrinho">
						<span class="lo-cart-icon"><?php echo lo_rd_icon( 'bag' ); ?><span class="lo-cart-count lo-count"><?php echo (int) $count; ?></span></span>
						<span>Meu carrinho<b class="lo-cart-total"><?php echo $count ? lo_rd_cart_total_html() : 'Vazio'; ?></b></span>
					</a>
				</div>
			</div>
		</header>
		<nav class="lo-nav lo-wrap" aria-label="Menu principal">
			<button class="lo-department-button" type="button" aria-expanded="false" aria-controls="lo-departments"><?php echo lo_rd_icon( 'grid' ); ?> <span>Todas as categorias</span> ⌄</button><span class="lo-nav-sep" aria-hidden="true"></span>
			<?php foreach ( lo_rd_main_categories() as $cat ) : $link = lo_rd_cat_link( $cat['slug'] ); if ( ! $link ) { continue; } ?>
				<a href="<?php echo esc_url( $link ); ?>"<?php echo $current_cat === $cat['slug'] ? ' aria-current="page"' : ''; ?>><?php echo lo_rd_icon( $cat['icon'] ); ?><span><?php echo esc_html( $cat['label'] ); ?></span></a><span class="lo-nav-sep" aria-hidden="true"></span>
			<?php endforeach; ?>
			<?php $inter = lo_rd_cat_link( 'interone' ); if ( $inter ) : ?>
				<a href="<?php echo esc_url( $inter ); ?>"<?php echo 'interone' === $current_cat ? ' aria-current="page"' : ''; ?>><?php echo lo_rd_icon( 'chip' ); ?>Linha INTERONE <span class="lo-mini-tag">EXCLUSIVO</span></a><span class="lo-nav-sep" aria-hidden="true"></span>
			<?php endif; ?>
			<a class="lo-nav-offers" href="<?php echo esc_url( lo_rd_shop_link( true ) ); ?>"<?php echo lo_rd_is_offers() ? ' aria-current="page"' : ''; ?>><?php echo lo_rd_icon( 'bolt' ); ?> Ofertas</a>
			<div id="lo-departments" hidden>
				<a href="<?php echo esc_url( lo_rd_shop_link() ); ?>"><?php echo lo_rd_icon( 'grid' ); ?>Todos os produtos ↗</a>
				<?php foreach ( array_merge( lo_rd_main_categories(), lo_rd_extra_categories() ) as $cat ) : $link = lo_rd_cat_link( $cat['slug'] ); if ( ! $link ) { continue; } ?>
					<a href="<?php echo esc_url( $link ); ?>"><?php echo lo_rd_icon( $cat['icon'] ); ?><?php echo esc_html( $cat['label'] ); ?> ↗</a>
				<?php endforeach; ?>
				<a href="<?php echo esc_url( lo_rd_shop_link( true ) ); ?>"><?php echo lo_rd_icon( 'bolt' ); ?>Ofertas ↗</a>
			</div>
		</nav>
	</div>
	<div class="lo-scope lo-mini-bar">
		<button type="button" class="lo-mini-btn lo-mini-cats" aria-label="Ver categorias"><?php echo lo_rd_icon( 'grid' ); ?></button>
		<a class="lo-mini-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="LEDS ONE — início"><img src="<?php echo lo_rd_img( 'logo' ); ?>" alt="" width="700" height="328"></a>
		<button type="button" class="lo-mini-btn lo-mini-search" aria-label="Buscar produtos"><?php echo lo_rd_icon( 'search' ); ?></button>
		<a class="lo-mini-btn lo-mini-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="Abrir carrinho"><?php echo lo_rd_icon( 'bag' ); ?><span class="lo-cart-count lo-count"><?php echo (int) $count; ?></span></a>
	</div>
	<span id="lo-content-start"></span>
	<?php
}

function lo_rd_render_archive_hero() {
	if ( is_product_category( 'interone' ) ) {
		lo_rd_render_interone_showcase();
		return;
	}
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
		if ( ! in_array( $term->slug, wp_list_pluck( lo_rd_main_categories(), 'slug' ), true ) ) {
			$lo_visual = lo_rd_term_visual( $term );
			$img       = $lo_visual['img'];
			$hero_icon = $lo_visual['icon'];
		}
		if ( 'fontes' === $term->slug ) {
			$img = 'hero-fontes';
		}
		if ( 'fita-de-led' === $term->slug ) {
			$img = 'hero-fitas';
		}
		if ( 'mangueiras-led' === $term->slug ) {
			$img = 'hero-neon';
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
				<img src="<?php echo lo_rd_img( $img ); ?>" alt="" aria-hidden="true">
				<?php else : ?>
				<span class="lo-category-hero-mark" aria-hidden="true"><?php echo lo_rd_icon( $hero_icon ); ?></span>
				<?php endif; ?>
			</div>
		</section>
	</div>
	<?php
}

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
					<li><?php echo lo_rd_icon( 'shield' ); ?> Ambiente seguro</li>
					<li><?php echo lo_rd_icon( 'card' ); ?> Pix ou cartão de crédito</li>
					<li><?php echo lo_rd_icon( 'truck' ); ?> Frete grátis acima de R$ 2.000</li>
					<li><a href="<?php echo lo_rd_wa_url( 'Olá! Estou finalizando uma compra no site e tenho uma dúvida.' ); ?>" target="_blank" rel="noopener"><?php echo lo_rd_icon( 'wa' ); ?> Dúvidas? <?php echo esc_html( LO_RD_WA_LABEL ); ?></a></li>
				</ul>
			<?php endif; ?>
		</section>
	</div>
	<?php
}

function lo_rd_checkout_secure_note() {
	echo '<p class="lo-secure-note">' . lo_rd_icon( 'lock' ) . '<span>Ambiente seguro. O pagamento é processado pelo Asaas.</span></p>';
}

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
				<img src="<?php echo lo_rd_img( 'logo' ); ?>" alt="LEDS ONE — distribuidor exclusivo INTERONE" width="700" height="328" loading="lazy">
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
				<a href="<?php echo lo_rd_wa_url(); ?>" target="_blank" rel="noopener">WhatsApp <?php echo esc_html( LO_RD_WA_LABEL ); ?> ↗</a>
				<p>Atendimento de segunda a sexta,<br>das 8h às 18h.</p>
				<p>Av. Prudente de Morais, 493 - 02<br>Zona 7 · Maringá, PR</p>
				<span class="lo-payment-label">PAGAMENTO: PIX · VISA · MASTERCARD · ELO</span>
			</div>
		</div>
		<div class="lo-footer-bottom">
			<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> LEDS ONE. Todos os direitos reservados.</span>
			<?php if ( lo_rd_aj_on() ) : ?><span class="lo-assinatura">Design e desenvolvimento por <a href="mailto:pboavadesouza@gmail.com">Paulo Sergio</a></span><?php endif; ?>
			<span>Garantia de 90 dias · 5 anos nos módulos INTERONE · Troca em até 30 dias</span>
			<a href="#" class="lo-back-top">Voltar ao topo ↑</a>
		</div>
	</div></footer>

	<div class="lo-scope lo-whatsapp-widget">
		<a class="lo-mascot" href="<?php echo lo_rd_wa_url( 'Olá! Vim pelo site da LEDS ONE e preciso de ajuda.' ); ?>" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">
			<div class="lo-mascot-bubble">Precisa de ajuda?</div>
			<svg class="lo-robot" viewBox="0 0 150 150" fill="none"><ellipse cx="63" cy="140" rx="35" ry="5" fill="#082b2020"/><g class="lo-robot-body"><path d="M43 120 37 134h21l5-11m16-3 8 14H67l-3-11" fill="#163e2a"/><rect x="36" y="83" width="55" height="43" rx="18" fill="#a5e96d" stroke="#173f2b" stroke-width="3"/><path d="m65 92-10 14h9l-3 12 15-16H65l4-10" fill="#245b35"/><path d="M34 93c-15 3-18 16-9 22" stroke="#173f2b" stroke-width="9" stroke-linecap="round"/><g class="lo-pointing-arm"><path d="M91 95c14 2 18 6 28 6" stroke="#173f2b" stroke-width="9" stroke-linecap="round"/><path d="M115 94h15m-15 5 23 1m-21 5 14 1" stroke="#a5e96d" stroke-width="7" stroke-linecap="round"/></g><path d="M62 32V21" stroke="#173f2b" stroke-width="4"/><circle class="lo-antenna" cx="62" cy="17" r="7" fill="#8ce549" stroke="#173f2b" stroke-width="3"/><rect x="18" y="43" width="14" height="26" rx="7" fill="#70be48"/><rect x="95" y="43" width="14" height="26" rx="7" fill="#70be48"/><rect x="25" y="31" width="77" height="57" rx="23" fill="#eaffdf" stroke="#173f2b" stroke-width="3"/><rect x="34" y="41" width="59" height="36" rx="13" fill="#103a28"/><g class="lo-normal-eyes" fill="#b7ff7d"><ellipse cx="48" cy="54" rx="4" ry="6"/><ellipse cx="79" cy="54" rx="4" ry="6"/></g><g class="lo-happy-eyes" stroke="#b7ff7d" stroke-width="4" stroke-linecap="round"><path d="M43 55q5-10 10 0M74 55q5-10 10 0"/></g><path d="M56 65q8 7 16 0" stroke="#b7ff7d" stroke-width="3" stroke-linecap="round"/><ellipse class="lo-blush" cx="42" cy="65" rx="5" ry="3" fill="#fca994"/><ellipse class="lo-blush" cx="84" cy="65" rx="5" ry="3" fill="#fca994"/></g></svg>
		</a>
		<a class="lo-whatsapp-button" href="<?php echo lo_rd_wa_url( 'Olá! Vim pelo site da LEDS ONE e tenho uma dúvida.' ); ?>" target="_blank" rel="noopener" aria-label="Tirar dúvidas com a LEDS ONE no WhatsApp"><?php echo lo_rd_icon( 'wa' ); ?></a>
	</div>
	<div id="lo-toast" class="lo-scope" role="status" aria-live="polite"></div>
	<?php
}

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
						<a class="lo-button lo-leaf" href="<?php echo lo_rd_wa_url( $wa_text ); ?>" target="_blank" rel="noopener"><?php echo lo_rd_icon( 'wa' ); ?> Chamar no WhatsApp <?php echo lo_rd_icon( 'arrow' ); ?></a>
						<a class="lo-contact-mail" href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo lo_rd_icon( 'mail' ); ?> Enviar e-mail</a>
					</div>
					<span class="lo-open-status" data-lo-open hidden><i></i><span></span></span>
				</div>
				<div class="lo-contact-orb" aria-hidden="true">
					<span class="lo-orb-ring"></span><span class="lo-orb-ring lo-orb-2"></span><span class="lo-orbit"></span>
					<img src="<?php echo lo_rd_img( 'logo-light' ); ?>" alt="" width="520" height="269">
				</div>
			</div>
		</div>
	</section>

	<section class="lo-wrap lo-contact-cards">
		<a class="lo-contact-card lo-card-wa" href="<?php echo lo_rd_wa_url( $wa_text ); ?>" target="_blank" rel="noopener">
			<span class="lo-card-icon"><?php echo lo_rd_icon( 'wa' ); ?></span>
			<span class="lo-card-label">WhatsApp</span>
			<b><?php echo esc_html( LO_RD_WA_LABEL ); ?></b>
			<small>O jeito mais rápido de falar com a gente.</small>
			<span class="lo-card-go">Iniciar conversa ↗</span>
		</a>
		<a class="lo-contact-card" href="<?php echo esc_url( 'mailto:' . $email ); ?>">
			<span class="lo-card-icon"><?php echo lo_rd_icon( 'mail' ); ?></span>
			<span class="lo-card-label">E-mail</span>
			<b><?php echo esc_html( $email ); ?></b>
			<small>Para orçamentos detalhados e documentos.</small>
			<span class="lo-card-go">Enviar e-mail ↗</span>
		</a>
		<a class="lo-contact-card" href="<?php echo esc_url( 'https://www.google.com/maps/search/?api=1&query=' . $maps_q ); ?>" target="_blank" rel="noopener">
			<span class="lo-card-icon"><?php echo lo_rd_icon( 'pin' ); ?></span>
			<span class="lo-card-label">Endereço</span>
			<b>Av. Prudente de Morais, 493 - 02</b>
			<small>Zona 7 · Maringá, PR</small>
			<span class="lo-card-go">Ver no mapa ↗</span>
		</a>
		<div class="lo-contact-card">
			<span class="lo-card-icon"><?php echo lo_rd_icon( 'clock' ); ?></span>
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
				<a class="lo-button lo-dark" href="<?php echo esc_url( 'https://www.google.com/maps/dir/?api=1&destination=' . $maps_q ); ?>" target="_blank" rel="noopener">Como chegar <?php echo lo_rd_icon( 'arrow' ); ?></a>
			</div>
		</div>
	</section>

	<section class="lo-wrap lo-contact-help">
		<div class="lo-section-heading"><div><div class="lo-eyebrow lo-green">ATALHOS ÚTEIS</div><h2>Talvez a resposta já esteja aqui<span class="lo-green-dot">.</span></h2></div></div>
		<div class="lo-help-grid">
			<?php foreach ( $helpers as $h ) : ?>
				<a href="<?php echo esc_url( $h['url'] ); ?>"><span class="lo-card-icon"><?php echo lo_rd_icon( $h['icon'] ); ?></span><span><b><?php echo esc_html( $h['title'] ); ?></b><small><?php echo esc_html( $h['text'] ); ?></small></span><span class="lo-round-arrow">↗</span></a>
			<?php endforeach; ?>
		</div>
	</section>
</main>
<?php wp_footer(); ?>
</body>
</html>
	<?php
}

add_action( 'wp_head', function () {
	echo "\n<!-- Desenvolvido por Paulo Sergio - pboavadesouza@gmail.com -->\n";
	echo '<meta name="author" content="Paulo Sergio">' . "\n";
}, 1 );

function lo_rd_frete_on() {
	if ( ( is_admin() && ! wp_doing_ajax() ) || ! function_exists( 'WC' ) ) {
		return false;
	}
	if ( '1' === get_option( 'lo_rd_frete_live', '0' ) ) {
		return true;
	}
	return current_user_can( 'manage_options' );
}

function lo_rd_frete_metodo() {
	static $metodo = false;
	if ( false !== $metodo ) {
		return $metodo;
	}
	$metodo = null;
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return $metodo;
	}
	$zonas   = array_map( function ( $z ) { return (int) $z['zone_id']; }, WC_Shipping_Zones::get_zones() );
	$zonas[] = 0;
	foreach ( $zonas as $id ) {
		$zona = WC_Shipping_Zones::get_zone( $id );
		if ( ! $zona ) {
			continue;
		}
		foreach ( $zona->get_shipping_methods( true ) as $m ) {
			if ( 'free_shipping' === $m->id && in_array( $m->requires, array( 'min_amount', 'either' ), true ) && (float) $m->min_amount > 0 ) {
				$metodo = $m;
				return $metodo;
			}
		}
	}
	return $metodo;
}

function lo_rd_frete_estado() {
	$m = lo_rd_frete_metodo();
	if ( ! $m || ! WC()->cart ) {
		return null;
	}
	$cart  = WC()->cart;
	$min   = (float) $m->min_amount;
	$total = (float) $cart->get_displayed_subtotal();
	if ( $cart->display_prices_including_tax() ) {
		$total -= (float) $cart->get_discount_tax();
	}
	if ( 'no' === $m->ignore_discounts ) {
		$total -= (float) $cart->get_discount_total();
	}
	$total   = round( $total, wc_get_price_decimals() );
	$chosen  = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
	$gratis  = false;
	$rate_id = '';
	foreach ( $chosen as $c ) {
		if ( is_string( $c ) && 0 === strpos( $c, 'free_shipping' ) ) {
			$gratis = true;
		}
	}
	if ( WC()->session ) {
		foreach ( array_keys( $chosen ) as $i ) {
			$pacote = WC()->session->get( 'shipping_for_package_' . $i );
			if ( is_array( $pacote ) && ! empty( $pacote['rates'] ) ) {
				foreach ( array_keys( (array) $pacote['rates'] ) as $id ) {
					if ( 0 === strpos( (string) $id, 'free_shipping' ) ) {
						$rate_id = (string) $id;
						break 2;
					}
				}
			}
		}
	}
	return array(
		'vazio'   => $cart->is_empty(),
		'total'   => $total,
		'min'     => $min,
		'falta'   => max( 0, round( $min - $total, 2 ) ),
		'pct'     => $min > 0 ? min( 100, round( $total / $min * 100, 2 ) ) : 100,
		'ok'      => $total >= $min,
		'gratis'  => $gratis,
		'rate_id' => $rate_id,
	);
}

add_filter( 'woocommerce_shipping_packages', function ( $packages ) {
	if ( ! lo_rd_frete_on() || ! WC()->session ) {
		return $packages;
	}
	$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );
	$feitos = (array) WC()->session->get( 'lo_rd_frete_auto', array() );
	$mudou  = false;
	foreach ( (array) $packages as $i => $pacote ) {
		$gratis = '';
		foreach ( (array) ( isset( $pacote['rates'] ) ? $pacote['rates'] : array() ) as $id => $rate ) {
			if ( is_object( $rate ) && 'free_shipping' === $rate->get_method_id() ) {
				$gratis = (string) $id;
				break;
			}
		}
		if ( '' === $gratis ) {
			if ( isset( $feitos[ $i ] ) ) {
				unset( $feitos[ $i ] );
				$mudou = true;
			}
			continue;
		}
		if ( empty( $feitos[ $i ] ) ) {
			$chosen[ $i ] = $gratis;
			$feitos[ $i ] = 1;
			$mudou        = true;
		}
	}
	if ( $mudou ) {
		WC()->session->set( 'lo_rd_frete_auto', $feitos );
		WC()->session->set( 'chosen_shipping_methods', $chosen );
	}
	return $packages;
}, 100 );

add_filter( 'woocommerce_shipping_chosen_method', function ( $padrao, $rates, $escolhido = '' ) {
	if ( ! lo_rd_frete_on() || ! is_string( $escolhido ) || 0 !== strpos( $escolhido, 'free_shipping' ) ) {
		return $padrao;
	}
	return isset( $rates[ $escolhido ] ) ? $escolhido : $padrao;
}, 100, 3 );

add_action( 'wc_ajax_lo_rd_frete', function () {
	nocache_headers();
	if ( ! lo_rd_frete_on() ) {
		wp_send_json_error( null, 403 );
	}
	$estado = lo_rd_frete_estado();
	if ( ! $estado ) {
		wp_send_json_error( null, 404 );
	}
	wp_send_json_success( $estado );
} );

add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_cart' ) || ! lo_rd_frete_on() ) {
		return;
	}
	if ( ! is_cart() && ! ( is_checkout() && ! is_wc_endpoint_url() ) ) {
		return;
	}
	$estado = lo_rd_frete_estado();
	if ( ! $estado ) {
		return;
	}
	$titulo = (string) get_option( 'dslpfw_title', 'Retirada no Local' );
	$dica   = '<strong>O que é a retirada no local?</strong>'
		. '<span>Você mesmo busca o pedido na nossa loja, em Maringá, sem pagar frete. Nessa opção nada é enviado para o seu endereço.</span>'
		. '<span><b>Onde:</b> Av. Prudente de Morais, 493 – 02, Zona 7, Maringá (PR)</span>'
		. '<span><b>Quando:</b> seg. a sex. das 8h às 18h, sáb. até 12h</span>'
		. '<em>Não vai conseguir ir até a loja? Escolha uma das opções de envio.</em>';
	$config = array(
		'ajax'      => WC_AJAX::get_endpoint( 'lo_rd_frete' ),
		'estado'    => $estado,
		'pagina'    => is_cart() ? 'cart' : 'checkout',
		'retirada'  => $titulo,
		'dica'      => $dica,
	);
	?>
	<style id="lo-frete-css">
	.lo-fg{box-sizing:border-box;margin:0 0 22px;padding:18px 22px 20px;border:1px solid #dbe9d3;border-radius:18px;background:linear-gradient(180deg,#fbfdf9,#f2f8ee);font-family:"DM Sans",sans-serif;color:#0a2d1f;box-shadow:0 6px 22px rgba(10,45,31,.06);transition:border-color .4s,box-shadow .4s,background .4s}
	.lo-fg[hidden]{display:none}
	.lo-fg-top{display:flex;align-items:center;gap:14px;margin-bottom:14px}
	.lo-fg-ico{flex:0 0 auto;display:grid;place-items:center;width:42px;height:42px;border-radius:12px;background:#0a2d1f;color:#9be15d}
	.lo-fg-ico svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
	.lo-fg-msg{flex:1 1 auto;margin:0;font-size:16px;line-height:1.35;font-weight:500}
	.lo-fg-msg strong{font-weight:800;color:#2f7a22}
	.lo-fg-meta{flex:0 0 auto;font-size:13px;color:#5b6f63;white-space:nowrap}
	.lo-fg-track{position:relative;height:12px;border-radius:99px;background:#e2ecdc;overflow:hidden}
	.lo-fg-fill{position:absolute;inset:0 auto 0 0;width:0;border-radius:inherit;background:linear-gradient(90deg,#356a2b,#5cc94a 60%,#9be15d);transition:width .9s cubic-bezier(.22,1,.36,1)}
	.lo-fg-fill:after{content:"";position:absolute;inset:0;background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.55) 50%,transparent 70%);background-size:200% 100%;animation:lo-fg-sheen 2.4s linear infinite}
	.lo-fg-btn{margin-left:8px;padding:6px 12px;border:0;border-radius:99px;background:#0a2d1f;color:#fff;font:600 13px "DM Sans",sans-serif;cursor:pointer}
	.lo-fg-btn:hover{background:#356a2b}
	.lo-fg.is-ok{border-color:#9be15d;background:linear-gradient(180deg,#f6fdf0,#e9f9dc);box-shadow:0 8px 28px rgba(92,201,74,.22)}
	.lo-fg.is-ok .lo-fg-ico{background:#9be15d;color:#0a2d1f;animation:lo-fg-pop .6s cubic-bezier(.34,1.56,.64,1)}
	.lo-fg.is-ok .lo-fg-fill{background:linear-gradient(90deg,#5cc94a,#9be15d)}
	@keyframes lo-fg-sheen{from{background-position:200% 0}to{background-position:-200% 0}}
	@keyframes lo-fg-pop{0%{transform:scale(.6)}100%{transform:scale(1)}}
	@media (max-width:600px){.lo-fg{padding:14px 16px 16px;border-radius:14px}.lo-fg-top{flex-wrap:wrap;gap:10px}.lo-fg-ico{width:36px;height:36px}.lo-fg-msg{flex-basis:calc(100% - 50px);font-size:15px}.lo-fg-meta{width:100%;order:3;margin-top:-4px}}
	.lo-tip{position:relative;display:inline-flex;vertical-align:middle;margin-left:6px}
	.lo-tip-btn{display:grid;place-items:center;width:20px;height:20px;padding:0;border:1.5px solid #356a2b;border-radius:50%;background:#fff;color:#356a2b;font:700 12px/1 "DM Sans",sans-serif;cursor:help;transition:background .2s,color .2s}
	.lo-tip-btn:hover,.lo-tip.is-open .lo-tip-btn,.lo-tip-btn:focus-visible{background:#356a2b;color:#fff;outline:none}
	.lo-tip-pop{position:absolute;z-index:9999;bottom:calc(100% + 10px);left:50%;display:none;flex-direction:column;gap:6px;width:290px;max-width:calc(100vw - 32px);padding:14px 16px;border-radius:14px;background:#0a2d1f;color:#e6f2df;font:400 13.5px/1.45 "DM Sans",sans-serif;text-align:left;white-space:normal;box-shadow:0 14px 34px rgba(10,45,31,.28);transform:translateX(calc(-50% + var(--lo-tip-x,0px)))}
	.lo-tip-pop:after{content:"";position:absolute;top:100%;left:calc(50% - var(--lo-tip-x,0px));margin-left:-7px;border:7px solid transparent;border-top-color:#0a2d1f}
	.lo-tip-pop strong{color:#9be15d;font-size:14px}
	.lo-tip-pop b{color:#fff;font-weight:700}
	.lo-tip-pop em{color:#b9d4ae;font-size:12.5px}
	.lo-tip:hover .lo-tip-pop,.lo-tip.is-open .lo-tip-pop{display:flex;animation:lo-tip-in .18s ease-out}
	.lo-tip.is-below .lo-tip-pop{bottom:auto;top:calc(100% + 10px)}
	.lo-tip.is-below .lo-tip-pop:after{top:auto;bottom:100%;border-top-color:transparent;border-bottom-color:#0a2d1f}
	@keyframes lo-tip-in{from{opacity:0;margin-bottom:-4px}to{opacity:1;margin-bottom:0}}
	@media (prefers-reduced-motion:reduce){.lo-fg-fill,.lo-fg-fill:after,.lo-fg.is-ok .lo-fg-ico,.lo-tip-pop{transition:none;animation:none}}
	</style>
	<script id="lo-frete-js">
	(function () {
		var C = <?php echo wp_json_encode( $config ); ?>;
		var calmo = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var bar = null, ultimo = null, pedido = 0, espera = null;

		function brl(v) {
			var p = Number(v || 0).toFixed(2).split('.');
			p[0] = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
			return 'R$ ' + p[0] + ',' + p[1];
		}
		function guardado(k, v) {
			try {
				if (v === undefined) { return window.sessionStorage.getItem(k); }
				if (v === null) { window.sessionStorage.removeItem(k); } else { window.sessionStorage.setItem(k, v); }
			} catch (e) {}
			return null;
		}

		function montar() {
			if (bar && document.body.contains(bar)) { return bar; }
			var alvo = C.pagina === 'cart'
				? document.querySelector('.wp-block-woocommerce-cart, .woocommerce-cart-form')
				: document.querySelector('form.checkout, .wp-block-woocommerce-checkout');
			if (!alvo || !alvo.parentNode) { return null; }
			bar = document.createElement('div');
			bar.className = 'lo-fg';
			bar.setAttribute('role', 'status');
			bar.setAttribute('aria-live', 'polite');
			bar.innerHTML = '<div class="lo-fg-top"><span class="lo-fg-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M2 6h11v9H2zM13 9h4l3 3v3h-7M5.5 18.5a1.5 1.5 0 1 0 0-.01M16.5 18.5a1.5 1.5 0 1 0 0-.01"/></svg></span><p class="lo-fg-msg"></p><span class="lo-fg-meta"></span></div><div class="lo-fg-track" aria-hidden="true"><div class="lo-fg-fill"></div></div>';
			alvo.parentNode.insertBefore(bar, alvo);
			return bar;
		}

		function escolherGratis(rateId) {
			var radio = rateId ? document.querySelector('input[name^="shipping_method"][value="' + rateId + '"]') : null;
			if (!radio) { radio = document.querySelector('input[name^="shipping_method"][value^="free_shipping"]'); }
			if (radio) { radio.click(); return; }
			if (rateId && window.wp && wp.data && wp.data.dispatch('wc/store/cart')) {
				wp.data.dispatch('wc/store/cart').selectShippingRate(rateId, 0);
			}
		}

		function desenhar(d) {
			var b = montar();
			if (!b || !d) { return; }
			if (d.vazio) { b.hidden = true; return; }
			b.hidden = false;
			var msg = b.querySelector('.lo-fg-msg');
			var meta = b.querySelector('.lo-fg-meta');
			b.classList.toggle('is-ok', !!d.ok);
			if (!d.ok) {
				msg.innerHTML = 'Faltam <strong>' + brl(d.falta) + '</strong> para você ganhar <strong>frete grátis</strong>.';
				meta.textContent = brl(d.total) + ' de ' + brl(d.min);
			} else if (d.gratis) {
				msg.innerHTML = 'Parabéns! Você ganhou <strong>frete grátis</strong>. Já deixamos ele selecionado na entrega.';
				meta.textContent = 'Compras acima de ' + brl(d.min);
			} else {
				msg.innerHTML = 'Você ganhou <strong>frete grátis</strong>!<button type="button" class="lo-fg-btn">Usar frete grátis</button>';
				meta.textContent = 'Compras acima de ' + brl(d.min);
				msg.querySelector('.lo-fg-btn').addEventListener('click', function () { escolherGratis(d.rate_id); });
			}
			var fill = b.querySelector('.lo-fg-fill');
			window.requestAnimationFrame(function () { fill.style.width = Math.max(d.ok ? 100 : 2, d.pct) + '%'; });
			if (d.ok) {
				if (!guardado('lo_fg_festa')) { guardado('lo_fg_festa', '1'); confete(); }
			} else {
				guardado('lo_fg_festa', null);
			}
			ultimo = d;
		}

		function atualizar() {
			var n = ++pedido;
			var corpo = new URLSearchParams();
			corpo.append('t', String(Date.now()));
			fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: corpo })
				.then(function (r) { return r.json(); })
				.then(function (r) { if (n === pedido && r && r.success) { desenhar(r.data); } })
				.catch(function () {});
		}
		function agendar() {
			clearTimeout(espera);
			espera = setTimeout(atualizar, 250);
		}

		function confete() {
			if (calmo) { return; }
			var cv = document.createElement('canvas');
			var cx = cv.getContext('2d');
			if (!cx) { return; }
			var dpr = Math.min(window.devicePixelRatio || 1, 2);
			var W = window.innerWidth, H = window.innerHeight;
			cv.width = W * dpr; cv.height = H * dpr;
			cv.setAttribute('aria-hidden', 'true');
			cv.style.cssText = 'position:fixed;inset:0;width:100vw;height:100vh;pointer-events:none;z-index:2147483000';
			document.body.appendChild(cv);
			cx.scale(dpr, dpr);
			var cores = ['#9be15d', '#5cc94a', '#356a2b', '#c8f59f', '#ffffff', '#f5d04c', '#0a2d1f'];
			var total = W < 600 ? 110 : 190, ps = [];
			for (var i = 0; i < total; i++) {
				ps.push({
					x: Math.random() * W,
					y: -20 - Math.random() * H * 0.9,
					w: 6 + Math.random() * 7,
					h: 8 + Math.random() * 10,
					vy: 2.2 + Math.random() * 3.2,
					vx: -1.2 + Math.random() * 2.4,
					r: Math.random() * Math.PI,
					vr: -0.15 + Math.random() * 0.3,
					f: Math.random() * Math.PI * 2,
					c: cores[i % cores.length],
					o: Math.random() < 0.28
				});
			}
			var t0 = performance.now(), dur = 4200;
			(function quadro(t) {
				var e = t - t0;
				cx.clearRect(0, 0, W, H);
				var a = e > dur - 900 ? Math.max(0, (dur - e) / 900) : 1;
				cx.globalAlpha = a;
				for (var i = 0; i < ps.length; i++) {
					var p = ps[i];
					p.f += 0.05;
					p.x += p.vx + Math.sin(p.f) * 0.9;
					p.y += p.vy;
					p.r += p.vr;
					cx.save();
					cx.translate(p.x, p.y);
					cx.rotate(p.r);
					cx.fillStyle = p.c;
					if (p.o) {
						cx.beginPath(); cx.arc(0, 0, p.w / 2, 0, Math.PI * 2); cx.fill();
					} else {
						cx.scale(1, Math.cos(p.f * 1.6));
						cx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
					}
					cx.restore();
				}
				if (e < dur) { window.requestAnimationFrame(quadro); } else { cv.remove(); }
			})(t0);
		}

		function posicionar(tip) {
			var pop = tip.querySelector('.lo-tip-pop');
			tip.style.setProperty('--lo-tip-x', '0px');
			tip.classList.remove('is-below');
			var r = pop.getBoundingClientRect();
			var dx = 0;
			if (r.left < 12) { dx = 12 - r.left; } else if (r.right > window.innerWidth - 12) { dx = window.innerWidth - 12 - r.right; }
			tip.style.setProperty('--lo-tip-x', dx + 'px');
			if (r.top < 8) { tip.classList.add('is-below'); }
		}
		function fecharDicas(exceto) {
			document.querySelectorAll('.lo-tip.is-open').forEach(function (t) {
				if (t !== exceto) { t.classList.remove('is-open'); t.querySelector('.lo-tip-btn').setAttribute('aria-expanded', 'false'); }
			});
		}
		function criarDica() {
			var tip = document.createElement('span');
			tip.className = 'lo-tip';
			tip.innerHTML = '<button type="button" class="lo-tip-btn" aria-expanded="false" aria-label="O que é a retirada no local?">?</button><span class="lo-tip-pop" role="tooltip">' + C.dica + '</span>';
			var btn = tip.querySelector('.lo-tip-btn');
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				var abrir = !tip.classList.contains('is-open');
				fecharDicas(tip);
				tip.classList.toggle('is-open', abrir);
				btn.setAttribute('aria-expanded', abrir ? 'true' : 'false');
				if (abrir) { posicionar(tip); }
			});
			tip.addEventListener('mouseenter', function () { posicionar(tip); });
			btn.addEventListener('focus', function () { posicionar(tip); });
			tip.querySelector('.lo-tip-pop').addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); });
			return tip;
		}
		function dicas() {
			document.querySelectorAll('label[for="asaas-cc-installments"]').forEach(function (l) {
				if (/\(opcional\)/i.test(l.textContent)) { l.innerHTML = l.innerHTML.replace(/(&nbsp;|\s)*\(opcional\)/i, ''); }
			});
			document.querySelectorAll('input[name^="shipping_method"][value^="ds_local_pickup"], input[name^="radio-control"][value^="ds_local_pickup"]').forEach(function (inp) {
				var lab = (inp.id && document.querySelector('label[for="' + inp.id + '"]')) || inp.closest('label');
				if (lab && !lab.querySelector('.lo-tip')) { lab.appendChild(criarDica()); }
			});
			var nome = (C.retirada || '').trim().toLowerCase();
			if (!nome) { return; }
			document.querySelectorAll('.wp-block-woocommerce-cart *, .wp-block-woocommerce-checkout *').forEach(function (el) {
				if (el.children.length || el.closest('.lo-tip') || el.closest('label')) { return; }
				if ((el.textContent || '').trim().toLowerCase() !== nome) { return; }
				el.appendChild(criarDica());
			});
		}

		var rodando = false;
		function observar() {
			if (rodando) { return; }
			rodando = true;
			window.requestAnimationFrame(function () {
				rodando = false;
				dicas();
				if (ultimo && (!bar || !document.body.contains(bar))) { desenhar(ultimo); }
			});
		}

		document.addEventListener('click', function (e) { if (!e.target.closest || !e.target.closest('.lo-tip')) { fecharDicas(null); } });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fecharDicas(null); } });

		function iniciar() {
			desenhar(C.estado);
			dicas();
			new MutationObserver(observar).observe(document.body, { childList: true, subtree: true });
			if (window.jQuery) {
				window.jQuery(document.body).on('updated_checkout updated_cart_totals updated_wc_div added_to_cart removed_from_cart', agendar);
			}
			if (window.wp && wp.data && wp.data.select('wc/store/cart')) {
				var chave = '';
				wp.data.subscribe(function () {
					var s = wp.data.select('wc/store/cart');
					var t = s.getCartTotals ? s.getCartTotals() : null;
					var rates = s.getShippingRates ? s.getShippingRates() : [];
					var sel = [];
					(rates || []).forEach(function (p) { (p.shipping_rates || []).forEach(function (r) { if (r.selected) { sel.push(r.rate_id); } }); });
					var k = t ? [t.total_items, t.total_items_tax, t.total_discount, sel.join('|')].join(';') : '';
					if (k && k !== chave) {
						var primeira = chave === '';
						chave = k;
						if (!primeira) { agendar(); }
					}
				});
			}
		}
		if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', iniciar); } else { iniciar(); }
	})();
	</script>
	<?php
}, 30 );

add_filter( 'woocommerce_form_field', function ( $field, $key ) {
	if ( ! in_array( $key, array( 'billing_cpf', 'billing_cnpj' ), true ) || ! lo_rd_frete_on() ) {
		return $field;
	}
	return preg_replace( '#(&nbsp;)?<span class="optional">[^<]*</span>#', '', $field );
}, 20, 2 );

function lo_rd_interone_cutouts() {
	return array(
		6535 => 7952, 6481 => 7953, 5274 => 7954, 6897 => 7975, 5223 => 7956, 5254 => 7957, 5288 => 7958, 6271 => 7959,
		6328 => 7960, 6366 => 7961, 6384 => 7962, 6404 => 7963, 6422 => 7964, 6437 => 7965, 6458 => 7966, 6585 => 7967,
		6787 => 7968, 6800 => 7969, 6828 => 7970, 6855 => 7971, 7114 => 7972, 7798 => 7973, 7851 => 7974,
	);
}

function lo_rd_interone_label( $name ) {
	$code = preg_match( '/\b(Z\d[A-Z]|K\d[A-Z]|DUAL)\b/u', $name, $m ) ? $m[1] : '';
	if ( '' === $code && false !== stripos( $name, 'Chocolate' ) ) {
		$code = 'K3C';
	}
	$color = '';
	if ( preg_match( '/\b(RGB|Âmbar|Rosa|Azul|Verde|VERDE|Vermelho)\b/u', $name, $c ) ) {
		$color = 'RGB' === $c[1] ? 'RGB' : mb_convert_case( $c[1], MB_CASE_TITLE, 'UTF-8' );
	}
	$angle = preg_match( '/(\d{2,3})\s?°/u', $name, $a ) ? $a[1] . '°' : '';
	$volt  = preg_match( '/\b(12|24)\s?V\b/', $name, $v ) ? $v[1] . 'V' : '';
	$watt  = preg_match( '/(\d+(?:,\d+)?)\s?W\b/', $name, $w ) ? $w[1] . 'W' : '';
	$title = trim( ( $code ? $code : 'Módulo' ) . ' ' . $color );
	if ( false !== stripos( $name, 'Mini' ) ) {
		$title = 'Mini ' . $title;
	}
	return array(
		'title' => $title,
		'specs' => array_values( array_filter( array( $volt, $watt, $angle ) ) ),
	);
}

function lo_rd_interone_items() {
	$cut   = lo_rd_interone_cutouts();
	$list  = wc_get_products( array(
		'status'   => 'publish',
		'limit'    => -1,
		'category' => array( 'interone' ),
		'orderby'  => 'popularity',
		'order'    => 'DESC',
	) );
	$mods  = array();
	$fonte = null;
	foreach ( $list as $p ) {
		if ( has_term( 'modulos-de-led', 'product_cat', $p->get_id() ) || false !== stripos( $p->get_name(), 'Módulo' ) ) {
			$mods[] = $p;
		} elseif ( 6897 === $p->get_id() ) {
			$fonte = $p;
		}
	}
	usort( $mods, function ( $a, $b ) {
		return (int) ! $a->is_in_stock() - (int) ! $b->is_in_stock();
	} );
	if ( $fonte ) {
		$mods[] = $fonte;
	}
	$out = array();
	foreach ( $mods as $p ) {
		$id  = $p->get_id();
		$img = isset( $cut[ $id ] ) ? wp_get_attachment_image_url( $cut[ $id ], 'large' ) : '';
		if ( ! $img ) {
			$img = wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_single' );
		}
		if ( ! $img ) {
			continue;
		}
		$label = 6897 === $id ? array( 'title' => 'Fonte 150W Bivolt', 'specs' => array( '12V', '150W', 'IP68' ) ) : lo_rd_interone_label( $p->get_name() );
		$out[] = array(
			'product' => $p,
			'title'   => $label['title'],
			'specs'   => $label['specs'],
			'price'   => $p->is_type( 'variable' ) ? (float) $p->get_variation_price( 'min', true ) : (float) wc_get_price_to_display( $p ),
			'from'    => $p->is_type( 'variable' ),
			'image'   => $img,
			'link'    => $p->get_permalink(),
			'stock'   => $p->is_in_stock(),
		);
	}
	return $out;
}

function lo_rd_render_interone_showcase() {
	$items = lo_rd_interone_items();
	$total = count( $items );
	$wa    = lo_rd_wa_url( 'Olá! Quero saber mais sobre a linha INTERONE.' );
	?>
	<div class="lo-scope lo-wrap">
		<section class="lo-ix" aria-label="Linha INTERONE">
			<span class="lo-ix-aurora" aria-hidden="true"></span>
			<span class="lo-ix-grid" aria-hidden="true"></span>
			<span class="lo-ix-beam" aria-hidden="true"></span>
			<span class="lo-ix-sparks" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
			<nav class="lo-ix-crumb" aria-label="Você está em"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Início</a> / <a href="<?php echo esc_url( lo_rd_shop_link() ); ?>">Loja</a> / INTERONE</nav>
			<div class="lo-ix-hero">
				<div class="lo-ix-copy">
					<div class="lo-ix-eyebrow"><i class="lo-ix-dot"></i> DISTRIBUIÇÃO EXCLUSIVA LEDS ONE</div>
					<h1>Linha <span class="lo-ix-word">INTERONE</span></h1>
					<p>Módulos com LED Samsung original e fontes blindadas para quem não abre mão de uma comunicação visual que brilha de verdade.</p>
					<ul class="lo-ix-badges">
						<li><b>5 anos</b> de garantia</li>
						<li><b>LED Samsung</b> original</li>
						<li>Tecnologia <b>coreana</b></li>
					</ul>
					<div class="lo-ix-ctas">
						<a class="lo-ix-btn" href="#lo-ix-catalogo">Ver todos os produtos <?php echo lo_rd_icon( 'arrow' ); ?></a>
						<a class="lo-ix-ghost" href="<?php echo $wa; ?>" target="_blank" rel="noopener"><?php echo lo_rd_icon( 'wa' ); ?> Falar com um especialista</a>
					</div>
				</div>
				<?php if ( $items ) : ?>
				<div class="lo-ix-stage" data-lo-ix-stage>
					<span class="lo-ix-ring" aria-hidden="true"></span>
					<span class="lo-ix-ring lo-ix-ring-2" aria-hidden="true"></span>
					<span class="lo-ix-halo" aria-hidden="true"></span>
					<span class="lo-ix-pedestal" aria-hidden="true"></span>
					<?php foreach ( $items as $i => $it ) : ?>
						<figure class="lo-ix-shot<?php echo 0 === $i ? ' is-on' : ''; ?>" data-lo-ix-shot>
							<?php if ( $i < 2 ) : ?>
								<img src="<?php echo esc_url( $it['image'] ); ?>" alt="<?php echo esc_attr( $it['product']->get_name() ); ?>" width="900" height="640"<?php echo $i ? ' loading="lazy"' : ''; ?>>
							<?php else : ?>
								<img data-src="<?php echo esc_url( $it['image'] ); ?>" alt="<?php echo esc_attr( $it['product']->get_name() ); ?>" width="900" height="640">
							<?php endif; ?>
							<figcaption class="lo-ix-info">
								<span class="lo-ix-info-name"><?php echo esc_html( $it['title'] ); ?></span>
								<?php if ( $it['specs'] ) : ?>
									<span class="lo-ix-info-specs"><?php foreach ( $it['specs'] as $sp ) : ?><i><?php echo esc_html( $sp ); ?></i><?php endforeach; ?></span>
								<?php endif; ?>
								<span class="lo-ix-info-foot">
									<?php if ( $it['price'] > 0 ) : ?>
										<span class="lo-ix-price"><small><?php echo $it['from'] ? 'A partir de' : 'Por'; ?></small><?php echo wp_kses_post( wc_price( $it['price'] ) ); ?></span>
									<?php endif; ?>
									<a class="lo-ix-go" href="<?php echo esc_url( $it['link'] ); ?>" tabindex="<?php echo 0 === $i ? '0' : '-1'; ?>"><?php echo $it['stock'] ? 'Ver produto' : 'Sem estoque no momento'; ?> <?php echo lo_rd_icon( 'arrow' ); ?></a>
								</span>
							</figcaption>
						</figure>
					<?php endforeach; ?>
					<?php if ( $total > 1 ) : ?>
					<div class="lo-ix-nav">
						<button type="button" class="lo-ix-arrow" data-lo-ix-prev aria-label="Produto anterior">←</button>
						<span class="lo-ix-count"><b data-lo-ix-current>01</b> / <?php echo esc_html( str_pad( (string) $total, 2, '0', STR_PAD_LEFT ) ); ?></span>
						<button type="button" class="lo-ix-arrow" data-lo-ix-next aria-label="Próximo produto">→</button>
						<span class="lo-ix-progress" aria-hidden="true"><i data-lo-ix-bar></i></span>
					</div>
					<?php endif; ?>
				</div>
				<?php endif; ?>
			</div>
		</section>
		<span id="lo-ix-catalogo"></span>
	</div>
	<?php
}

function lo_rd_retirada_ok( $cep = null, $cidade = null, $pais = null ) {
	if ( null === $cep && function_exists( 'WC' ) && WC()->customer ) {
		$cep    = WC()->customer->get_shipping_postcode();
		$cidade = WC()->customer->get_shipping_city();
		$pais   = WC()->customer->get_shipping_country();
	}
	if ( $pais && 'BR' !== strtoupper( (string) $pais ) ) {
		return false;
	}
	$digitos = preg_replace( '/\D/', '', (string) $cep );
	if ( 8 === strlen( $digitos ) ) {
		$faixa = (int) substr( $digitos, 0, 5 );
		return ( $faixa >= 87000 && $faixa <= 87119 ) || ( $faixa >= 87140 && $faixa <= 87154 );
	}
	$cidade = strtolower( remove_accents( trim( (string) $cidade ) ) );
	if ( '' === $cidade ) {
		return true;
	}
	return in_array( $cidade, array( 'maringa', 'sarandi', 'paicandu' ), true );
}

function lo_rd_retirada_msg() {
	return 'Essa opção é para quem vai buscar o pedido na nossa loja em Maringá (PR), por isso não está disponível para o seu endereço. Escolha uma das opções de envio abaixo 😊';
}

add_filter( 'woocommerce_cart_shipping_method_full_label', function ( $label, $metodo ) {
	if ( ! is_object( $metodo ) || 0 !== strpos( (string) $metodo->get_id(), 'ds_local_pickup' ) ) {
		return $label;
	}
	if ( lo_rd_retirada_ok() ) {
		return $label;
	}
	return $label . '<span class="lo-ret-aviso" role="note">' . esc_html( lo_rd_retirada_msg() ) . '</span>';
}, 30, 2 );

add_action( 'woocommerce_after_checkout_validation', function ( $dados, $erros ) {
	$metodos  = isset( $dados['shipping_method'] ) ? (array) $dados['shipping_method'] : array();
	$retirada = false;
	foreach ( $metodos as $m ) {
		if ( is_string( $m ) && 0 === strpos( $m, 'ds_local_pickup' ) ) {
			$retirada = true;
		}
	}
	if ( ! $retirada ) {
		return;
	}
	$tipo   = ! empty( $dados['ship_to_different_address'] ) ? 'shipping_' : 'billing_';
	$cep    = isset( $dados[ $tipo . 'postcode' ] ) ? $dados[ $tipo . 'postcode' ] : '';
	$cidade = isset( $dados[ $tipo . 'city' ] ) ? $dados[ $tipo . 'city' ] : '';
	$pais   = isset( $dados[ $tipo . 'country' ] ) ? $dados[ $tipo . 'country' ] : '';
	if ( ! lo_rd_retirada_ok( $cep, $cidade, $pais ) ) {
		$erros->add( 'shipping', lo_rd_retirada_msg() );
	}
}, 20, 2 );

add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_cart' ) ) {
		return;
	}
	if ( ! is_cart() && ! ( is_checkout() && ! is_wc_endpoint_url() ) ) {
		return;
	}
	?>
	<style id="lo-retirada-css">
	.lo-ret-aviso{display:block;box-sizing:border-box;margin:8px 0 4px;padding:9px 12px 9px 34px;position:relative;border:1px solid #f6d3cf;border-radius:10px;background:#fdf3f2;color:#b4382c;font-family:"DM Sans",sans-serif;font-size:13px;font-weight:400;line-height:1.45;text-align:left;white-space:normal;animation:lo-ret-in .35s ease-out}
	.lo-ret-aviso:before{content:"i";position:absolute;left:11px;top:10px;width:16px;height:16px;border-radius:50%;background:#e7837a;color:#fff;font:700 11px/16px Georgia,serif;text-align:center}
	li.lo-ret-off>label{opacity:.5;cursor:not-allowed}
	li.lo-ret-off>input.shipping_method{cursor:not-allowed}
	li.lo-ret-off .lo-tip{display:none}
	@keyframes lo-ret-in{from{opacity:0;transform:translateY(-3px)}to{opacity:1;transform:none}}
	</style>
	<script id="lo-retirada-js">
	(function () {
		if (!window.jQuery) { return; }
		var $ = window.jQuery;
		function aplicar() {
			document.querySelectorAll('input.shipping_method[value^="ds_local_pickup"]').forEach(function (inp) {
				var li = inp.closest('li');
				if (!li) { return; }
				var aviso = li.querySelector('.lo-ret-aviso');
				if (!aviso) {
					inp.disabled = false;
					li.classList.remove('lo-ret-off');
					return;
				}
				if (aviso.parentNode !== li) { li.appendChild(aviso); }
				li.classList.add('lo-ret-off');
				inp.disabled = true;
				if (inp.checked) {
					var outro = document.querySelector('input.shipping_method[value^="free_shipping"]') || document.querySelector('input.shipping_method:not([value^="ds_local_pickup"])');
					if (outro) {
						inp.checked = false;
						outro.checked = true;
						$(outro).trigger('change');
					}
				}
			});
		}
		aplicar();
		$(document.body).on('updated_checkout updated_cart_totals updated_shipping_method updated_wc_div', aplicar);
	})();
	</script>
	<?php
}, 30 );

function lo_rd_natal_ativo() {
	static $ativo = null;
	if ( null !== $ativo ) {
		return $ativo;
	}
	if ( ! did_action( 'wp' ) || ! lo_rd_active() ) {
		return false;
	}
	if ( current_user_can( 'manage_options' ) && isset( $_GET['lo_natal'] ) ) {
		return $ativo = '1' === $_GET['lo_natal'];
	}
	return $ativo = '1' === get_option( 'lo_rd_natal_live', '0' );
}

function lo_rd_natal_bloco( $nome ) {
	$link = esc_url( lo_rd_shop_link( true ) );
	switch ( $nome ) {
		case 'natal':
			return <<<'LO_NATAL_CSS'
:root.lo-natal{--natal-red: #b3121f;--natal-red-deep: #8c0d18;--natal-gold: #f2c14e;--natal-gold-soft: #ffe4a1;--natal-snow: #ffffff;--natal-snow-shade: #dfeaf2}.lo-natal .lo-site-header .lo-topbar{background:linear-gradient(90deg,var(--natal-red-deep),var(--natal-red) 50%,var(--natal-red-deep))!important;color:#ffe9ea!important}.lo-natal .lo-site-header .lo-topbar a{color:#fff3d6!important}.lo-natal .lo-site-header .lo-topbar a:hover{color:var(--natal-gold)!important}.lo-natal .lo-count{background:var(--natal-red)!important;color:#fff!important;box-shadow:0 0 0 2px #fff}.lo-natal .lo-site-header{position:relative}.lo-natal-luzes{position:relative;height:34px;pointer-events:none;z-index:45;overflow:hidden}.lo-natal-luzes svg{display:block;width:100%;height:100%;overflow:visible}.lo-natal-luzes .fio{fill:none;stroke:#1d3a2a;stroke-width:1.6}.lo-natal-luzes .soquete{fill:#2a4636}.lo-natal-luzes .lampada{animation:lo-natal-pisca 2.4s ease-in-out infinite}.lo-natal-luzes .lampada.c1{fill:#ff3b4a;filter:drop-shadow(0 0 5px #ff3b4acc)}.lo-natal-luzes .lampada.c2{fill:#ffd257;filter:drop-shadow(0 0 5px #ffd257cc)}.lo-natal-luzes .lampada.c3{fill:#3ddc6e;filter:drop-shadow(0 0 5px #3ddc6ecc)}.lo-natal-luzes .lampada.c4{fill:#e9f6ff;filter:drop-shadow(0 0 5px #bfe6ffcc)}@keyframes lo-natal-pisca{0%,to{opacity:1}45%{opacity:.38}60%{opacity:1}}.lo-natal-host{position:relative}.lo-natal-neve-canvas{position:absolute;inset:0;width:100%;height:100%;pointer-events:none;z-index:6}.lo-natal-neve-topo{position:absolute;top:-1px;height:32px;pointer-events:none;z-index:7;filter:drop-shadow(0 3px 3px #0b2a1d26)}.lo-natal-neve-topo svg{display:block;width:100%;height:100%}.lo-natal-neve-topo.esq{left:-1px;width:min(42%,460px)}.lo-natal-neve-topo.dir{right:-1px;width:min(36%,380px)}.lo-natal-neve-topo.cheio{left:0;right:0;width:auto}.lo-natal-neve-topo .neve{fill:var(--natal-snow)}.lo-natal-neve-topo .sombra{fill:var(--natal-snow-shade)}.lo-natal-neve-topo.claro{filter:drop-shadow(0 2px 2px #5d82a03d)}.lo-natal-neve-topo.claro .neve{fill:#f1f7fb;stroke:#bfd3e1;stroke-width:1.2}.lo-natal-neve-topo.claro .sombra{fill:#c6d9e7}.lo-natal-bolas{position:absolute;top:0;right:clamp(18px,4vw,54px);width:150px;height:190px;pointer-events:none;z-index:8}.lo-natal-bola{position:absolute;top:0;width:2px;transform-origin:50% 0;animation:lo-natal-balanco 4.5s ease-in-out infinite}.lo-natal-bola:before{content:"";position:absolute;left:0;top:0;bottom:26px;width:1.5px;background:linear-gradient(#ffe4a1cc,#f2c14e)}.lo-natal-bola svg{position:absolute;bottom:0;left:-16px;width:34px;height:40px;overflow:visible}.lo-natal-bola.b1{left:18px;height:92px;animation-delay:-.8s}.lo-natal-bola.b2{left:72px;height:146px;animation-delay:-2.1s;animation-duration:5.2s}.lo-natal-bola.b3{left:124px;height:66px;animation-delay:-3.3s}.lo-natal-bola.b2 svg{left:-20px;width:42px;height:50px}@keyframes lo-natal-balanco{0%,to{transform:rotate(4deg)}50%{transform:rotate(-4deg)}}.lo-natal-bolas.curtas .b1{height:44px}.lo-natal-bolas.curtas .b2{height:60px}.lo-natal-bolas.curtas .b3{height:36px}.lo-natal-bolas.mini{transform:scale(.62);transform-origin:100% 0}.lo-natal-bolas.mini .b1{height:40px}.lo-natal-bolas.mini .b2{height:52px}.lo-natal-bolas.mini .b3{height:34px}.lo-natal-oculto{display:none!important}.lo-natal-neve-topo.baixa{height:16px}.lo-natal-monte.baixa{height:14px}.lo-natal-pinheiros.esq{right:auto;left:clamp(16px,5vw,70px)}.lo-natal-bolas.pequenas{right:14px;transform:scale(.7);transform-origin:100% 0;z-index:12}.lo-natal-bolas.pequenas.mini{transform:scale(.5)}.lo-natal-bolas.solta{height:70px;transform:scale(.8);transform-origin:100% 0}.lo-natal-bolas.solta .lo-natal-bola:before{display:none}.lo-natal-bolas.solta .b1{height:44px}.lo-natal-bolas.solta .b2{height:64px}.lo-natal-bolas.solta .b3{height:40px}.lo-natal-bolas.solta .lo-natal-bola{left:auto}.lo-natal-bolas.solta .b1{left:40px}.lo-natal-bolas.solta .b2{left:74px}.lo-natal-bolas.solta .b3{left:108px}.lo-natal-pinheiros{position:absolute;right:clamp(16px,5vw,70px);top:-72px;width:124px;height:80px;pointer-events:none;z-index:8}.lo-natal-pinheiros svg{display:block;width:100%;height:100%;overflow:visible}.lo-natal-monte{position:absolute;bottom:-1px;pointer-events:none;z-index:6;height:30px}.lo-natal-monte.dir{right:-1px;width:min(30%,300px)}.lo-natal-monte.esq{left:-1px;width:min(26%,260px)}.lo-natal-monte svg{display:block;width:100%;height:100%}.lo-natal .lo-whatsapp-widget .lo-pointing-arm{transform-origin:80px 76px}.lo-natal .lo-whatsapp-widget:is(:hover,:focus-within) .lo-antenna{fill:#fff}.lo-natal .lo-whatsapp-widget .lo-robot-body{transform-origin:62px 136px}.lo-natal .lo-whatsapp-widget .lo-mascot-bubble{border-color:var(--natal-red)!important;color:var(--natal-red-deep)!important}.lo-natal .lo-whatsapp-widget .lo-mascot-bubble:after{border-right-color:var(--natal-red)!important;border-bottom-color:var(--natal-red)!important}.lo-natal .lo-boneco-chapeu-ponta{transform-origin:70px 32px;animation:lo-natal-chapeu 3s ease-in-out infinite}@keyframes lo-natal-chapeu{0%,to{transform:rotate(0)}50%{transform:rotate(-6deg)}}@media(max-width:800px){.lo-natal-luzes{height:31px}.lo-natal-bolas{transform:scale(.72);transform-origin:100% 0}.lo-natal-neve-topo{height:18px}.lo-natal-neve-topo.esq,.lo-natal-neve-topo.dir{width:60%}}@media(prefers-reduced-motion:reduce){.lo-natal-luzes .lampada,.lo-natal-bola,.lo-natal .lo-boneco-chapeu-ponta{animation:none!important}}
LO_NATAL_CSS;
		case 'barra':
			return <<<'LO_NATAL_BARRA'
.lo-natal-barra{position:relative;background:#0b0b0c;padding-top:16px;isolation:isolate}.lo-natal-barra:before{content:"";position:absolute;left:0;right:0;top:0;height:24px;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 900 24' preserveAspectRatio='none'%3E%3Cpath d='M0 0H900V11.9Q894.5 16.1 889.0 13.2Q866.8 15.2 844.6 11.4Q820.5 18.3 796.3 14.9Q778.5 16.6 760.7 12.7Q738.3 15.0 715.9 11.8Q696.1 17.2 676.3 14.2Q660.0 16.0 643.7 10.2Q629.7 15.8 615.7 13.3Q596.7 15.5 577.7 13.9Q555.4 16.7 533.1 11.0Q507.1 14.8 481.0 11.8Q466.1 14.4 451.2 10.7Q433.6 18.5 416.0 15.3Q402.2 18.2 388.5 16.0Q369.1 18.9 349.8 13.5Q321.6 16.5 293.5 13.8Q276.9 16.5 260.3 10.6Q234.1 14.9 207.9 12.5Q193.4 15.7 179.0 10.2Q159.0 13.6 139.1 10.0Q118.0 12.6 96.8 10.2Q78.0 16.1 59.1 13.2Q45.0 15.6 30.8 14.0Q15.4 16.9 0.0 11.9Z' fill='%23c9dbe8'/%3E%3Cpath d='M0 0H900V11.5Q881.4 13.1 862.9 10.6Q838.8 16.6 814.8 13.6Q792.7 16.7 770.7 9.6Q751.0 11.9 731.2 7.1Q721.6 8.1 717.8 11.3Q714.0 12.5 710.3 11.3Q706.5 8.1 696.8 11.1Q681.9 12.1 679.0 15.5Q676.1 16.7 673.2 15.5Q670.2 12.1 655.3 8.7Q638.6 10.3 621.9 8.3Q612.1 9.3 609.3 12.6Q606.5 13.8 603.7 12.6Q600.9 9.3 591.1 13.6Q563.9 15.2 536.8 9.5Q517.1 12.3 497.5 9.0Q476.7 10.0 473.7 13.9Q470.7 15.1 467.7 13.9Q464.7 10.0 443.8 12.7Q416.7 14.4 389.6 10.8Q369.4 14.3 349.2 7.6Q322.3 12.2 295.3 9.8Q283.8 10.8 281.1 14.6Q278.3 15.8 275.6 14.6Q272.9 10.8 261.4 8.0Q244.4 9.0 240.3 12.4Q236.1 13.6 231.9 12.4Q227.8 9.0 210.8 7.5Q204.7 8.5 200.3 12.8Q195.9 14.0 191.5 12.8Q187.1 8.5 181.1 8.2Q167.8 9.2 164.3 12.3Q160.7 13.5 157.1 12.3Q153.5 9.2 140.3 7.3Q116.6 13.2 92.9 9.7Q75.3 15.6 57.8 12.7Q35.4 13.7 32.1 17.1Q28.9 18.3 25.7 17.1Q22.4 13.7 0.0 11.5Z' fill='%23ffffff'/%3E%3C/svg%3E") repeat-x 0 0 / 900px 24px;filter:drop-shadow(0 2px 2px rgba(0,0,0,.5));pointer-events:none;z-index:2}.lo-natal-barra:after{content:"";position:absolute;inset:22px 0 0;background-image:radial-gradient(circle at 59% 96%,rgba(255,255,255,.75) 0 1.3px,transparent 1.9px),radial-gradient(circle at 67% 13%,rgba(255,255,255,.75) 0 1.6px,transparent 2.2px),radial-gradient(circle at 62% 14%,rgba(255,255,255,.75) 0 .8px,transparent 1.4px),radial-gradient(circle at 59% 8%,rgba(255,255,255,.75) 0 1.6px,transparent 2.2px),radial-gradient(circle at 90% 84%,rgba(255,255,255,.75) 0 1.3px,transparent 1.9px),radial-gradient(circle at 85% 15%,rgba(255,255,255,.75) 0 1.6px,transparent 2.2px),radial-gradient(circle at 3% 12%,rgba(255,255,255,.75) 0 .8px,transparent 1.4px),radial-gradient(circle at 26% 7%,rgba(255,255,255,.75) 0 1.3px,transparent 1.9px),radial-gradient(circle at 43% 11%,rgba(255,255,255,.75) 0 1.6px,transparent 2.2px),radial-gradient(circle at 31% 88%,rgba(255,255,255,.75) 0 .8px,transparent 1.4px),radial-gradient(circle at 86% 91%,rgba(255,255,255,.75) 0 1.3px,transparent 1.9px),radial-gradient(circle at 72% 95%,rgba(255,255,255,.75) 0 1px,transparent 1.6px),radial-gradient(circle at 31% 12%,rgba(255,255,255,.75) 0 .8px,transparent 1.4px),radial-gradient(circle at 74% 85%,rgba(255,255,255,.75) 0 .8px,transparent 1.4px);background-size:640px 100%;opacity:.5;pointer-events:none;z-index:1}.lo-natal-barra .lo-nav{position:relative;z-index:3;border-top:0!important;background:transparent!important}.lo-natal-barra .lo-nav>a,.lo-natal-barra .lo-nav>.lo-department-button{color:#eef2ea!important}.lo-natal-barra .lo-nav>a>svg,.lo-natal-barra .lo-nav>.lo-department-button>svg{color:#8fe54b!important}.lo-natal-barra .lo-nav>a:not(.lo-nav-offers):hover,.lo-natal-barra .lo-nav>.lo-department-button:hover{color:#b6ee83!important}.lo-natal-barra .lo-nav>a:not(.lo-nav-offers):hover>svg{color:#c9ff8f!important}.lo-natal-barra .lo-nav>a[aria-current=page]{color:#b6ee83!important;border-bottom-color:#72b73d!important}.lo-natal-barra .lo-nav .lo-mini-tag{background:#8fe54b24!important;color:#b6ee83!important;border:1px solid rgba(143,229,75,.25)}.lo-natal-barra .lo-nav>a.lo-nav-offers.lo-oferta{position:relative;display:inline-flex;align-items:center;gap:6px;background:linear-gradient(180deg,#ff3d49,#d0101e)!important;color:#fff!important;border:1px solid #ff7a82!important;border-radius:7px;padding:7px 13px!important;font-weight:800;letter-spacing:.04em;animation:lo-oferta-pulsa 1.6s ease-in-out infinite}.lo-natal-barra .lo-nav>a.lo-nav-offers.lo-oferta>svg{color:#fff!important;stroke:#fff!important;margin-right:0!important;animation:lo-oferta-raio 1.6s ease-in-out infinite}.lo-natal-barra .lo-nav>a.lo-nav-offers.lo-oferta:after{content:"";position:absolute;inset:-2px;border-radius:9px;border:2px solid rgba(255,92,102,.85);pointer-events:none;animation:lo-oferta-anel 1.6s ease-out infinite}.lo-natal-barra .lo-nav>a.lo-nav-offers.lo-oferta:hover{color:#fff!important;animation-duration:1s}@keyframes lo-oferta-pulsa{0%,to{box-shadow:0 0 #ff283700,0 0 6px #ff283759;filter:brightness(1);text-shadow:none}45%{box-shadow:0 0 0 3px #ff465033,0 0 16px 3px #ff2d3ccc,0 0 36px 10px #ff1e2d66;filter:brightness(1.3);text-shadow:0 0 8px rgba(255,225,225,.95)}}@keyframes lo-oferta-raio{0%,to{filter:none}45%{filter:drop-shadow(0 0 4px #fff) drop-shadow(0 0 8px #ffd0d4)}}@keyframes lo-oferta-anel{0%,30%{transform:scale(1);opacity:0}45%{transform:scale(1);opacity:.9}to{transform:scale(1.3,1.6);opacity:0}}@media(max-width:800px){.lo-natal-barra{padding-top:14px}.lo-natal-barra .lo-nav{padding:10px 6px 14px!important}.lo-natal-barra .lo-nav>a,.lo-natal-barra .lo-nav>.lo-department-button{background:#ffffff0f!important;border-color:#ffffff29!important}.lo-natal-barra .lo-nav>a[aria-current=page]{background:#1f4d2c!important;border-color:#3f7a3a!important;color:#fff!important}.lo-natal-barra .lo-nav>a.lo-nav-offers.lo-oferta{background:linear-gradient(180deg,#ff3d49,#d0101e)!important;border-color:#ff7a82!important;border-radius:999px;margin-right:6px}.lo-natal-barra .lo-nav>a.lo-nav-offers.lo-oferta:after{border-radius:999px}}@media(prefers-reduced-motion:reduce){.lo-natal-barra .lo-nav>a.lo-nav-offers.lo-oferta,.lo-natal-barra .lo-nav>a.lo-nav-offers.lo-oferta>svg{animation:none!important;box-shadow:0 0 14px 2px #ff2d3c99}.lo-natal-barra .lo-nav>a.lo-nav-offers.lo-oferta:after{display:none}}
LO_NATAL_BARRA;
		case 'selo':
			return <<<'LO_NATAL_SELO'
.lo-sale-badge:not(.lo-exclusive):not(.lo-out){background:linear-gradient(180deg,#ff3d49,#d0101e)!important;color:#fff!important;border:1px solid #ff7a82!important;border-radius:6px!important;font-weight:800!important;white-space:nowrap;z-index:3!important;animation:lo-selo-pulsa 1.6s ease-in-out infinite}.lo-sale-badge:not(.lo-exclusive):not(.lo-out):before{content:"BLACK ";font-size:.78em;letter-spacing:.08em;color:#ffe4e6}.lo-sale-badge:not(.lo-exclusive):not(.lo-out):after{content:"";position:absolute;inset:-2px;border-radius:8px;border:2px solid rgba(255,92,102,.85);pointer-events:none;animation:lo-selo-anel 1.6s ease-out infinite}.lo-product:nth-child(3n+2) .lo-sale-badge,.lo-product:nth-child(3n+2) .lo-sale-badge:after{animation-delay:-.5s}.lo-product:nth-child(3n+3) .lo-sale-badge,.lo-product:nth-child(3n+3) .lo-sale-badge:after{animation-delay:-1s}@keyframes lo-selo-pulsa{0%,to{box-shadow:0 0 #ff283700,0 0 5px #ff283759;filter:brightness(1);text-shadow:none}45%{box-shadow:0 0 0 3px #ff465033,0 0 14px 3px #ff2d3ccc,0 0 30px 8px #ff1e2d59;filter:brightness(1.3);text-shadow:0 0 7px rgba(255,225,225,.95)}}@keyframes lo-selo-anel{0%,30%{transform:scale(1);opacity:0}45%{transform:scale(1);opacity:.9}to{transform:scale(1.35,1.7);opacity:0}}@media(prefers-reduced-motion:reduce){.lo-sale-badge:not(.lo-exclusive):not(.lo-out){animation:none!important;box-shadow:0 0 12px 2px #ff2d3c8c}.lo-sale-badge:not(.lo-exclusive):not(.lo-out):after{display:none}}
LO_NATAL_SELO;
		case 'bf':
			return <<<'LO_NATAL_BF'
:root{--bf-black: #0b0b0c;--bf-ink: #17171a;--bf-gold: #f2c14e;--bf-gold-soft: #ffe4a1;--bf-red: #d3162a}.lo-bf-faixa{position:relative;z-index:44;background:var(--bf-black);color:#f4efe4;border-top:1px solid #2a2a2e;border-bottom:2px solid var(--bf-gold);overflow:hidden}.lo-bf-faixa:before{content:"";position:absolute;inset:0;background:repeating-linear-gradient(-45deg,transparent 0 22px,#ffffff06 22px 44px);pointer-events:none}.lo-bf-faixa .lo-wrap{position:relative;display:flex;align-items:center;justify-content:center;gap:22px;min-height:46px;padding-top:6px;padding-bottom:6px;flex-wrap:wrap}.lo-bf-selo{display:inline-flex;align-items:center;gap:8px;font:800 13px/1 Manrope,sans-serif;letter-spacing:.16em;text-transform:uppercase;white-space:nowrap}.lo-bf-selo b{background:var(--bf-gold);color:var(--bf-black);padding:5px 8px 4px;border-radius:3px;letter-spacing:.14em}.lo-bf-selo span{color:var(--bf-gold)}.lo-bf-faixa p{margin:0;font:500 14px/1.3 DM Sans,sans-serif;color:#d9d4c8}.lo-bf-relogio{display:inline-flex;align-items:center;gap:6px;font:700 12px/1 Manrope,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#a9a496;white-space:nowrap}.lo-bf-relogio i{font-style:normal;display:inline-flex;align-items:baseline;gap:2px;min-width:38px;justify-content:center;padding:5px 6px;border:1px solid #3a372f;border-radius:4px;background:#141414;color:var(--bf-gold-soft);font-size:14px;font-variant-numeric:tabular-nums}.lo-bf-relogio i small{font-size:10px;color:#8d8879}.lo-bf-relogio.no-ar{color:var(--bf-gold)}.lo-bf-faixa a.lo-bf-link{color:var(--bf-black)!important;background:var(--bf-gold);font:800 12px/1 Manrope,sans-serif;letter-spacing:.1em;text-transform:uppercase;text-decoration:none!important;padding:9px 14px;border-radius:999px;white-space:nowrap;transition:background .2s,transform .2s}.lo-bf-faixa a.lo-bf-link:hover{background:var(--bf-gold-soft);transform:translateY(-1px)}.lo-nav a.lo-nav-offers.lo-bf-nav{background:var(--bf-black)!important;color:var(--bf-gold)!important;border-radius:6px;padding-left:12px!important;padding-right:12px!important;font-weight:800;letter-spacing:.04em}.lo-nav a.lo-nav-offers.lo-bf-nav svg{color:var(--bf-gold)!important;stroke:var(--bf-gold)!important}.lo-slide.lo-bf-slide{background:radial-gradient(120% 90% at 78% 50%,#1d1a12 0%,var(--bf-black) 58%)!important}.lo-slide.lo-bf-slide .lo-hero-grid{opacity:.55}.lo-bf-slide .lo-eyebrow{color:var(--bf-gold)!important;letter-spacing:.14em}.lo-bf-slide h2{color:#fff!important}.lo-bf-slide .lo-slide-copy{min-width:0}.lo-bf-slide h2{overflow-wrap:break-word}.lo-bf-slide h2 .lo-bf-titulo{display:inline;-webkit-box-decoration-break:clone;box-decoration-break:clone;color:var(--bf-black);background:var(--bf-gold);padding:0 .18em;border-radius:4px;line-height:1.05;-webkit-text-fill-color:var(--bf-black)}.lo-bf-slide .lo-slide-copy>p{color:#d6d1c4!important}.lo-bf-slide .lo-bf-relogio{margin-top:18px;color:#a9a496}.lo-bf-slide .lo-bf-relogio i{min-width:52px;padding:8px;font-size:20px}.lo-bf-slide .lo-bf-relogio i small{font-size:11px}.lo-bf-visual{display:grid;place-items:center}.lo-bf-cartaz{position:relative;z-index:2;width:min(360px,82%);aspect-ratio:4 / 5;border-radius:18px;background:linear-gradient(160deg,#1b1b1e,#050505 70%);border:1px solid #3d382b;box-shadow:0 0 0 8px #f2c14e0b,0 0 0 9px #f2c14e2b,20px 35px 65px #0008;display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;padding:28px 22px;overflow:hidden;transform:rotate(-3deg)}.lo-bf-cartaz:before{content:"";position:absolute;inset:-40% -40% auto auto;width:90%;aspect-ratio:1;background:radial-gradient(circle,#f2c14e38,transparent 65%)}.lo-bf-cartaz .k{font:700 11px/1 Manrope,sans-serif;letter-spacing:.26em;color:#a9a496;text-transform:uppercase}.lo-bf-cartaz .b{margin-top:18px;font:800 clamp(46px,6vw,78px)/.86 Manrope,sans-serif;letter-spacing:-.02em;color:#fff;text-transform:uppercase}.lo-bf-cartaz .f{display:block;margin-top:6px;font:800 clamp(30px,3.8vw,48px)/.9 Manrope,sans-serif;letter-spacing:.06em;color:var(--bf-black);background:var(--bf-gold);padding:8px 14px 6px;border-radius:4px;text-transform:uppercase}.lo-bf-cartaz .d{margin-top:22px;padding-top:16px;border-top:1px dashed #4a4536;width:80%;font:700 13px/1.35 Manrope,sans-serif;letter-spacing:.14em;color:var(--bf-gold-soft);text-transform:uppercase}.lo-bf-cartaz .d small{display:block;margin-top:6px;color:#8d8879;letter-spacing:.1em;font-size:11px}.lo-bf-etiqueta{position:absolute;z-index:3;right:6%;top:12%;transform:rotate(9deg);background:var(--bf-red);color:#fff;font:800 12px/1.1 Manrope,sans-serif;letter-spacing:.12em;text-transform:uppercase;text-align:center;padding:10px 12px;border-radius:6px;box-shadow:0 10px 24px #0006}.lo-bf-etiqueta b{display:block;font-size:16px;letter-spacing:.06em}@media(max-width:800px){.lo-bf-faixa .lo-wrap{gap:8px 14px;padding-top:8px;padding-bottom:8px}.lo-bf-faixa p{display:none}.lo-bf-selo{font-size:12px}.lo-bf-relogio i{min-width:32px;font-size:13px;padding:4px 5px}.lo-bf-relogio>span{display:none}.lo-bf-faixa a.lo-bf-link{padding:8px 12px;font-size:11px}.lo-bf-slide .lo-bf-relogio i{min-width:44px;font-size:17px}.lo-bf-cartaz{width:min(260px,70%)}.lo-bf-etiqueta{right:4%;top:6%}}@media(max-width:560px){.lo-bf-faixa .lo-bf-relogio{display:none}}
LO_NATAL_BF;
		case 'faixa':
			return str_replace( '%LINK%', $link, <<<'LO_NATAL_FAIXA'
<div class="lo-scope lo-bf-faixa" role="region" aria-label="Black Friday LEDS ONE"><div class="lo-wrap"><span class="lo-bf-selo"><b>BLACK</b> FRIDAY <span>LEDS ONE</span></span><p>Garanta o LED do seu projeto de Natal com preço de Black Friday.</p><span class="lo-bf-relogio" data-bf-relogio="" aria-label="Contagem regressiva para a Black Friday"><span>As ofertas acendem em</span><i data-d="">0<small>d</small></i><i data-h="">00<small>h</small></i><i data-m="">00<small>m</small></i></span><a class="lo-bf-link" href="%LINK%">Ver ofertas</a></div></div>
LO_NATAL_FAIXA );
		case 'slide':
			return str_replace( '%LINK%', $link, <<<'LO_NATAL_SLIDE'
<article class="lo-slide lo-bf-slide lo-active" aria-label="Black Friday LEDS ONE">
<div class="lo-hero-grid"></div>
<div class="lo-slide-copy">
<div class="lo-eyebrow">BLACK FRIDAY LEDS ONE · 27 DE NOVEMBRO</div>
<h2><span class="lo-bf-titulo">Black Friday</span> <br/>Acenda o Natal <br/><em>antes de todo mundo.</em></h2>
<p>As fachadas e vitrines que vão parar a rua em dezembro começam agora. Módulos Samsung INTERONE, fitas e fontes com preço de Black Friday para montar o seu projeto de Natal sem correria.</p>
<div class="lo-hero-ctas">
<a class="lo-button lo-leaf" href="%LINK%">Quero aproveitar <svg aria-hidden="true"><use href="#lo-i-arrow"></use></svg></a>
</div>
<span class="lo-bf-relogio" data-bf-relogio="" aria-label="Contagem regressiva para a Black Friday"><span>As ofertas acendem em</span><i data-d="">0<small>d</small></i><i data-h="">00<small>h</small></i><i data-m="">00<small>m</small></i><i data-s="">00<small>s</small></i></span>
</div>
<div class="lo-hero-visual lo-bf-visual">
<div class="lo-orbital"></div>
<div class="lo-bf-cartaz" aria-hidden="true"><span class="k">LEDS ONE × INTERONE</span><span class="b">Black<span class="f">Friday</span></span><span class="d">O brilho do Natal<small>com preço de Black Friday</small></span></div>
<span class="lo-bf-etiqueta" aria-hidden="true">Ofertas<b>Black</b></span>
</div>
</article>
LO_NATAL_SLIDE );
		case 'relogio':
			return <<<'LO_NATAL_RELOGIO'
(function(){"use strict";document.documentElement.classList.add("lo-bf");var d=new Date("2026-11-27T00:00:00-03:00").getTime(),n=document.querySelectorAll("[data-bf-relogio]");function r(a){return(a<10?"0":"")+a}function o(){var a=d-Date.now();n.forEach(function(t){if(a<=0){t.classList.add("no-ar"),t.innerHTML="Black Friday no ar";return}var e=Math.floor(a/1e3),l=Math.floor(e/86400),u=Math.floor(e%86400/3600),f=Math.floor(e%3600/60),c=e%60;t.querySelector("[data-d]").firstChild.nodeValue=l,t.querySelector("[data-h]").firstChild.nodeValue=r(u),t.querySelector("[data-m]").firstChild.nodeValue=r(f);var i=t.querySelector("[data-s]");i&&(i.firstChild.nodeValue=r(c))}),a>0&&setTimeout(o,1e3)}o()})();
LO_NATAL_RELOGIO;
		case 'enfeites':
			return <<<'LO_NATAL_JS'
(function(){"use strict";var H=document.documentElement;if(H.classList.contains("lo-natal-pronto"))return;H.classList.add("lo-natal","lo-natal-pronto");var I=window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches,Z="http://www.w3.org/2000/svg";function j(e,t,r){e/=255,t/=255,r/=255;var n=Math.max(e,t,r),a=Math.min(e,t,r),c=0,i=0,l=(n+a)/2;if(n!==a){var o=n-a;i=l>.5?o/(2-n-a):o/(n+a),c=n===e?(t-r)/o+(t<r?6:0):n===t?(r-e)/o+2:(e-t)/o+4,c*=60}return[c,i*100,l*100]}function O(e,t,r){t/=100,r/=100;var n=t*Math.min(r,1-r);function a(c){var i=(c+e/30)%12;return Math.round((r-n*Math.max(-1,Math.min(i-3,Math.min(9-i,1))))*255)}return[a(0),a(8),a(4)]}function $(e){var t;if(e=String(e).trim().toLowerCase(),t=e.match(/^#([0-9a-f]{3})$/))return t[1].split("").map(function(n){return parseInt(n+n,16)}).concat(1);if(t=e.match(/^#([0-9a-f]{6})$/))return[0,2,4].map(function(n){return parseInt(t[1].substr(n,2),16)}).concat(1);if(t=e.match(/^rgba?\(([^)]*)\)$/)){var r=t[1].split(/[\s,\/]+/).filter(Boolean).map(Number);return[r[0],r[1],r[2],r.length>3?r[3]:1]}return null}function b(e){if(typeof e!="string")return e;var t=$(e);if(!t)return e;var r=j(t[0],t[1],t[2]);if(r[0]<68||r[0]>118||r[1]<32||r[2]<50)return e;var n=r[2]>=86?O(40,Math.min(70,r[1]),Math.max(r[2],93)):O(42,Math.min(90,r[1]*1.2),r[2]-2);return t[3]<1?"rgba("+n.join(", ")+", "+t[3]+")":"rgb("+n.join(", ")+")"}(function(){var t=window.CanvasRenderingContext2D&&CanvasRenderingContext2D.prototype;if(t&&(["fillStyle","strokeStyle","shadowColor"].forEach(function(n){var a=Object.getOwnPropertyDescriptor(t,n);!a||!a.set||Object.defineProperty(t,n,{configurable:!0,get:a.get,set:function(c){a.set.call(this,b(c))}})}),window.CanvasGradient)){var r=CanvasGradient.prototype.addColorStop;CanvasGradient.prototype.addColorStop=function(n,a){return r.call(this,n,b(a))}}})();var P=/#[0-9a-f]{6}\b|#[0-9a-f]{3}\b|rgba?\([^)]*\)/gi;function D(e,t){for(var r="",n=0;n<e.length;n++){var a=e[n];if(a.type===1){for(var c=[],i=0;i<a.style.length;i++){var l=a.style[i],o=a.style.getPropertyValue(l),d=o.replace(P,b);d!==o&&c.push(l+": "+d+(a.style.getPropertyPriority(l)?" !important":""))}c.length&&(r+=t+a.selectorText+" { "+c.join("; ")+`; }
`)}else if(a.type===4||a.type===12){var f=D(a.cssRules,t+"	");f&&(r+=t+(a.type===4?"@media "+(a.conditionText||a.media.mediaText):"@supports "+a.conditionText)+` {
`+f+t+`}
`)}else if(a.type===7){var v=a.cssText.replace(P,b);v!==a.cssText&&(r+=t+v+`
`)}}return r}function Q(){for(var e="",t=0;t<document.styleSheets.length;t++){var r=document.styleSheets[t];if(!(r.ownerNode&&(r.ownerNode.id==="lo-natal-paleta"||r.ownerNode.id==="admin-bar-css")))try{e+=D(r.cssRules,"")}catch{}}var n=document.getElementById("lo-natal-paleta");if(!n){n=document.createElement("style"),n.id="lo-natal-paleta";var a=document.getElementById("lo-natal-css")||document.querySelector('link[href*="natal.css"]');a&&a.parentNode?a.parentNode.insertBefore(n,a):document.head.appendChild(n)}n.textContent=e}Q(),window.addEventListener("load",Q);function k(e,t,r){var n=document.createElementNS(Z,e);return Object.keys(t||{}).forEach(function(a){n.setAttribute(a,t[a])}),r&&r.appendChild(n),n}function z(e){var t=e||7;return function(){return t=t*16807%2147483647,(t-1)/2147483646}}function T(e){getComputedStyle(e).position==="static"&&e.classList.add("lo-natal-host")}var W=".lo-natal-luzes, .lo-natal-neve-topo, .lo-natal-bolas, .lo-natal-monte, .lo-natal-pinheiros, .lo-natal-neve-canvas, .lo-whatsapp-widget";function F(e){var t=[],r=document.createRange();return[].concat(e).forEach(function(n){if(n){for(var a=document.createTreeWalker(n,NodeFilter.SHOW_TEXT,{acceptNode:function(l){if(!l.nodeValue.trim())return NodeFilter.FILTER_REJECT;var o=l.parentElement;return!o||o.closest(W)?NodeFilter.FILTER_REJECT:NodeFilter.FILTER_ACCEPT}});a.nextNode();){r.selectNodeContents(a.currentNode);for(var c=r.getClientRects(),i=0;i<c.length;i++)c[i].width&&c[i].height&&t.push(c[i])}n.querySelectorAll("input:not([type=hidden]), textarea, select").forEach(function(l){var o=l.getBoundingClientRect();o.width&&o.height&&t.push(o)})}}),t}function J(e,t,r){return e.left<t.right+r&&e.right>t.left-r&&e.top<t.bottom+r&&e.bottom>t.top-r}function N(e,t){for(var r=0;r<e.length;r++){var n=e[r].getBoundingClientRect();if(!(!n.width||!n.height)){for(var a=0;a<t.length;a++)if(J(n,t[a],6))return!0}}return!1}var q=[],G=[];function S(e,t,r,n,a){var c=e.className;function i(){for(var l=F(typeof t=="function"?t():t),o=0;o<n.length;o++)if(e.className=c+(n[o]?" "+n[o]:""),!N(r(),l))return;e.className=c+" lo-natal-oculto"}i(),(a?G:q).push(i)}function E(e){q.forEach(function(t){t()}),e===!0&&G.forEach(function(t){t()})}var X='<ellipse cx="62" cy="140" rx="34" ry="5" fill="#082b2020"/><g class="lo-robot-body"><path d="M45 76 22 61m6 4-2-9m-1 7-9 0" stroke="#5b3a1e" stroke-width="4" stroke-linecap="round" fill="none"/><circle cx="62" cy="112" r="25" fill="#fff" stroke="#173f2b" stroke-width="2.6"/><path d="M43 122q19 14 38 0" stroke="#dfeaf2" stroke-width="7" stroke-linecap="round" fill="none"/><circle cx="62" cy="77" r="19" fill="#fff" stroke="#173f2b" stroke-width="2.6"/><path d="M48 85q14 9 28 0" stroke="#dfeaf2" stroke-width="5" stroke-linecap="round" fill="none"/><g fill="#173f2b"><circle cx="62" cy="72" r="2.6"/><circle cx="62" cy="82" r="2.6"/><circle cx="62" cy="104" r="2.8"/><circle cx="62" cy="116" r="2.8"/></g><g class="lo-pointing-arm"><path d="M80 76 120 93" stroke="#5b3a1e" stroke-width="4.2" stroke-linecap="round" fill="none"/><path d="M112 90 117 81m-6 10 4 9m5-4 10 3m-10-2 9-5" stroke="#5b3a1e" stroke-width="3.2" stroke-linecap="round" fill="none"/></g><circle cx="62" cy="45" r="16.5" fill="#fff" stroke="#173f2b" stroke-width="2.6"/><path d="M45 57q17 9 34 0l1 6q-18 9-36 0z" fill="#1f7a3d" stroke="#173f2b" stroke-width="2"/><path d="M52 61l-4 20 9 1 2-19z" fill="#1f7a3d" stroke="#173f2b" stroke-width="2" stroke-linejoin="round"/><path d="M50 70l7 1m-8 4 7 1" stroke="#f2c14e" stroke-width="2"/><path d="M56 58.6l-1 7m9-6v6m9-7.4 1 6.6" stroke="#f2c14e" stroke-width="2"/><g class="lo-boneco-chapeu-ponta"><path d="M46 33q8-24 30-20 14 3 18 12-6-3-12-1-7 3-6 9z" fill="#c8202b" stroke="#173f2b" stroke-width="2.4" stroke-linejoin="round"/><circle class="lo-antenna" cx="96" cy="27" r="6" fill="#fff" stroke="#173f2b" stroke-width="2.4"/></g><rect x="43" y="29" width="40" height="9" rx="4.5" fill="#fff" stroke="#173f2b" stroke-width="2.4"/><g class="lo-normal-eyes" fill="#173f2b"><circle cx="56" cy="44" r="2.6"/><circle cx="69" cy="44" r="2.6"/></g><g class="lo-happy-eyes" stroke="#173f2b" stroke-width="2.6" stroke-linecap="round" fill="none"><path d="M52.5 45q3.5-6 7 0M65.5 45q3.5-6 7 0"/></g><path d="M62 48.5l15 3.2-15 2.6z" fill="#f08a24" stroke="#c4621a" stroke-width="1.2" stroke-linejoin="round"/><g fill="#173f2b"><circle cx="55" cy="53.5" r="1.3"/><circle cx="58.5" cy="55.6" r="1.3"/><circle cx="62.5" cy="56.3" r="1.3"/><circle cx="66.5" cy="55.6" r="1.3"/></g><ellipse class="lo-blush" cx="51" cy="50" rx="3.6" ry="2.2" fill="#fca994"/><ellipse class="lo-blush" cx="73" cy="50" rx="3.6" ry="2.2" fill="#fca994"/></g>';function K(){var e=document.querySelector(".lo-whatsapp-widget .lo-robot");e&&(e.innerHTML=X,e.classList.add("lo-boneco-neve"))}function U(){var e=document.querySelector(".lo-site-header");if(!e)return;var t=document.createElement("div");t.className="lo-natal-luzes",t.setAttribute("aria-hidden","true"),e.appendChild(t);function r(){for(var a=t.clientWidth||window.innerWidth,c=t.clientHeight||34,i=a<700?150:230,l=c*.42,o=k("svg",{viewBox:"0 0 "+a+" "+c,preserveAspectRatio:"none"}),d="M0 2",f=0;f<a;f+=i)d+=" Q"+(f+i/2)+" "+(2+l*2)+" "+(f+i)+" 2";k("path",{d,class:"fio"},o);for(var v=a<700?30:38,m=z(11),g=0,y=v/2;y<a;y+=v,g++){var p=y%i/i,w=2+2*(1-p)*p*l*2,u=k("g",{transform:"translate("+y.toFixed(1)+" "+w.toFixed(1)+") rotate("+((p-.5)*30).toFixed(1)+")"},o);k("rect",{x:-2.6,y:-1,width:5.2,height:5,rx:1,class:"soquete"},u);var s=k("ellipse",{cx:0,cy:10,rx:4.2,ry:6.4,class:"lampada c"+(g%4+1)},u);s.style.animationDelay=(-m()*2.4).toFixed(2)+"s",s.style.animationDuration=(1.8+m()*1.6).toFixed(2)+"s"}t.innerHTML="",t.appendChild(o)}r();var n;window.addEventListener("resize",function(){clearTimeout(n),n=setTimeout(r,150)})}function C(e,t,r,n){T(e);var a=document.createElement("div");a.className="lo-natal-neve-topo "+t+(n?" claro":""),a.setAttribute("aria-hidden","true"),e.appendChild(a);function c(){for(var l=Math.max(40,a.clientWidth),o=Math.max(10,a.clientHeight),d=z(r),f=[],v=0;v<=l;v+=18+d()*26){var m=v/l,g=t==="esq"?Math.pow(1-m,.7):t==="dir"?Math.pow(m,.7):1,y=o*(.34+.24*d())*g,p=d()<.3?o*(.3+d()*.4)*g:0;f.push([v,y,p])}f.push([l,t==="esq"?0:o*.45,0]);function w(s){for(var x="M0 0 H"+l+" V"+(f[f.length-1][1]+s).toFixed(1),M=f.length-2;M>=0;M--){var B=f[M+1],h=f[M],_=(B[0]+h[0])/2;h[2]?(x+=" Q"+(_+4).toFixed(1)+" "+(B[1]+s).toFixed(1)+" "+(h[0]+5).toFixed(1)+" "+(h[1]+s).toFixed(1),x+=" Q"+(h[0]+4).toFixed(1)+" "+(h[1]+h[2]+s).toFixed(1)+" "+h[0].toFixed(1)+" "+(h[1]+h[2]+s).toFixed(1),x+=" Q"+(h[0]-4).toFixed(1)+" "+(h[1]+h[2]+s).toFixed(1)+" "+(h[0]-5).toFixed(1)+" "+(h[1]+s).toFixed(1)):x+=" Q"+_.toFixed(1)+" "+(Math.max(B[1],h[1])+5+s).toFixed(1)+" "+h[0].toFixed(1)+" "+(h[1]+s).toFixed(1)}return x+" Z"}var u=k("svg",{viewBox:"0 0 "+l+" "+(o+6),preserveAspectRatio:"none"});k("path",{d:w(2.5),class:"sombra"},u),k("path",{d:w(0),class:"neve"},u),a.innerHTML="",a.appendChild(u)}c(),S(a,e,function(){return[a]},["","baixa"]);var i;window.addEventListener("resize",function(){clearTimeout(i),i=setTimeout(c,150)})}function L(e,t){T(e);var r=document.createElement("div");r.className="lo-natal-monte "+t,r.setAttribute("aria-hidden","true");var n=t==="dir"?"M0 30 Q40 22 80 24 T160 16 T240 8 Q280 2 300 4 V30 Z":"M300 30 Q260 22 220 24 T140 16 T60 8 Q20 2 0 4 V30 Z";r.innerHTML='<svg viewBox="0 0 300 30" preserveAspectRatio="none"><path d="'+n+'" fill="#dfeaf2" transform="translate(0 -2)"/><path d="'+n+'" fill="#ffffff"/></svg>',e.appendChild(r),S(r,e,function(){return[r]},["","baixa"])}function R(e,t,r){T(e);var n=document.createElement("div");n.className="lo-natal-bolas"+(t?" "+t:""),n.setAttribute("aria-hidden","true");var a=[["#e0303d","#9c0f1b"],["#ffd257","#c9921c"],["#2fa35a","#14592f"]];a.forEach(function(c,i){var l=document.createElement("div");l.className="lo-natal-bola b"+(i+1);var o="lo-natal-g"+i;l.innerHTML='<svg viewBox="0 0 34 40"><defs><radialGradient id="'+o+'" cx="35%" cy="40%" r="70%"><stop offset="0" stop-color="#fff" stop-opacity=".9"/><stop offset=".18" stop-color="'+c[0]+'"/><stop offset="1" stop-color="'+c[1]+'"/></radialGradient></defs><rect x="12" y="0" width="10" height="7" rx="1.5" fill="#e9c66b" stroke="#a7802b" stroke-width="1"/><circle cx="17" cy="23" r="15.5" fill="url(#'+o+')"/><path d="M3 21q14 6 28 0" stroke="#fff6" stroke-width="2" fill="none"/></svg>',n.appendChild(l)}),e.appendChild(n),Y(n,r||e)}function Y(e,t){var r=e.className,n=["","curtas","mini"];function a(){var i=e.classList.contains("solta")?".lo-natal-bola svg":".lo-natal-bola, .lo-natal-bola svg";return[].slice.call(e.querySelectorAll(i))}function c(){var i=F(t);e.style.right="",e.style.top="",e.className=r;for(var l=parseFloat(getComputedStyle(e).right)||0,o=e.parentElement?e.parentElement.clientWidth:0,d=[l],f=l+20;f<o-120;f+=20)d.push(f);for(var v=l-20;v>=0;v-=20)d.push(v);e.style.top="";for(var m=0;m<n.length;m++){e.className=r+(n[m]?" "+n[m]:"");for(var g=0;g<d.length;g++)if(e.style.right=d[g]+"px",!N(a(),i))return}e.className=r+" solta";for(var y=e.parentElement?e.parentElement.clientHeight:0,p=16;p<y-90;p+=16){e.style.top=p+"px";for(var w=0;w<d.length;w++)if(e.style.right=d[w]+"px",!N(a(),i))return}e.style.top="",e.style.right="",e.className=r+" lo-natal-oculto"}c(),q.push(c)}function ee(e){T(e);var t=document.createElement("div");t.className="lo-natal-pinheiros",t.setAttribute("aria-hidden","true");var r=[[0,1],[34,.72],[60,.86]],n='<svg viewBox="0 0 100 64">';r.forEach(function(a){var c=a[0],i=a[1],l=60*i,o=34*i,d=62;n+='<g transform="translate('+c+' 0)"><rect x="'+(o/2-2.5)+'" y="'+(d-6)+'" width="5" height="6" rx="1" fill="#6b4423"/><path d="M'+o/2+" "+(d-l)+" L"+o+" "+(d-6)+' H0 Z" fill="#1f6b3a"/><path d="M'+o/2+" "+(d-l)+" L"+o*.82+" "+(d-l*.45)+" Q"+o/2+" "+(d-l*.38)+" "+o*.18+" "+(d-l*.45)+' Z" fill="#ffffff"/><circle cx="'+o*.36+'" cy="'+(d-l*.28)+'" r="1.8" fill="#e0303d"/><circle cx="'+o*.64+'" cy="'+(d-l*.2)+'" r="1.8" fill="#ffd257"/><circle cx="'+o*.5+'" cy="'+(d-l*.56)+'" r="1.6" fill="#ffd257"/></g>'}),t.innerHTML=n+"</svg>",e.appendChild(t),S(t,function(){return[e.previousElementSibling,e]},function(){return[t]},["","esq"],!0)}function A(e,t){T(e);var r=document.createElement("canvas");r.className="lo-natal-neve-canvas",r.setAttribute("aria-hidden","true"),e.appendChild(r);var n=r.getContext("2d"),a=[],c=0,i=0,l=1,o=!1,d=0,f=[],v=0;function m(){var u=e.getBoundingClientRect();f=F(e).map(function(s){return[s.left-u.left-5,s.top-u.top-5,s.right-u.left+5,s.bottom-u.top+5]}),v=Date.now()}function g(u,s){for(var x=0;x<f.length;x++){var M=f[x];if(u>M[0]&&u<M[2]&&s>M[1]&&s<M[3])return!0}return!1}function y(){l=document.documentElement.classList.contains("lo-aj-leve")?1:Math.min(window.devicePixelRatio||1,2),c=e.clientWidth,i=e.clientHeight,r.width=Math.round(c*l),r.height=Math.round(i*l),n.setTransform(l,0,0,l,0,0);var u=Math.min(140,Math.round(c*i/(t||9e3)));a=[];for(var s=0;s<u;s++)a.push({x:Math.random()*c,y:Math.random()*i,r:.8+Math.random()*2.4,v:.25+Math.random()*.75,f:Math.random()*Math.PI*2,a:.45+Math.random()*.5})}function p(){Date.now()-v>1200&&m(),n.clearRect(0,0,c,i);for(var u=0;u<a.length;u++){var s=a[u];I||(s.y+=s.v,s.f+=.012,s.x+=Math.sin(s.f)*.35,s.y>i+4&&(s.y=-4,s.x=Math.random()*c)),!g(s.x,s.y)&&(n.globalAlpha=s.a,n.beginPath(),n.arc(s.x,s.y,s.r,0,Math.PI*2),n.fillStyle="#ffffff",n.fill())}n.globalAlpha=1,o&&!I&&(d=requestAnimationFrame(p))}y(),p(),"IntersectionObserver"in window?new IntersectionObserver(function(u){var s=u[0].isIntersecting;s&&!o?(o=!0,d=requestAnimationFrame(p)):s||(o=!1,cancelAnimationFrame(d))}).observe(e):(o=!0,d=requestAnimationFrame(p));var w;window.addEventListener("resize",function(){clearTimeout(w),w=setTimeout(function(){y(),p()},150)})}function V(){K(),U();var e=document.querySelector(".lo-hero");e&&(A(e,8e3),R(e),L(e,"esq"));var t=document.querySelector(".lo-shipping-campaign");t&&C(t,"dir",9,!0);var r=document.querySelector(".lo-interone-section");r&&(A(r,11e3),L(r,"dir"));var n=document.querySelector(".lo-bottom-cta");n&&C(n,"cheio",21),document.querySelectorAll(".lo-category-hero, .lo-buy-hero, .lo-contact-hero").forEach(function(o,d){A(o,8500),C(o,"esq",5+d),R(o),L(o,"dir")});var a=document.querySelector(".lo-pdp .woocommerce-product-gallery");a&&R(a,"pequenas",a.closest(".product")||a);var c=document.querySelector(".lo-site-footer");c&&(C(c,"cheio",31,!0),ee(c));var i;window.addEventListener("resize",function(){clearTimeout(i),i=setTimeout(function(){E(!0)},300)}),window.addEventListener("load",function(){E(!0)}),setInterval(function(){document.hidden||E()},2e3);var l;new MutationObserver(function(o){for(var d=0;d<o.length;d++){var f=o[d].target;if(f.nodeType===1&&!f.closest(W)){clearTimeout(l),l=setTimeout(function(){E(),setTimeout(E,700),setTimeout(E,1600)},250);return}}}).observe(document.body,{attributes:!0,subtree:!0,attributeFilter:["hidden","class"]})}document.readyState==="loading"?document.addEventListener("DOMContentLoaded",V):V()})();
LO_NATAL_JS;
	}
	return '';
}

add_action( 'wp_head', function () {
	if ( ! lo_rd_natal_ativo() ) {
		return;
	}
	echo "<script>document.documentElement.classList.add('lo-natal');</script>\n";
	echo '<style id="lo-natal-css">' . lo_rd_natal_bloco( 'natal' ) . "</style>\n";
	echo '<style id="lo-natal-barra-css">' . lo_rd_natal_bloco( 'barra' ) . "</style>\n";
	echo '<style id="lo-bf-selo-css">' . lo_rd_natal_bloco( 'selo' ) . "</style>\n";
	if ( is_front_page() ) {
		echo '<style id="lo-bf-css">' . lo_rd_natal_bloco( 'bf' ) . "</style>\n";
		if ( ! lo_rd_aj_on() ) echo "<style>.lo-hero .lo-slides:not(.lo-bf-pronto){visibility:hidden;animation:lo-bf-revela 0s 2.5s forwards}@keyframes lo-bf-revela{to{visibility:visible}}</style>\n";
	}
}, 40 );

add_action( 'wp_body_open', function () {
	if ( lo_rd_natal_ativo() ) {
		ob_start();
	}
}, 0 );

add_action( 'wp_body_open', function () {
	if ( ! lo_rd_natal_ativo() ) {
		return;
	}
	$html = ob_get_clean();
	if ( false === $html ) {
		return;
	}
	$html = preg_replace( '#(<nav class="lo-nav[^"]*" aria-label="Menu principal">.*?</nav>)#s', '<div class="lo-natal-barra">$1</div>', $html, 1 );
	$html = preg_replace( '#<a class="lo-nav-offers"([^>]*)>(.*?)\s*Ofertas</a>#s', '<a class="lo-nav-offers lo-bf-nav lo-oferta"$1>$2 Black Friday</a>', $html, 1 );
	if ( is_front_page() ) {
		$faixa = lo_rd_natal_bloco( 'faixa' );
		$pos   = strpos( $html, '<div class="lo-scope lo-mini-bar">' );
		$html  = false === $pos ? $html . $faixa : substr_replace( $html, $faixa . "\n", $pos, 0 );
	}
	echo $html;
}, 2 );

function lo_rd_bf_insere_slide() {
	?>
	<script>
	(function () {
		'use strict';
		var lista = document.querySelector('.lo-hero .lo-slides');
		if (!lista) { return; }
		var slides = lista.querySelectorAll('.lo-slide');
		var total = slides.length + 1;
		slides.forEach(function (el, i) {
			el.hidden = true;
			el.classList.remove('lo-active');
			el.setAttribute('aria-label', (el.getAttribute('aria-label') || '').replace(/^\d+ de \d+/, (i + 2) + ' de ' + total));
		});
		lista.insertAdjacentHTML('afterbegin', <?php echo wp_json_encode( lo_rd_natal_bloco( 'slide' ) ); ?>);
		lista.firstElementChild.setAttribute('aria-label', '1 de ' + total + ': Black Friday LEDS ONE');
		var pontos = document.querySelector('.lo-hero .lo-dots');
		if (pontos) {
			pontos.querySelectorAll('[data-go]').forEach(function (b) {
				var n = Number(b.getAttribute('data-go')) + 1;
				b.setAttribute('data-go', n);
				b.removeAttribute('aria-current');
				b.setAttribute('aria-label', (b.getAttribute('aria-label') || '').replace(/^Destaque \d+/, 'Destaque ' + (n + 1)));
			});
			pontos.insertAdjacentHTML('afterbegin', '<button type="button" data-go="0" aria-label="Destaque 1: Black Friday LEDS ONE" aria-current="true"></button>');
		}
		lista.classList.add('lo-bf-pronto');
	})();
	</script>
	<?php
}

add_action( 'wp_footer', function () {
	if ( ! lo_rd_natal_ativo() || ! is_front_page() ) {
		return;
	}
	if ( ! lo_rd_aj_on() ) {
		lo_rd_bf_insere_slide();
	}
	?>
	<script id="lo-bf-js"><?php echo lo_rd_natal_bloco( 'relogio' ); ?></script>
	<?php
}, 6 );

add_action( 'wp_footer', function () {
	if ( ! lo_rd_natal_ativo() ) {
		return;
	}
	echo '<script id="lo-natal-js">' . lo_rd_natal_bloco( 'enfeites' ) . "</script>\n";
}, 100 );

function lo_rd_aj_chave() {
	$chave = (string) get_option( 'lo_rd_aj_chave', '' );
	if ( '' === $chave ) {
		$chave = wp_generate_password( 20, false );
		update_option( 'lo_rd_aj_chave', $chave, false );
	}
	return $chave;
}

function lo_rd_aj_teste() {
	static $teste = null;
	if ( null !== $teste ) {
		return $teste;
	}
	$chave = (string) get_option( 'lo_rd_aj_chave', '' );
	if ( '' === $chave ) {
		return $teste = false;
	}
	$valor = '';
	if ( isset( $_GET['lo_teste'] ) ) {
		$valor = sanitize_text_field( wp_unslash( $_GET['lo_teste'] ) );
	} elseif ( isset( $_COOKIE['woocommerce_lo_teste'] ) ) {
		$valor = sanitize_text_field( wp_unslash( $_COOKIE['woocommerce_lo_teste'] ) );
	}
	return $teste = ( '' !== $valor && hash_equals( $chave, $valor ) );
}

function lo_rd_aj_live() {
	return '1' === get_option( 'lo_rd_aj_live', '0' );
}

function lo_rd_aj_on() {
	if ( ( is_admin() && ! wp_doing_ajax() ) || ! function_exists( 'WC' ) ) {
		return false;
	}
	if ( lo_rd_aj_live() ) {
		return true;
	}
	if ( did_action( 'init' ) && current_user_can( 'manage_options' ) ) {
		return true;
	}
	return lo_rd_aj_teste();
}

function lo_rd_aj_exige_login() {
	return false;
}

function lo_rd_aj_msg() {
	return 'Entre na sua conta para adicionar produtos ao carrinho.';
}

add_action( 'init', function () {
	if ( ! isset( $_GET['lo_teste'] ) ) {
		return;
	}
	$valor = sanitize_text_field( wp_unslash( $_GET['lo_teste'] ) );
	$path  = COOKIEPATH ? COOKIEPATH : '/';
	if ( 'sair' === $valor ) {
		setcookie( 'woocommerce_lo_teste', '', time() - HOUR_IN_SECONDS, $path, COOKIE_DOMAIN, is_ssl(), true );
		unset( $_COOKIE['woocommerce_lo_teste'] );
		return;
	}
	if ( lo_rd_aj_teste() ) {
		setcookie( 'woocommerce_lo_teste', $valor, time() + 7 * DAY_IN_SECONDS, $path, COOKIE_DOMAIN, is_ssl(), true );
	}
}, 1 );

add_action( 'send_headers', function () {
	if ( ! lo_rd_aj_live() && lo_rd_aj_teste() ) {
		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'lo_teste' );
	}
} );

add_filter( 'body_class', function ( $classes ) {
	if ( lo_rd_aj_on() ) {
		$classes[] = 'lo-aj';
	}
	return $classes;
} );

add_filter( 'woocommerce_add_to_cart_validation', function ( $ok ) {
	if ( $ok && lo_rd_aj_exige_login() ) {
		wc_add_notice( lo_rd_aj_msg(), 'error' );
		return false;
	}
	return $ok;
}, 1 );

add_filter( 'woocommerce_add_to_cart_quantity', function ( $quantidade ) {
	return lo_rd_aj_exige_login() ? 0 : $quantidade;
}, 1 );

add_action( 'woocommerce_store_api_validate_add_to_cart', function () {
	if ( lo_rd_aj_exige_login() && class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
		throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'lo_login_obrigatorio', lo_rd_aj_msg(), 401 );
	}
}, 1 );

function lo_rd_aj_voltar() {
	$valor = isset( $_REQUEST['lo_voltar'] ) ? esc_url_raw( wp_unslash( $_REQUEST['lo_voltar'] ) ) : '';
	if ( '' === $valor ) {
		return '';
	}
	$ok = wp_validate_redirect( $valor, '' );
	if ( ! $ok || wp_parse_url( $ok, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return '';
	}
	return $ok;
}

function lo_rd_aj_campo_voltar() {
	$voltar = lo_rd_aj_voltar();
	if ( $voltar ) {
		echo '<input type="hidden" name="lo_voltar" value="' . esc_attr( $voltar ) . '">';
	}
}
add_action( 'woocommerce_login_form_end', 'lo_rd_aj_campo_voltar' );
add_action( 'woocommerce_register_form_end', 'lo_rd_aj_campo_voltar' );

add_filter( 'woocommerce_login_redirect', function ( $destino ) {
	$voltar = lo_rd_aj_voltar();
	return $voltar ? $voltar : $destino;
}, 99 );

add_filter( 'woocommerce_registration_redirect', function ( $destino ) {
	$voltar = lo_rd_aj_voltar();
	return $voltar ? $voltar : $destino;
}, 99 );

add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return;
	}
	$voltar = lo_rd_aj_voltar();
	if ( $voltar ) {
		wp_safe_redirect( $voltar );
		exit;
	}
}, 5 );

add_action( 'woocommerce_before_customer_login_form', function () {
	if ( ! lo_rd_aj_voltar() ) {
		return;
	}
	echo '<div class="lo-aj-aviso-conta" role="status"><strong>Falta pouco!</strong> Entre ou crie sua conta. O produto que você escolheu entra no carrinho automaticamente em seguida.</div>';
} );

add_filter( 'gettext', function ( $traduzido, $original ) {
	static $mapa = array(
		'Click here to login'        => 'Clique aqui para entrar',
		'Click here to login.'       => 'Clique aqui para entrar.',
		'Shipping may be available.' => 'O frete é calculado conforme o endereço de entrega.',
		'Edit wishlist'              => 'Editar lista',
		'Editar wishlist'            => 'Editar lista',
	);
	if ( isset( $mapa[ $traduzido ] ) ) {
		$chave = $traduzido;
	} elseif ( isset( $mapa[ $original ] ) ) {
		$chave = $original;
	} else {
		return $traduzido;
	}
	if ( ! did_action( 'wp_loaded' ) || ! lo_rd_aj_on() ) {
		return $traduzido;
	}
	return $mapa[ $chave ];
}, 20, 2 );

add_action( 'wp_head', function () {
	if ( ! lo_rd_aj_on() ) {
		return;
	}
	echo "<script>(function(){var d=document.documentElement,n=navigator;d.classList.add('lo-aj');if((window.innerWidth||1000)<800||(n.deviceMemory&&n.deviceMemory<=4)||(n.hardwareConcurrency&&n.hardwareConcurrency<=4)){d.classList.add('lo-aj-leve');}})();</script>\n";
}, 2 );

add_action( 'lo_rd_depois_hero', function () {
	if ( lo_rd_aj_on() && lo_rd_natal_ativo() ) {
		lo_rd_bf_insere_slide();
	}
} );

add_action( 'wp_footer', function () {
	if ( ! lo_rd_aj_on() ) {
		return;
	}
	$simular = current_user_can( 'manage_options' ) && isset( $_GET['lo_simular_visitante'] );
	$config  = array(
		'login'   => lo_rd_aj_exige_login() || $simular,
		'simular' => $simular,
		'logado'  => is_user_logged_in(),
		'conta'   => wc_get_page_permalink( 'myaccount' ),
		'contaPg' => function_exists( 'is_account_page' ) && is_account_page(),
		'lista'   => function_exists( 'lo_rd_wishlist_url' ) ? lo_rd_wishlist_url() : '',
	);
	?>
	<style id="lo-aj-css">
	.lo-aj .lo-hero .lo-slides{display:grid}
	.lo-aj .lo-hero .lo-slides>.lo-slide{grid-area:1/1;min-width:0}
	.lo-aj .lo-hero .lo-slides>.lo-slide[hidden]{display:grid!important;visibility:hidden!important;opacity:0!important;pointer-events:none!important}
	.lo-aj .lo-hero .lo-slides>.lo-slide[hidden] *{visibility:hidden!important;pointer-events:none!important;animation-play-state:paused!important}
	.lo-aj .lo-hero .lo-dots{gap:12px}
	.lo-aj .lo-hero .lo-dots button{position:relative;touch-action:manipulation}
	.lo-aj .lo-hero .lo-dots button:before{content:"";position:absolute;left:-6px;right:-6px;top:-17px;bottom:-17px}
	.lo-aj .lo-hero .lo-previous,.lo-aj .lo-hero .lo-next{min-width:44px;min-height:44px;touch-action:manipulation}
	.lo-aj-leve .lo-natal-luzes .lampada{filter:none!important}
	.lo-aj-leve .lo-interone-section .lo-natal-neve-canvas{display:none!important}
	.lo-aj .lo-pdp .summary form.cart .actions-button .mf-compare-button,.lo-aj .lo-pdp .summary form.cart .actions-button a.wcboost-products-compare-button,.lo-aj .mf-compare-button,.lo-aj .wcboost-products-compare-button,.lo-aj .compare-button,.lo-aj .wcboost-products-compare-widget,.lo-aj .wcboost-products-compare-bar{display:none!important}
	.lo-aj .lo-pdp .summary form.cart .single_add_to_cart_button.disabled.wc-variation-selection-needed{background:#0a2d1f!important;border-color:#0a2d1f!important;cursor:pointer}
	.lo-aj form.cart .variations.lo-aj-falta{border-radius:14px;animation:lo-aj-falta 1.2s ease-out 2}
	@keyframes lo-aj-falta{0%{box-shadow:0 0 0 0 rgba(242,193,78,.85)}100%{box-shadow:0 0 0 14px rgba(242,193,78,0)}}
	.lo-aj-dica{margin:10px 0 0;padding:10px 14px;border-radius:12px;background:#fff6dc;border:1px solid #f2c14e;color:#3d2f05;font:600 14px/1.4 "DM Sans",sans-serif}
	.lo-aj .lo-aj-enviando{position:relative;pointer-events:none;color:transparent!important;text-shadow:none!important}
	.lo-aj .lo-aj-enviando:after{content:"";position:absolute;left:50%;top:50%;width:20px;height:20px;margin:-10px 0 0 -10px;border:2.5px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:lo-aj-gira .7s linear infinite}
	@keyframes lo-aj-gira{to{transform:rotate(360deg)}}
	.lo-aj .lo-mini-bar img{height:46px!important;width:auto!important;max-width:none}
	.lo-aj .lo-footer-bottom .lo-assinatura{opacity:.75;font-size:12.5px}
	.lo-aj .lo-footer-bottom .lo-assinatura a{color:inherit;text-decoration:underline;text-underline-offset:2px}
	@media (max-width:700px){
		.lo-aj .lo-whatsapp-widget{right:10px!important;bottom:10px!important}
		.lo-aj .lo-whatsapp-button{width:46px!important;height:46px!important}
		.lo-aj .lo-whatsapp-button svg{width:24px!important;height:24px!important}
		.lo-aj .lo-site-footer{padding-bottom:70px}
	}
	.lo-aj.wcboost-wishlist-page .return-to-shop .button{display:inline-flex;align-items:center;min-height:46px;padding:0 24px!important;border-radius:999px!important;background:#0a2d1f!important;border:0!important;color:#fff!important;font:700 15px "DM Sans",sans-serif!important;text-transform:none!important}
	.lo-aj.wcboost-wishlist-page .return-to-shop .button:hover{background:#356a2b!important}
	.lo-aj.wcboost-wishlist-page .wishlist-empty .woocommerce-info{border-top-color:#356a2b!important}
	.lo-aj-aviso-lista,.lo-aj-aviso-conta{margin:0 0 18px;padding:14px 18px;border-radius:14px;background:#f2f8ee;border:1px solid #cfe4c2;color:#0a2d1f;font:500 14.5px/1.45 "DM Sans",sans-serif}
	.lo-aj-aviso-lista a{color:#2f7a22;font-weight:700}
	.lo-aj-modal{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(5,24,16,.62);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px);animation:lo-aj-fundo .2s ease-out}
	.lo-aj-modal[hidden]{display:none}
	.lo-aj-card{position:relative;box-sizing:border-box;width:100%;max-width:440px;max-height:calc(100vh - 32px);overflow:auto;padding:30px 26px 24px;border-radius:22px;background:#fff;color:#0a2d1f;font-family:"DM Sans",sans-serif;text-align:center;box-shadow:0 30px 70px rgba(0,0,0,.35);animation:lo-aj-sobe .28s cubic-bezier(.22,1,.36,1)}
	.lo-aj-card:before{content:"";position:absolute;left:0;right:0;top:0;height:6px;border-radius:22px 22px 0 0;background:linear-gradient(90deg,#356a2b,#9be15d,#f2c14e)}
	.lo-aj-ico{display:grid;place-items:center;width:64px;height:64px;margin:4px auto 14px;border-radius:20px;background:#0a2d1f;font-size:30px;line-height:1}
	.lo-aj-card h2{margin:0 0 12px;font:800 22px/1.25 Manrope,"DM Sans",sans-serif;letter-spacing:-.4px;color:#0a2d1f}
	.lo-aj-card p{margin:0 0 10px;font-size:15px;line-height:1.5;color:#33463b}
	.lo-aj-botoes{display:grid;gap:10px;margin-top:20px}
	.lo-aj-btn{display:flex;align-items:center;justify-content:center;min-height:52px;padding:0 18px;border-radius:999px;font:800 14.5px/1 "DM Sans",sans-serif;letter-spacing:.6px;text-decoration:none!important;transition:transform .15s,background .2s,box-shadow .2s}
	.lo-aj-btn:active{transform:scale(.98)}
	.lo-aj-btn-1{background:#f2c14e;color:#0a2d1f!important;box-shadow:0 8px 20px rgba(242,193,78,.4)}
	.lo-aj-btn-1:hover{background:#ffd36a}
	.lo-aj-btn-2{background:#fff;color:#0a2d1f!important;border:2px solid #0a2d1f}
	.lo-aj-btn-2:hover{background:#f2f8ee}
	.lo-aj-x{position:absolute;top:12px;right:12px;display:grid;place-items:center;width:40px;height:40px;padding:0;border:0;border-radius:50%;background:#f1f4f0;color:#0a2d1f;font:400 26px/1 sans-serif;cursor:pointer}
	.lo-aj-x:hover{background:#e2ecdc}
	.lo-aj-btn:focus-visible,.lo-aj-x:focus-visible{outline:3px solid #9be15d;outline-offset:2px}
	@keyframes lo-aj-fundo{from{opacity:0}to{opacity:1}}
	@keyframes lo-aj-sobe{from{opacity:0;transform:translateY(18px) scale(.97)}to{opacity:1;transform:none}}
	@media (max-width:480px){.lo-aj-modal{align-items:flex-end;padding:0}.lo-aj-card{max-width:none;border-radius:22px 22px 0 0;padding:28px 20px calc(20px + env(safe-area-inset-bottom))}.lo-aj-card h2{font-size:20px}}
	@media (prefers-reduced-motion:reduce){.lo-aj-modal,.lo-aj-card,.lo-aj form.cart .variations.lo-aj-falta{animation:none}}
	</style>
	<script id="lo-aj-js">
	(function () {
		'use strict';
		var C = <?php echo wp_json_encode( $config ); ?>;
		var CHAVE = 'lo_aj_intencao', VALIDADE = 30 * 60 * 1000;
		var corpo = document.body;
		function logado() { return C.logado || corpo.classList.contains('logged-in'); }
		function exige() { return C.login && (C.simular || !corpo.classList.contains('logged-in')); }
		function ler() { try { var v = JSON.parse(localStorage.getItem(CHAVE) || 'null'); if (v && Date.now() - v.t < VALIDADE) { return v; } localStorage.removeItem(CHAVE); } catch (e) {} return null; }
		function salvar(v) { try { localStorage.setItem(CHAVE, JSON.stringify(v)); } catch (e) {} }
		function limpar() { try { localStorage.removeItem(CHAVE); } catch (e) {} }
		function aqui() { return location.href.split('#')[0]; }

		function restaurar() {
			var i = ler();
			if (!i || !logado()) { return; }
			limpar();
			var f = document.createElement('form');
			f.method = 'post';
			f.action = i.url;
			f.style.display = 'none';
			Object.keys(i.campos).forEach(function (k) {
				[].concat(i.campos[k]).forEach(function (v) {
					var e = document.createElement('input');
					e.type = 'hidden'; e.name = k; e.value = v;
					f.appendChild(e);
				});
			});
			corpo.appendChild(f);
			f.submit();
		}

		var modal = null, origem = null;
		function abrir(botao) {
			origem = botao || null;
			var voltar = encodeURIComponent(aqui());
			var sep = C.conta.indexOf('?') > -1 ? '&' : '?';
			if (!modal) {
				modal = document.createElement('div');
				modal.className = 'lo-aj-modal';
				modal.hidden = true;
				modal.innerHTML = '<div class="lo-aj-card" role="dialog" aria-modal="true" aria-labelledby="lo-aj-titulo" aria-describedby="lo-aj-texto">'
					+ '<button type="button" class="lo-aj-x" aria-label="Fechar">×</button>'
					+ '<h2 id="lo-aj-titulo">🛒 Entre na sua conta para continuar!</h2>'
					+ '<div id="lo-aj-texto"><p>Para adicionar produtos ao carrinho da Leds One, é necessário estar conectado à sua conta.</p>'
					+ '<p>Assim, suas escolhas poderão ficar vinculadas ao seu cadastro, facilitando a continuidade das compras.</p></div>'
					+ '<div class="lo-aj-botoes"><a class="lo-aj-btn lo-aj-btn-1" data-lo-aj="entrar">ENTRAR NA MINHA CONTA</a>'
					+ '<a class="lo-aj-btn lo-aj-btn-2" data-lo-aj="cadastro">CRIAR UMA CONTA</a></div></div>';
				corpo.appendChild(modal);
				modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('.lo-aj-x')) { fechar(true); } });
				modal.addEventListener('keydown', function (e) {
					if (e.key === 'Escape') { e.preventDefault(); fechar(true); return; }
					if (e.key !== 'Tab') { return; }
					var f = modal.querySelectorAll('button,a[href]'), a = f[0], z = f[f.length - 1];
					if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); }
					else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
				});
			}
			modal.querySelector('[data-lo-aj="entrar"]').href = C.conta + sep + 'lo_voltar=' + voltar + '#lo-entrar';
			modal.querySelector('[data-lo-aj="cadastro"]').href = C.conta + sep + 'lo_voltar=' + voltar + '#lo-cadastro';
			if (!modal.hidden) { return; }
			modal.hidden = false;
			document.documentElement.style.overflow = 'hidden';
			setTimeout(function () { var b = modal.querySelector('.lo-aj-btn-1'); if (b) { b.focus(); } }, 30);
		}
		function fechar(cancelou) {
			if (!modal || modal.hidden) { return; }
			modal.hidden = true;
			document.documentElement.style.overflow = '';
			if (cancelou) { limpar(); }
			if (origem && origem.focus) { origem.focus(); }
		}

		function camposDoForm(form, botao) {
			var fd;
			try { fd = new FormData(form, botao); } catch (e) { fd = new FormData(form); if (botao && botao.name) { fd.append(botao.name, botao.value); } }
			var c = {};
			fd.forEach(function (v, k) {
				if (typeof v !== 'string') { return; }
				if (k in c) { c[k] = [].concat(c[k], v); } else { c[k] = v; }
			});
			if (!c['add-to-cart'] && form.querySelector('[name="add-to-cart"]')) { c['add-to-cart'] = form.querySelector('[name="add-to-cart"]').value; }
			return c;
		}

		function dicaVariacao(form) {
			var tabela = form.querySelector('.variations');
			if (!tabela) { return; }
			var nome = '';
			tabela.querySelectorAll('select').forEach(function (s) {
				if (!nome && !s.value) {
					var l = form.querySelector('label[for="' + s.id + '"]');
					nome = l ? l.textContent.replace(/[:*]/g, '').trim() : '';
				}
			});
			var dica = form.querySelector('.lo-aj-dica');
			if (!dica) {
				dica = document.createElement('p');
				dica.className = 'lo-aj-dica';
				dica.setAttribute('role', 'alert');
				tabela.parentNode.insertBefore(dica, tabela.nextSibling);
			}
			dica.textContent = 'Escolha ' + (nome ? 'a opção de ' + nome.toLowerCase() : 'uma opção') + ' acima para adicionar ao carrinho.';
			tabela.classList.remove('lo-aj-falta');
			void tabela.offsetWidth;
			tabela.classList.add('lo-aj-falta');
			tabela.scrollIntoView({ behavior: 'smooth', block: 'center' });
		}

		function produtoDoLink(a) {
			var id = a.getAttribute('data-product_id') || '';
			var href = a.getAttribute('href') || '';
			var m = href.match(/[?&]add-to-cart=(\d+)/);
			if (!id && m) { id = m[1]; }
			if (!id || (!m && !a.classList.contains('ajax_add_to_cart'))) { return null; }
			return { 'add-to-cart': id, quantity: a.getAttribute('data-quantity') || '1' };
		}

		document.addEventListener('click', function (e) {
			var botao = e.target.closest && e.target.closest('.single_add_to_cart_button, button[name="add-to-cart"], a.add_to_cart_button, a.ajax_add_to_cart, a[href*="add-to-cart="]');
			if (!botao) { return; }
			var form = botao.closest('form.cart');
			if (form && botao.classList.contains('disabled')) {
				if (botao.classList.contains('wc-variation-selection-needed')) {
					e.preventDefault();
					e.stopImmediatePropagation();
					dicaVariacao(form);
				}
				return;
			}
			if (!exige()) { return; }
			var campos = form ? camposDoForm(form, botao) : produtoDoLink(botao);
			if (!campos) { return; }
			e.preventDefault();
			e.stopImmediatePropagation();
			salvar({ t: Date.now(), url: form && form.getAttribute('action') ? new URL(form.getAttribute('action'), location.href).href.split('#')[0] : aqui(), campos: campos });
			abrir(botao);
		}, true);

		document.addEventListener('submit', function (e) {
			var form = e.target;
			if (!form.matches || !form.matches('form.cart')) { return; }
			var botao = (e.submitter && e.submitter.closest('.single_add_to_cart_button, [name="add-to-cart"]')) || form.querySelector('.single_add_to_cart_button');
			if (exige()) {
				e.preventDefault();
				e.stopImmediatePropagation();
				salvar({ t: Date.now(), url: form.getAttribute('action') ? new URL(form.getAttribute('action'), location.href).href.split('#')[0] : aqui(), campos: camposDoForm(form, botao) });
				abrir(botao);
				return;
			}
			if (botao && !e.defaultPrevented) {
				setTimeout(function () { if (!e.defaultPrevented) { botao.classList.add('lo-aj-enviando'); } }, 0);
			}
		}, true);

		window.addEventListener('pageshow', function () {
			document.querySelectorAll('.lo-aj-enviando').forEach(function (b) { b.classList.remove('lo-aj-enviando'); });
		});

		if (C.contaPg) {
			var alvo = location.hash === '#lo-cadastro' ? document.querySelector('form.woocommerce-form-register, form.register') : (location.hash === '#lo-entrar' ? document.querySelector('form.woocommerce-form-login, form.login') : null);
			if (alvo) {
				setTimeout(function () {
					alvo.scrollIntoView({ behavior: 'smooth', block: 'start' });
					var campo = alvo.querySelector('input[type="email"], input[type="text"]');
					if (campo) { campo.focus({ preventScroll: true }); }
				}, 250);
			}
		}

		if (corpo.classList.contains('wcboost-wishlist-page') && !logado()) {
			var lista = document.querySelector('.wcboost-wishlist');
			if (lista && !document.querySelector('.lo-aj-aviso-lista')) {
				var aviso = document.createElement('div');
				aviso.className = 'lo-aj-aviso-lista';
				aviso.innerHTML = 'Sua lista fica salva só neste aparelho. <a href="' + C.conta + '">Entre na sua conta</a> para guardar seus produtos em qualquer celular ou computador.';
				lista.parentNode.insertBefore(aviso, lista);
			}
		}

		var trocas = { 'Click here to login': 'Clique aqui para entrar', 'Shipping may be available.': 'O frete é calculado conforme o endereço de entrega.', 'Editar wishlist': 'Editar lista', 'Edit wishlist': 'Editar lista' };
		function traduzir(raiz) {
			var w = document.createTreeWalker(raiz || corpo, NodeFilter.SHOW_TEXT, null);
			var n;
			while ((n = w.nextNode())) {
				var t = n.nodeValue.trim();
				if (t && trocas[t]) { n.nodeValue = n.nodeValue.replace(t, trocas[t]); }
			}
		}
		traduzir();
		if (window.jQuery) { window.jQuery(document.body).on('updated_checkout updated_cart_totals updated_wc_div', function () { traduzir(); }); }

		restaurar();
	})();
	</script>
	<?php
}, 30 );

function lo_rd_cep_on() {
	if ( ! function_exists( 'WC' ) ) {
		return false;
	}
	if ( '1' === get_option( 'lo_rd_cep_live', '0' ) ) {
		return true;
	}
	return current_user_can( 'manage_options' );
}

function lo_rd_cep_txt( $s ) {
	$s = strtolower( remove_accents( (string) $s ) );
	$s = preg_replace( '/[^a-z0-9 ]+/', ' ', $s );
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}

function lo_rd_cep_nucleo( $rua ) {
	$fora = array( 'rua', 'r', 'avenida', 'av', 'ave', 'travessa', 'tv', 'trav', 'alameda', 'al', 'estrada', 'est', 'rodovia', 'rod', 'praca', 'pc', 'pca', 'largo', 'lgo', 'via', 'viela', 'servidao', 'beco', 'vila', 'quadra', 'qd', 'de', 'da', 'do', 'das', 'dos', 'e' );
	$partes = array_filter( explode( ' ', lo_rd_cep_txt( preg_replace( '/\s+-\s+.*$/', '', (string) $rua ) ) ), function ( $p ) use ( $fora ) {
		return '' !== $p && ! in_array( $p, $fora, true );
	} );
	return array_values( $partes );
}

function lo_rd_cep_rua_ok( $digitada, $do_cep ) {
	$a = lo_rd_cep_nucleo( $digitada );
	$b = lo_rd_cep_nucleo( $do_cep );
	if ( ! $a || ! $b ) {
		return true;
	}
	$iguais = count( array_intersect( $b, $a ) );
	return $iguais >= max( 1, (int) ceil( count( $b ) / 2 ) );
}

function lo_rd_cep_consulta( $cep ) {
	$cep = preg_replace( '/\D/', '', (string) $cep );
	if ( 8 !== strlen( $cep ) ) {
		return array( 'ok' => false );
	}
	$chave = 'lo_cep2_' . $cep;
	$salvo = get_transient( $chave );
	if ( is_array( $salvo ) ) {
		return $salvo;
	}
	$res = null;
	$r   = wp_remote_get( 'https://viacep.com.br/ws/' . $cep . '/json/', array( 'timeout' => 5 ) );
	if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) {
		$d = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( is_array( $d ) && ! empty( $d['erro'] ) ) {
			$res = array( 'ok' => false );
		} elseif ( is_array( $d ) && ! empty( $d['localidade'] ) && ! empty( $d['uf'] ) ) {
			$res = array(
				'ok'     => true,
				'rua'    => (string) ( $d['logradouro'] ?? '' ),
				'bairro' => (string) ( $d['bairro'] ?? '' ),
				'cidade' => (string) $d['localidade'],
				'uf'     => strtoupper( (string) $d['uf'] ),
			);
		}
	}
	if ( null === $res ) {
		$r = wp_remote_get( 'https://brasilapi.com.br/api/cep/v1/' . $cep, array( 'timeout' => 5 ) );
		if ( ! is_wp_error( $r ) ) {
			$codigo = (int) wp_remote_retrieve_response_code( $r );
			$d      = json_decode( wp_remote_retrieve_body( $r ), true );
			if ( 200 === $codigo && is_array( $d ) && ! empty( $d['city'] ) && ! empty( $d['state'] ) && 'open-cep' !== ( $d['service'] ?? '' ) ) {
				$res = array(
					'ok'     => true,
					'rua'    => (string) ( $d['street'] ?? '' ),
					'bairro' => (string) ( $d['neighborhood'] ?? '' ),
					'cidade' => (string) $d['city'],
					'uf'     => strtoupper( (string) $d['state'] ),
				);
			} elseif ( 404 === $codigo ) {
				$res = array( 'ok' => false );
			}
		}
	}
	if ( null === $res ) {
		return null;
	}
	set_transient( $chave, $res, $res['ok'] ? 30 * DAY_IN_SECONDS : 6 * HOUR_IN_SECONDS );
	return $res;
}

function lo_rd_cep_ajax() {
	$cep  = isset( $_GET['cep'] ) ? sanitize_text_field( wp_unslash( $_GET['cep'] ) ) : '';
	$info = lo_rd_cep_consulta( $cep );
	if ( null === $info ) {
		wp_send_json( array( 'status' => 'indisponivel' ) );
	}
	if ( empty( $info['ok'] ) ) {
		wp_send_json( array( 'status' => 'invalido' ) );
	}
	wp_send_json( array( 'status' => 'ok' ) + $info );
}
add_action( 'wp_ajax_lo_cep', 'lo_rd_cep_ajax' );
add_action( 'wp_ajax_nopriv_lo_cep', 'lo_rd_cep_ajax' );

function lo_rd_cep_nota( $texto = null ) {
	static $notas = array();
	if ( null !== $texto ) {
		$notas[] = $texto;
	}
	return $notas;
}

add_action( 'woocommerce_after_checkout_validation', function ( $dados, $erros ) {
	if ( ! lo_rd_cep_on() ) {
		return;
	}
	$tipos = array( 'billing_' => '' );
	if ( ! empty( $dados['ship_to_different_address'] ) ) {
		$tipos['shipping_'] = ' de entrega';
	}
	foreach ( $tipos as $t => $rotulo ) {
		$pais = isset( $dados[ $t . 'country' ] ) ? strtoupper( (string) $dados[ $t . 'country' ] ) : 'BR';
		if ( $pais && 'BR' !== $pais ) {
			continue;
		}
		$cep = isset( $dados[ $t . 'postcode' ] ) ? (string) $dados[ $t . 'postcode' ] : '';
		$dig = preg_replace( '/\D/', '', $cep );
		if ( 8 !== strlen( $dig ) ) {
			$erros->add( 'validation', 'O CEP' . $rotulo . ' precisa ter 8 números. Confira antes de finalizar.' );
			continue;
		}
		$fmt  = substr( $dig, 0, 5 ) . '-' . substr( $dig, 5 );
		$info = lo_rd_cep_consulta( $dig );
		if ( null === $info ) {
			lo_rd_cep_nota( 'CEP' . $rotulo . ' ' . $fmt . ' não foi verificado (serviço de CEP fora do ar na hora da compra). Confira o endereço antes de postar.' );
			continue;
		}
		if ( empty( $info['ok'] ) ) {
			$erros->add( 'validation', 'O CEP' . $rotulo . ' ' . $fmt . ' não existe. Confira o número antes de finalizar.' );
			continue;
		}
		$cidade = isset( $dados[ $t . 'city' ] ) ? (string) $dados[ $t . 'city' ] : '';
		$uf     = isset( $dados[ $t . 'state' ] ) ? strtoupper( (string) $dados[ $t . 'state' ] ) : '';
		if ( lo_rd_cep_txt( $cidade ) !== lo_rd_cep_txt( $info['cidade'] ) || $uf !== $info['uf'] ) {
			$erros->add( 'validation', sprintf( 'O CEP%s %s é de %s/%s, mas o endereço está com %s/%s. Confira o CEP ou a cidade.', $rotulo, $fmt, $info['cidade'], $info['uf'], '' !== $cidade ? $cidade : '(sem cidade)', '' !== $uf ? $uf : '-' ) );
			continue;
		}
		$rua = isset( $dados[ $t . 'address_1' ] ) ? (string) $dados[ $t . 'address_1' ] : '';
		if ( '' !== $info['rua'] && ! lo_rd_cep_rua_ok( $rua, $info['rua'] ) ) {
			lo_rd_cep_nota( sprintf( 'Atenção: a rua digitada no endereço%s (%s) não é a rua do CEP %s (%s). Confira com o cliente antes de postar.', $rotulo, $rua, $fmt, $info['rua'] ) );
		}
	}
}, 25, 2 );

add_action( 'woocommerce_checkout_order_created', function ( $pedido ) {
	foreach ( lo_rd_cep_nota() as $nota ) {
		$pedido->add_order_note( $nota );
	}
} );

add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url() || ! lo_rd_cep_on() ) {
		return;
	}
	?>
	<style id="lo-cep-css">
	.lo-cep-status{display:none;margin:6px 0 0;padding:7px 11px 7px 32px;position:relative;border-radius:9px;font-family:"DM Sans",sans-serif;font-size:13px;line-height:1.4;animation:lo-cep-in .3s ease-out}
	.lo-cep-status:before{position:absolute;left:10px;top:7px;width:16px;height:16px;border-radius:50%;color:#fff;font:700 11px/16px "DM Sans",sans-serif;text-align:center}
	.lo-cep-status.on{display:block}
	.lo-cep-status.ok{background:#effaf3;border:1px solid #bfe6cc;color:#14592f}
	.lo-cep-status.ok:before{content:"✓";background:#1f7a3d}
	.lo-cep-status.erro{background:#fdf3f2;border:1px solid #f6d3cf;color:#b4382c}
	.lo-cep-status.erro:before{content:"!";background:#e05a4d}
	.lo-cep-status.busca{background:#f5f7f6;border:1px solid #e3e8e5;color:#55635b}
	.lo-cep-status.busca:before{content:"";box-sizing:border-box;border:2px solid #9fb3a7;border-top-color:transparent;animation:lo-cep-gira .7s linear infinite}
	.lo-cep-status.aviso{background:#fff8e8;border:1px solid #f3dfaa;color:#8a5a00}
	.lo-cep-status.aviso:before{content:"!";background:#e0a21b}
	input.lo-cep-travado{background:#f3f6f4!important;color:#33443a!important;cursor:not-allowed}
	.lo-cep-balao{position:relative;box-sizing:border-box;margin:0 0 18px;padding:14px 16px 14px 52px;border:1px solid #bfe6cc;border-radius:14px;background:#effaf3;color:#173f2b;font-family:"DM Sans",sans-serif;font-size:14px;line-height:1.45;text-align:left;box-shadow:0 6px 18px rgba(23,63,43,.08);animation:lo-cep-pop .45s cubic-bezier(.2,1.4,.4,1)}
	.lo-cep-balao:after{content:"";position:absolute;left:50%;bottom:-9px;width:16px;height:16px;margin-left:-8px;background:#effaf3;border-right:1px solid #bfe6cc;border-bottom:1px solid #bfe6cc;transform:rotate(45deg)}
	.lo-cep-balao .lo-cep-ico{position:absolute;left:14px;top:14px;width:26px;height:26px;border-radius:50%;background:#1f7a3d;color:#fff;font-size:14px;line-height:26px;text-align:center}
	.lo-cep-balao strong{display:block;margin-bottom:4px;font-size:15px;color:#14592f}
	.lo-cep-balao .lo-cep-end{display:block;margin:2px 0 6px;color:#173f2b}
	.lo-cep-balao small{display:block;color:#4d6457;font-size:12.5px}
	.lo-cep-balao a{color:#1f7a3d;font-weight:600;text-decoration:underline;cursor:pointer}
	.lo-cep-balao.alerta{border-color:#f3dfaa;background:#fff8e8}
	.lo-cep-balao.alerta:after{background:#fff8e8;border-color:#f3dfaa}
	.lo-cep-balao.alerta .lo-cep-ico{background:#e0a21b}
	.lo-cep-balao.alerta strong{color:#8a5a00}
	.lo-cep-balao.chama{animation:lo-cep-chama .6s ease-in-out 2}
	@keyframes lo-cep-in{from{opacity:0;transform:translateY(-3px)}to{opacity:1;transform:none}}
	@keyframes lo-cep-pop{from{opacity:0;transform:translateY(8px) scale(.97)}to{opacity:1;transform:none}}
	@keyframes lo-cep-chama{0%,100%{transform:none}25%{transform:translateX(-5px)}75%{transform:translateX(5px)}}
	@keyframes lo-cep-gira{to{transform:rotate(360deg)}}
	@media (prefers-reduced-motion:reduce){.lo-cep-status,.lo-cep-balao,.lo-cep-balao.chama{animation:none}}
	</style>
	<script id="lo-cep-js">
	(function () {
		if (!window.jQuery) { return; }
		var $ = window.jQuery;
		var AJAX = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
		var cache = {};
		var est = { billing: null, shipping: null };
		var ultimo = { billing: '', shipping: '' };
		var balaoVisto = false;

		function el(id) { return document.getElementById(id); }
		function dig(v) { return String(v || '').replace(/\D/g, ''); }
		function fmt(d) { return d.length === 8 ? d.slice(0, 5) + '-' + d.slice(5) : d; }
		function txt(s) { return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9 ]+/g, ' ').replace(/\s+/g, ' ').trim(); }
		var FORA = ['rua','r','avenida','av','ave','travessa','tv','trav','alameda','al','estrada','est','rodovia','rod','praca','pc','pca','largo','lgo','via','viela','servidao','beco','vila','quadra','qd','de','da','do','das','dos','e'];
		function nucleo(s) { return txt(String(s || '').replace(/\s+-\s+.*$/, '')).split(' ').filter(function (p) { return p && FORA.indexOf(p) < 0; }); }
		function ruaOk(a, b) {
			var x = nucleo(a), y = nucleo(b);
			if (!x.length || !y.length) { return true; }
			var n = y.filter(function (p) { return x.indexOf(p) >= 0; }).length;
			return n >= Math.max(1, Math.ceil(y.length / 2));
		}
		function esc(s) { return String(s || '').replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

		function status(p, campo, tipo, html) {
			var inp = el(p + '_' + campo);
			if (!inp) { return; }
			var row = inp.closest('.form-row') || inp.parentNode;
			var s = row.querySelector('.lo-cep-status');
			if (!s) {
				s = document.createElement('div');
				s.className = 'lo-cep-status';
				s.setAttribute('role', 'status');
				s.setAttribute('aria-live', 'polite');
				(inp.closest('.woocommerce-input-wrapper') || inp).insertAdjacentElement('afterend', s);
			}
			s.className = 'lo-cep-status' + (tipo ? ' on ' + tipo : '');
			s.innerHTML = html || '';
			if (campo === 'postcode') {
				row.classList.toggle('woocommerce-invalid', tipo === 'erro');
				row.classList.toggle('woocommerce-validated', tipo === 'ok');
			}
		}

		function travar(p, sim) {
			var c = el(p + '_city');
			if (c) { c.readOnly = !!sim; c.classList.toggle('lo-cep-travado', !!sim); }
		}

		function ajustar(p) {
			var i = est[p];
			if (!i || i.status !== 'ok') { travar(p, false); return; }
			var c = el(p + '_city'), u = el(p + '_state'), r = el(p + '_address_1'), b = el(p + '_neighborhood');
			if (r && !r.value.trim() && i.rua) { r.value = i.rua; $(r).trigger('change'); }
			if (b && !b.value.trim() && i.bairro) { b.value = i.bairro; $(b).trigger('change'); }
			if (c && txt(c.value) !== txt(i.cidade)) { c.value = i.cidade; $(c).trigger('change'); }
			if (u && String(u.value).toUpperCase() !== i.uf) { $(u).val(i.uf).trigger('change'); }
			travar(p, true);
			conferirRua(p);
		}

		function conferirRua(p) {
			var i = est[p], r = el(p + '_address_1');
			if (!r) { return; }
			if (i && i.status === 'ok' && i.rua && r.value.trim() && !ruaOk(r.value, i.rua)) {
				status(p, 'address_1', 'aviso', 'O CEP ' + esc(fmt(i.cep)) + ' é da <strong>' + esc(i.rua) + '</strong>. Confira se a rua ou o CEP estão certos.');
			} else {
				status(p, 'address_1', '', '');
			}
			balao();
		}

		function verificar(p, forcar) {
			var inp = el(p + '_postcode');
			if (!inp) { return; }
			var pais = el(p + '_country');
			if (pais && pais.value && pais.value !== 'BR') { est[p] = null; status(p, 'postcode', '', ''); travar(p, false); balao(); return; }
			var d = dig(inp.value);
			if (d.length < 8) {
				ultimo[p] = '';
				est[p] = d.length ? { status: 'curto' } : null;
				travar(p, false);
				status(p, 'postcode', forcar && d.length ? 'erro' : '', forcar && d.length ? 'O CEP precisa ter 8 números.' : '');
				balao();
				return;
			}
			if (d.length > 8) { est[p] = { status: 'invalido' }; status(p, 'postcode', 'erro', 'O CEP precisa ter 8 números.'); balao(); return; }
			if (d === ultimo[p] && !forcar) { return; }
			ultimo[p] = d;
			if (cache[d]) { aplicar(p, d, cache[d]); return; }
			est[p] = { status: 'buscando', cep: d };
			status(p, 'postcode', 'busca', 'Verificando o CEP…');
			$.ajax({ url: AJAX, data: { action: 'lo_cep', cep: d }, dataType: 'json', timeout: 12000 })
				.done(function (r) { if (r && r.status !== 'indisponivel') { cache[d] = r; } aplicar(p, d, r || { status: 'indisponivel' }); })
				.fail(function () { aplicar(p, d, { status: 'indisponivel' }); });
		}

		function aplicar(p, d, r) {
			if (dig((el(p + '_postcode') || {}).value) !== d) { return; }
			est[p] = $.extend({ cep: d }, r);
			if (r.status === 'ok') {
				status(p, 'postcode', 'ok', 'CEP de <strong>' + esc(r.cidade) + '/' + esc(r.uf) + '</strong>' + (r.rua ? ' · ' + esc(r.rua) + (r.bairro ? ', ' + esc(r.bairro) : '') : ''));
				setTimeout(function () { ajustar(p); }, 900);
			} else if (r.status === 'invalido') {
				travar(p, false);
				status(p, 'postcode', 'erro', 'Não encontramos esse CEP. Confira o número, um dígito trocado faz a encomenda ir para outro lugar.');
			} else {
				travar(p, false);
				status(p, 'postcode', '', '');
			}
			balao();
		}

		function alvo() {
			var cb = el('ship-to-different-address-checkbox');
			return cb && cb.checked ? 'shipping' : 'billing';
		}

		function val(p, c) { var e = el(p + '_' + c); return e ? String(e.value || '').trim() : ''; }

		function balao() {
			var po = document.querySelector('#payment .place-order') || (el('place_order') || {}).parentNode;
			if (!po) { return; }
			var b = document.querySelector('.lo-cep-balao');
			var p = alvo(), i = est[p];
			if (!i || (i.status !== 'ok' && i.status !== 'indisponivel')) {
				if (b) { b.remove(); }
				return;
			}
			if (!b) {
				b = document.createElement('div');
				b.className = 'lo-cep-balao';
				b.setAttribute('role', 'note');
				if (balaoVisto) { b.style.animation = 'none'; }
				balaoVisto = true;
				po.insertBefore(b, po.firstChild);
			} else if (b.parentNode !== po) {
				po.insertBefore(b, po.firstChild);
			}
			var rua = val(p, 'address_1'), num = val(p, 'number'), comp = val(p, 'address_2'), bai = val(p, 'neighborhood'), cid = val(p, 'city');
			var ufEl = el(p + '_state'), uf = ufEl ? String(ufEl.value || '') : '';
			var nome = (val(p, 'first_name') + ' ' + val(p, 'last_name')).trim();
			var l1 = [rua + (num ? ', ' + num : ''), comp].filter(Boolean).join(' – ');
			var l2 = [bai, cid + (uf ? '/' + uf : '')].filter(Boolean).join(' – ');
			var difRua = i.status === 'ok' && i.rua && rua && !ruaOk(rua, i.rua);
			var falta = !rua || !num || !cid;
			b.classList.toggle('alerta', difRua || falta);
			b.innerHTML = '<span class="lo-cep-ico" aria-hidden="true">' + (difRua || falta ? '!' : '📦') + '</span>' +
				'<strong>' + (difRua ? 'A rua não confere com o CEP' : (falta ? 'Falta completar o endereço' : 'Confira se o endereço está certinho')) + '</strong>' +
				'<span class="lo-cep-end">' + (nome ? esc(nome) + '<br>' : '') + esc(l1 || '(rua e número)') + '<br>' + esc(l2) + '<br>CEP ' + esc(fmt(dig(val(p, 'postcode')))) + '</span>' +
				'<small>' + (difRua ? 'O CEP ' + esc(fmt(i.cep)) + ' é da ' + esc(i.rua) + '. ' : '') + 'É para esse endereço que vamos enviar o seu pedido. Se algo estiver errado, <a data-lo-cep-ir>corrija antes de finalizar</a>.</small>';
		}

		$(document.body).on('click', '[data-lo-cep-ir]', function (e) {
			e.preventDefault();
			var p = alvo(), c = el(p + '_postcode');
			if (c) { c.scrollIntoView({ behavior: 'smooth', block: 'center' }); setTimeout(function () { c.focus({ preventScroll: true }); }, 400); }
		});

		['billing', 'shipping'].forEach(function (p) {
			$(document.body).on('input change', '#' + p + '_postcode', function () { verificar(p, false); });
			$(document.body).on('blur', '#' + p + '_postcode', function () { verificar(p, true); });
			$(document.body).on('input change blur', '#' + p + '_address_1', function () { conferirRua(p); });
			$(document.body).on('input change', '#' + p + '_number, #' + p + '_address_2, #' + p + '_neighborhood, #' + p + '_first_name, #' + p + '_last_name', balao);
			$(document.body).on('change', '#' + p + '_state', function () {
				var i = est[p];
				if (i && i.status === 'ok' && String(this.value).toUpperCase() !== i.uf) { $(this).val(i.uf).trigger('change'); }
				balao();
			});
			$(document.body).on('change', '#' + p + '_country', function () { verificar(p, true); });
		});
		$(document.body).on('change', '#ship-to-different-address-checkbox', function () { verificar(alvo(), true); balao(); });
		$(document.body).on('updated_checkout', balao);

		$('form.checkout').on('checkout_place_order', function () {
			var p = alvo(), i = est[p];
			if (i && (i.status === 'invalido' || i.status === 'curto')) {
				status(p, 'postcode', 'erro', i.status === 'curto' ? 'O CEP precisa ter 8 números.' : 'Não encontramos esse CEP. Confira o número antes de finalizar.');
				var c = el(p + '_postcode');
				if (c) { c.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
				return false;
			}
			var b = document.querySelector('.lo-cep-balao');
			if (b) { b.classList.remove('chama'); void b.offsetWidth; b.classList.add('chama'); }
			return true;
		});

		verificar('billing', false);
		verificar('shipping', false);
	})();
	</script>
	<?php
}, 35 );
