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
