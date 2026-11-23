<?php
/**
 * Desenvolvido por Paulo Sergio
 * pboavadesouza@gmail.com
 */

defined( 'ABSPATH' ) || exit;

function lo_rd_active() {
	static $active = null;
	if ( null !== $active ) {
		return $active;
	}
	if ( ( is_admin() && ! wp_doing_ajax() ) || ! class_exists( 'WooCommerce' ) ) {
		return $active = false;
	}
	if ( ! did_action( 'init' ) ) {
		return false;
	}
	$is_admin_user = current_user_can( 'manage_options' );
	if ( $is_admin_user && isset( $_GET['lo_preview'] ) && '0' === $_GET['lo_preview'] ) {
		return $active = false;
	}
	if ( '1' === get_option( 'lo_rd_live', '0' ) ) {
		return $active = true;
	}
	return $active = $is_admin_user;
}

function lo_rd_img( $name ) {
	$media = array( 'logo' => 7923, 'logo-light' => 7924, 'cat-fontes' => 7925, 'banner-fonte' => 7928, 'hero-fontes' => 7938, 'hero-fitas' => 7943, 'hero-neon' => 7942 );
	if ( isset( $media[ $name ] ) ) {
		$media_url = wp_get_attachment_url( $media[ $name ] );
		if ( $media_url ) {
			return esc_url( $media_url );
		}
	}
	if ( in_array( $name, array( 'cat-fontes', 'banner-fonte' ), true ) ) {
		$url = lo_rd_product_image_url( 'fonte-blindada-12v-300w-220v', 6901 );
		if ( $url ) {
			return esc_url( $url );
		}
	}
	return esc_url( LO_RD_URL . 'assets/img/' . $name . '.webp?v=' . LO_RD_VER );
}

function lo_rd_product_image_url( $slug, $fallback_id = 0 ) {
	static $cache = array();
	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}
	$post = get_page_by_path( $slug, OBJECT, 'product' );
	$id   = $post ? (int) $post->ID : (int) $fallback_id;
	$prod = ( $id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $id ) : null;
	$url  = ( $prod && $prod->get_image_id() ) ? wp_get_attachment_image_url( $prod->get_image_id(), 'woocommerce_single' ) : '';
	return $cache[ $slug ] = $url ? $url : '';
}

function lo_rd_icon( $name, $class = '' ) {
	return '<svg aria-hidden="true"' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '><use href="#lo-i-' . esc_attr( $name ) . '"/></svg>';
}

function lo_rd_wa_url( $text = '' ) {
	$url = 'https://wa.me/' . LO_RD_WA;
	if ( $text ) {
		$url .= '?text=' . rawurlencode( $text );
	}
	return esc_url( $url );
}

function lo_rd_is_quote( $product ) {
	return $product instanceof WC_Product && '' === (string) $product->get_price();
}

function lo_rd_quote_url( WC_Product $product ) {
	return lo_rd_wa_url( sprintf( 'Olá! Quero um orçamento do produto "%s".', $product->get_name() ) );
}

function lo_rd_main_categories() {
	return array(
		array( 'slug' => 'modulos-de-led', 'label' => 'Módulos de LED', 'icon' => 'module', 'desc' => 'Comunicação que se destaca', 'img' => 'cat-modulos', 'filter' => 'Módulos' ),
		array( 'slug' => 'fita-de-led', 'label' => 'Fitas de LED', 'icon' => 'strip', 'desc' => 'Luz em cada detalhe', 'img' => 'cat-fitas', 'filter' => 'Fitas' ),
		array( 'slug' => 'fontes', 'label' => 'Fontes', 'icon' => 'power', 'desc' => 'Energia para grandes ideias', 'img' => 'cat-fontes', 'filter' => 'Fontes' ),
		array( 'slug' => 'mangueiras-led', 'label' => 'Neon LED', 'icon' => 'neon', 'desc' => 'Sua criatividade em forma de luz', 'img' => 'cat-neon', 'filter' => 'Neon' ),
	);
}

function lo_rd_extra_categories() {
	return array(
		array( 'slug' => 'interone', 'label' => 'Linha INTERONE', 'icon' => 'chip' ),
		array( 'slug' => 'ferramenta', 'label' => 'Ferramentas', 'icon' => 'tool' ),
		array( 'slug' => 'borda-de-aluminio', 'label' => 'Bordas de alumínio', 'icon' => 'border' ),
		array( 'slug' => 'isolantes', 'label' => 'Isolantes', 'icon' => 'tape' ),
		array( 'slug' => 'decoracoes-em-led', 'label' => 'Decorações em LED', 'icon' => 'sparkle' ),
	);
}

function lo_rd_term_visual( $term ) {
	$slugs = array( $term->slug );
	foreach ( get_ancestors( $term->term_id, 'product_cat' ) as $anc_id ) {
		$anc = get_term( $anc_id, 'product_cat' );
		if ( $anc && ! is_wp_error( $anc ) ) {
			$slugs[] = $anc->slug;
		}
	}
	$hay = strtolower( remove_accents( implode( ' ', $slugs ) . ' ' . $term->name ) );
	$images = array(
		'interone'  => array( 'z3u-160', 'chip' ),
		'fonte'     => array( 'cat-fontes', 'power' ),
		'mangueira' => array( 'cat-neon', 'neon' ),
		'neon'      => array( 'cat-neon', 'neon' ),
		'fita-de'   => array( 'cat-fitas', 'strip' ),
		'fita de'   => array( 'cat-fitas', 'strip' ),
		'modulo'    => array( 'cat-modulos', 'module' ),
	);
	if ( false !== strpos( $hay, 'chaveada' ) ) {
		return array( 'img' => '', 'icon' => 'power' );
	}
	foreach ( $images as $key => $visual ) {
		if ( false !== strpos( $hay, $key ) ) {
			return array( 'img' => $visual[0], 'icon' => $visual[1] );
		}
	}
	$icons = array(
		'ferramenta' => 'tool',
		'alicate'    => 'tool',
		'borda'      => 'border',
		'isolante'   => 'tape',
		'decorac'    => 'sparkle',
		'natal'      => 'sparkle',
	);
	foreach ( $icons as $key => $icon ) {
		if ( false !== strpos( $hay, $key ) ) {
			return array( 'img' => '', 'icon' => $icon );
		}
	}
	return array( 'img' => '', 'icon' => 'bolt' );
}

function lo_rd_cat_link( $slug ) {
	$link = get_term_link( $slug, 'product_cat' );
	return is_wp_error( $link ) ? '' : $link;
}

function lo_rd_shop_link( $offers = false ) {
	$url = wc_get_page_permalink( 'shop' );
	return $offers ? add_query_arg( 'ofertas', '1', $url ) : $url;
}

function lo_rd_is_offers() {
	return isset( $_GET['ofertas'] ) && '1' === $_GET['ofertas'];
}

function lo_rd_svg_defs() {
	?>
	<svg class="lo-svg-defs" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><defs>
		<symbol id="lo-i-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
		<symbol id="lo-i-search" viewBox="0 0 24 24"><path d="M16 16l5 5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0"/></symbol>
		<symbol id="lo-i-heart" viewBox="0 0 24 24"><path d="M20 4c-3-2-6 0-8 2-2-2-5-4-8-2-5 4 0 10 8 16 8-6 13-12 8-16Z"/></symbol>
		<symbol id="lo-i-bag" viewBox="0 0 24 24"><path d="M5 7h14l1 14H4L5 7Zm3 1V6a4 4 0 0 1 8 0v2"/></symbol>
		<symbol id="lo-i-user" viewBox="0 0 24 24"><path d="M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21c1-4 4-6 8-6s7 2 8 6"/></symbol>
		<symbol id="lo-i-close" viewBox="0 0 24 24"><path d="m6 6 12 12M6 18 18 6"/></symbol>
		<symbol id="lo-i-truck" viewBox="0 0 24 24"><path d="M2 5h12v13H2V5Zm12 5h5l3 4v4h-8M8 19a2 2 0 1 1-4 0 2 2 0 0 1 4 0m12 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0"/></symbol>
		<symbol id="lo-i-shield" viewBox="0 0 24 24"><path d="m12 2 9 4v6c0 5-5 8-9 10-4-2-9-5-9-10V6l9-4Zm-4 10 3 3 5-6"/></symbol>
		<symbol id="lo-i-bolt" viewBox="0 0 24 24"><path d="m14 2-10 12h7l-1 8L21 9h-8l1-7Z"/></symbol>
		<symbol id="lo-i-wa" viewBox="0 0 24 24"><path d="M20.5 3.5A11 11 0 0 0 3 16.5L1.5 22l5.6-1.5A11 11 0 0 0 20.5 3.5ZM8 6c-2 1-2 4 1 7s6 4 8 1l-3-2-1 1c-2-1-3-2-3-3l1-1-2-3H8Z"/></symbol>
		<symbol id="lo-i-module" viewBox="0 0 24 24"><path d="M1 12h3m16 0h3M6 8h12a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2ZM8 12a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm5.5 0a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm5.5 0a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/></symbol>
		<symbol id="lo-i-strip" viewBox="0 0 24 24"><path d="M19 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-5 0a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM11 5v1m0 8v1m-5-5h1m8 0h1M19 10v8a3 3 0 0 1-3 3h-3m-3 0H7m-3 0H2"/></symbol>
		<symbol id="lo-i-power" viewBox="0 0 24 24"><path d="M5 3h14v18H5V3Zm3 3h2m4 0h2M8 9h2m4 0h2M8 12h2m4 0h2M5 16h14M8 18v1m4-1v1m4-1v1"/></symbol>
		<symbol id="lo-i-neon" viewBox="0 0 24 24"><path d="M3 5h12a5 5 0 0 1 0 10H9a2 2 0 0 0 0 4h11M3 8h12a2 2 0 0 1 0 4H9a5 5 0 0 0 0 10h11M3 4v5m17 9v5"/></symbol>
		<symbol id="lo-i-chip" viewBox="0 0 24 24"><path d="M6 6h12v12H6V6Zm3 3h6v6H9V9ZM9 2v4m6-4v4M9 18v4m6-4v4M2 9h4m-4 6h4M18 9h4m-4 6h4"/></symbol>
		<symbol id="lo-i-grid" viewBox="0 0 24 24"><path d="M3 3h7v7H3V3Zm11 0h7v7h-7V3ZM3 14h7v7H3v-7Zm11 0h7v7h-7v-7"/></symbol>
		<symbol id="lo-i-mail" viewBox="0 0 24 24"><path d="M3 6h18v12H3V6Zm0 1 9 6 9-6"/></symbol>
		<symbol id="lo-i-pin" viewBox="0 0 24 24"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Zm0-9a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/></symbol>
		<symbol id="lo-i-clock" viewBox="0 0 24 24"><path d="M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Zm0-15v5l3 3"/></symbol>
		<symbol id="lo-i-chat" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4V5Zm4 5h8m-8 3h5"/></symbol>
		<symbol id="lo-i-lock" viewBox="0 0 24 24"><path d="M6 11h12v10H6V11Zm3 0V8a3 3 0 0 1 6 0v3"/></symbol>
		<symbol id="lo-i-card" viewBox="0 0 24 24"><path d="M3 6h18v12H3V6Zm0 4h18M7 15h4"/></symbol>
		<symbol id="lo-i-tool" viewBox="0 0 24 24"><path d="M8.5 3 11 9.5M15.5 3 13 9.5M14 11.5a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM10.8 13.2 7 21m6.2-7.8L17 21"/></symbol>
		<symbol id="lo-i-border" viewBox="0 0 24 24"><path d="M3 6h4v11h10V6h4M3 6v13h18V6"/></symbol>
		<symbol id="lo-i-tape" viewBox="0 0 24 24"><path d="M12 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14Zm0 4.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5ZM12 18h9v-3"/></symbol>
		<symbol id="lo-i-swap" viewBox="0 0 24 24"><path d="M4 8h14l-4-4M20 16H6l4 4"/></symbol>
		<symbol id="lo-i-check" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></symbol>
		<symbol id="lo-i-sparkle" viewBox="0 0 24 24"><path d="M10 3l1.8 4.7 4.7 1.8-4.7 1.8L10 16l-1.8-4.7-4.7-1.8 4.7-1.8L10 3ZM18 14l.9 2.1 2.1.9-2.1.9L18 20l-.9-2.1L15 17l2.1-.9L18 14Z"/></symbol>
	</defs></svg>
	<?php
}

function lo_rd_product_kicker( WC_Product $product ) {
	$slugs = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
	$slugs = is_wp_error( $slugs ) ? array() : $slugs;
	$map   = array(
		'modulos-de-led'    => 'MÓDULO DE LED',
		'mangueiras-led'    => 'NEON LED',
		'fita-de-led'       => 'FITA DE LED',
		'fonte-blindada'    => 'FONTE BLINDADA',
		'fonte-chaveada'    => 'FONTE CHAVEADA',
		'fontes'            => 'FONTE',
		'ferramenta'        => 'FERRAMENTA',
		'borda-de-aluminio' => 'LETRA CAIXA',
		'isolantes'         => 'ACESSÓRIO',
	);
	foreach ( $map as $slug => $label ) {
		if ( in_array( $slug, $slugs, true ) ) {
			return $label . ( in_array( 'interone', $slugs, true ) ? ' · INTERONE' : '' );
		}
	}
	return 'LEDS ONE';
}

function lo_rd_product_filters( WC_Product $product ) {
	$slugs   = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
	$slugs   = is_wp_error( $slugs ) ? array() : $slugs;
	$filters = array();
	foreach ( lo_rd_main_categories() as $cat ) {
		if ( in_array( $cat['slug'], $slugs, true ) ) {
			$filters[] = $cat['filter'];
		}
	}
	if ( in_array( 'fonte-blindada', $slugs, true ) || in_array( 'fonte-chaveada', $slugs, true ) ) {
		$filters[] = 'Fontes';
	}
	if ( in_array( 'interone', $slugs, true ) ) {
		$filters[] = 'INTERONE';
	}
	if ( $product->is_on_sale() ) {
		$filters[] = 'Ofertas';
	}
	return array_unique( $filters );
}

function lo_rd_price_block( WC_Product $product ) {
	$out = '<div class="lo-pricing">';
	if ( lo_rd_is_quote( $product ) ) {
		return $out . '<span class="lo-price-prefix">&nbsp;</span><span class="lo-price lo-price-quote">Sob orçamento</span></div>';
	}
	if ( $product->is_type( 'variable' ) ) {
		$min     = (float) $product->get_variation_price( 'min', true );
		$min_reg = (float) $product->get_variation_regular_price( 'min', true );
		if ( $product->is_on_sale() && $min_reg > $min ) {
			$out .= '<span class="lo-old-price">' . wp_kses_post( wc_price( $min_reg ) ) . '</span>';
		} else {
			$out .= '<span class="lo-price-prefix">A partir de</span>';
		}
		$out .= '<span class="lo-price">' . wp_kses_post( wc_price( $min ) ) . '</span>';
	} else {
		$price   = (float) wc_get_price_to_display( $product );
		$regular = (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) );
		if ( $product->is_on_sale() && $regular > $price ) {
			$out .= '<span class="lo-old-price">' . wp_kses_post( wc_price( $regular ) ) . '</span>';
		} else {
			$out .= '<span class="lo-price-prefix">&nbsp;</span>';
		}
		$out .= '<span class="lo-price">' . ( '' === $product->get_price() ? 'Consultar' : wp_kses_post( wc_price( $price ) ) ) . '</span>';
	}
	return $out . '</div>';
}

function lo_rd_discount_percent( WC_Product $product ) {
	if ( ! $product->is_on_sale() ) {
		return 0;
	}
	if ( $product->is_type( 'variable' ) ) {
		$reg  = (float) $product->get_variation_regular_price( 'min', true );
		$sale = (float) $product->get_variation_price( 'min', true );
	} else {
		$reg  = (float) $product->get_regular_price();
		$sale = (float) $product->get_price();
	}
	return ( $reg > 0 && $sale < $reg ) ? (int) round( ( 1 - $sale / $reg ) * 100 ) : 0;
}

function lo_rd_product_card( WC_Product $product, $index = 0 ) {
	$id        = $product->get_id();
	$name      = $product->get_name();
	$link      = $product->get_permalink();
	$in_stock  = $product->is_in_stock();
	$discount  = lo_rd_discount_percent( $product );
	$filters   = lo_rd_product_filters( $product );
	$is_inter  = in_array( 'INTERONE', $filters, true );
	$price_num = $product->is_type( 'variable' ) ? (float) $product->get_variation_price( 'min', true ) : (float) wc_get_price_to_display( $product );
	$image     = $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'lo-product-image', 'loading' => 'lazy', 'alt' => $name ) );

	$badge = '';
	if ( ! $in_stock ) {
		$badge = '<span class="lo-sale-badge lo-out">Sem estoque no momento</span>';
	} elseif ( $discount ) {
		$badge = '<span class="lo-sale-badge">−' . (int) $discount . '%</span>';
	} elseif ( $is_inter ) {
		$badge = '<span class="lo-sale-badge lo-exclusive">INTERONE ORIGINAL</span>';
	}

	$spec = '';
	if ( $product->is_type( 'variable' ) ) {
		$attrs = array();
		foreach ( $product->get_variation_attributes() as $attr => $values ) {
			$attrs[] = wc_attribute_label( $attr, $product );
		}
		$spec = $attrs ? 'Escolha: ' . implode( ' e ', array_map( function_exists( 'mb_strtolower' ) ? 'mb_strtolower' : 'strtolower', $attrs ) ) : 'Várias opções';
	}

	if ( lo_rd_is_quote( $product ) ) {
		$action = sprintf(
			'<a class="lo-buy-button lo-quote-button" href="%1$s" target="_blank" rel="noopener" aria-label="%2$s">%3$s <span class="lo-buy-label">Solicitar orçamento</span><span class="lo-buy-short">Orçamento</span></a>',
			lo_rd_quote_url( $product ),
			esc_attr( sprintf( 'Solicitar orçamento de “%s” pelo WhatsApp', $name ) ),
			lo_rd_icon( 'wa' )
		);
	} elseif ( ! $in_stock ) {
		$action = '<a class="lo-buy-button lo-buy-disabled" href="' . esc_url( $link ) . '">Ver produto ' . lo_rd_icon( 'arrow' ) . '</a>';
	} elseif ( $product->is_type( 'simple' ) && $product->is_purchasable() ) {
		$action = sprintf(
			'<a href="%1$s" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" class="lo-buy-button button add_to_cart_button ajax_add_to_cart product_type_simple" aria-label="%4$s" rel="nofollow">%5$s <span class="lo-buy-label">Adicionar ao carrinho</span><span class="lo-buy-short">Comprar</span></a>',
			esc_url( $product->add_to_cart_url() ),
			$id,
			esc_attr( $product->get_sku() ),
			esc_attr( sprintf( 'Adicionar “%s” ao carrinho', $name ) ),
			lo_rd_icon( 'bag' )
		);
	} else {
		$action = '<a class="lo-buy-button" href="' . esc_url( $link ) . '"><span class="lo-buy-label">Escolher opções</span><span class="lo-buy-short">Ver opções</span> ' . lo_rd_icon( 'arrow' ) . '</a>';
	}

	ob_start();
	?>
	<article class="lo-scope lo-product<?php echo $in_stock ? '' : ' lo-is-out'; ?>" style="--index:<?php echo (int) ( $index % 12 ); ?>"
		data-filters="<?php echo esc_attr( implode( '|', $filters ) ); ?>"
		data-price="<?php echo esc_attr( $price_num ); ?>"
		data-discount="<?php echo (int) $discount; ?>"
		data-order="<?php echo (int) $index; ?>">
		<div class="lo-product-top">
			<?php echo $badge . ( lo_rd_bonus_tem( $id ) ? lo_rd_bonus_selo() : '' ); ?>
			<a href="<?php echo esc_url( $link ); ?>" class="lo-product-media" tabindex="-1" aria-hidden="true"><?php echo wp_kses_post( $image ); ?></a>
		</div>
		<div class="lo-product-content">
			<span class="lo-product-kicker"><?php echo esc_html( lo_rd_product_kicker( $product ) ); ?></span>
			<h3><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $name ); ?></a></h3>
			<p class="lo-product-spec"><?php echo esc_html( $spec ); ?></p>
			<?php echo lo_rd_price_block( $product ); ?>
			<div class="lo-product-actions"><?php echo $action; ?></div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

function lo_rd_cart_count() {
	return ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

function lo_rd_cart_total_html() {
	return ( function_exists( 'WC' ) && WC()->cart ) ? wp_kses_post( WC()->cart->get_cart_subtotal() ) : '';
}

function lo_rd_wishlist_url() {
	$page_id = (int) get_option( 'wcboost_wishlist_page_id' );
	return $page_id ? get_permalink( $page_id ) : '';
}

function lo_rd_bonus() {
	static $bonus = null;
	if ( null !== $bonus ) {
		return $bonus;
	}
	$bonus = array( 'on' => false, 'ids' => array(), 'f1q' => 800, 'f1v' => 200, 'f2q' => 1600, 'f2v' => 500 );
	if ( ! class_exists( 'LedsOne_Bonus_BF' ) || ! is_callable( array( 'LedsOne_Bonus_BF', 'settings' ) ) ) {
		return $bonus;
	}
	$s = LedsOne_Bonus_BF::settings();
	if ( 'yes' !== ( isset( $s['ativo'] ) ? $s['ativo'] : '' ) ) {
		return $bonus;
	}
	$ids = array_values( array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) ( isset( $s['produtos'] ) ? $s['produtos'] : '' ) ) ) ) );
	if ( ! $ids ) {
		$ids = get_transient( 'lo_rd_bonus_ids' );
		if ( ! is_array( $ids ) ) {
			$ids = array();
			foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 's' => 'chocolate', 'fields' => 'ids', 'numberposts' => 50, 'suppress_filters' => true ) ) as $pid ) {
				if ( false !== stripos( get_the_title( $pid ), 'chocolate' ) ) {
					$ids[] = (int) $pid;
				}
			}
			set_transient( 'lo_rd_bonus_ids', $ids, HOUR_IN_SECONDS );
		}
	}
	sort( $ids );
	$bonus = array(
		'on'  => (bool) $ids,
		'ids' => array_values( array_unique( array_map( 'intval', $ids ) ) ),
		'f1q' => (int) $s['faixa1_qtd'],
		'f1v' => (float) $s['faixa1_valor'],
		'f2q' => (int) $s['faixa2_qtd'],
		'f2v' => (float) $s['faixa2_valor'],
	);
	return $bonus;
}

function lo_rd_bonus_tem( $product_id ) {
	$bonus = lo_rd_bonus();
	return $bonus['on'] && in_array( (int) $product_id, $bonus['ids'], true );
}

function lo_rd_bonus_topo( $product ) {
	return $product instanceof WC_Product && $product->is_in_stock() && lo_rd_bonus_tem( $product->get_id() );
}

function lo_rd_bonus_valor( $valor ) {
	return 'R$ ' . number_format( (float) $valor, 0, ',', '.' );
}

function lo_rd_bonus_qtd( $qtd ) {
	return number_format( (int) $qtd, 0, ',', '.' );
}

function lo_rd_bonus_selo() {
	$bonus = lo_rd_bonus();
	return '<span class="lo-bonus-selo" title="' . esc_attr( sprintf( '%s un. = %s · %s un. = %s em bônus', lo_rd_bonus_qtd( $bonus['f1q'] ), lo_rd_bonus_valor( $bonus['f1v'] ), lo_rd_bonus_qtd( $bonus['f2q'] ), lo_rd_bonus_valor( $bonus['f2v'] ) ) ) . '"><i aria-hidden="true">🎁</i> Ganhe até <b>' . esc_html( lo_rd_bonus_valor( $bonus['f2v'] ) ) . '</b></span>';
}
