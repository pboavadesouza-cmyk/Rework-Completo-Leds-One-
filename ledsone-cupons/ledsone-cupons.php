<?php
/**
 * Plugin Name:       LEDS ONE — Cupons
 * Description:       Página com todos os cupons ativos da loja, botão fixo de cupons em todas as páginas e aviso de cupom para quem faz a primeira compra. Fica visível só para administradores até ser publicado em WooCommerce › Cupons da loja.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Paulo Sergio
 * Text Domain:       ledsone-cupons
 *
 * Desenvolvido por Paulo Sergio
 * pboavadesouza@gmail.com
 */

defined( 'ABSPATH' ) || exit;

define( 'LO_CP_VER', '1.0.1' );
define( 'LO_CP_FILE', __FILE__ );
define( 'LO_CP_URL', plugin_dir_url( __FILE__ ) );
define( 'LO_CP_COOKIE', 'lo_cp_cliente' );

function lo_cp_defaults() {
	return array(
		'live'        => '0',
		'botao'       => '1',
		'balao'       => '1',
		'balao_cupom' => 'INTERONE10',
		'balao_texto' => 'Primeira compra? Use o cupom {cupom} e ganhe {desconto} de desconto.',
		'primeira'    => 'INTERONE10',
		'ocultos'     => '',
	);
}

function lo_cp_opts() {
	$saved = get_option( 'lo_cp_opts', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), lo_cp_defaults() );
}

function lo_cp_is_live() {
	return '1' === lo_cp_opts()['live'];
}

function lo_cp_can_see() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return false;
	}
	return lo_cp_is_live() || current_user_can( 'manage_options' );
}

function lo_cp_codes( $text ) {
	$list = preg_split( '/[\s,;]+/', (string) $text );
	$out  = array();
	foreach ( $list as $code ) {
		$code = wc_strtolower( wc_format_coupon_code( $code ) );
		if ( '' !== $code ) {
			$out[] = $code;
		}
	}
	return array_values( array_unique( $out ) );
}

function lo_cp_coupon_is_open( $coupon ) {
	if ( ! $coupon instanceof WC_Coupon || ! $coupon->get_id() || 'publish' !== get_post_status( $coupon->get_id() ) ) {
		return false;
	}
	if ( $coupon->get_email_restrictions() ) {
		return false;
	}
	$expires = $coupon->get_date_expires();
	if ( $expires && time() > $expires->getTimestamp() ) {
		return false;
	}
	$limit = (int) $coupon->get_usage_limit();
	if ( $limit > 0 && (int) $coupon->get_usage_count() >= $limit ) {
		return false;
	}
	return true;
}

function lo_cp_active_coupons( $include_hidden = false ) {
	static $cache = array();
	$key = $include_hidden ? 'all' : 'visible';
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$ids    = get_posts(
		array(
			'post_type'        => 'shop_coupon',
			'post_status'      => 'publish',
			'numberposts'      => 200,
			'fields'           => 'ids',
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => true,
		)
	);
	$hidden = lo_cp_codes( lo_cp_opts()['ocultos'] );
	$out    = array();
	foreach ( $ids as $id ) {
		$coupon = new WC_Coupon( $id );
		if ( ! lo_cp_coupon_is_open( $coupon ) ) {
			continue;
		}
		if ( ! $include_hidden && in_array( wc_strtolower( $coupon->get_code() ), $hidden, true ) ) {
			continue;
		}
		$out[] = $coupon;
	}
	return $cache[ $key ] = $out;
}

function lo_cp_money( $value ) {
	$value    = (float) $value;
	$decimals = ( floor( $value ) == $value ) ? 0 : 2;
	return html_entity_decode( wp_strip_all_tags( wc_price( $value, array( 'decimals' => $decimals ) ) ), ENT_QUOTES, 'UTF-8' );
}

function lo_cp_discount_label( $coupon ) {
	$amount = (float) $coupon->get_amount();
	if ( 'percent' === $coupon->get_discount_type() ) {
		$n = ( floor( $amount ) == $amount ) ? number_format_i18n( $amount ) : number_format_i18n( $amount, 1 );
		return $n . '%';
	}
	if ( $amount <= 0 && $coupon->get_free_shipping() ) {
		return 'Frete grátis';
	}
	return lo_cp_money( $amount );
}

function lo_cp_discount_kind( $coupon ) {
	switch ( $coupon->get_discount_type() ) {
		case 'percent':
			return 'de desconto';
		case 'fixed_product':
			return 'de desconto por produto';
		default:
			return ( (float) $coupon->get_amount() <= 0 && $coupon->get_free_shipping() ) ? 'na entrega' : 'de desconto no pedido';
	}
}

function lo_cp_names( $ids, $taxonomy = '' ) {
	$names = array();
	foreach ( array_slice( (array) $ids, 0, 4 ) as $id ) {
		if ( $taxonomy ) {
			$term = get_term( (int) $id, $taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				$names[] = $term->name;
			}
		} else {
			$product = wc_get_product( (int) $id );
			if ( $product ) {
				$names[] = $product->get_name();
			}
		}
	}
	$rest = count( (array) $ids ) - 4;
	$text = implode( ', ', $names );
	if ( $rest > 0 ) {
		$text .= sprintf( ' e mais %d', $rest );
	}
	return $text;
}

function lo_cp_is_first_purchase_coupon( $coupon ) {
	return in_array( wc_strtolower( $coupon->get_code() ), lo_cp_codes( lo_cp_opts()['primeira'] ), true );
}

function lo_cp_rules( $coupon ) {
	$rules   = array();
	$expires = $coupon->get_date_expires();
	$rules[] = $expires ? 'Válido até ' . wp_date( 'd/m/Y', $expires->getTimestamp() - 1 ) : 'Sem data de validade';
	if ( lo_cp_is_first_purchase_coupon( $coupon ) ) {
		$rules[] = 'Somente na primeira compra';
	}
	$per_user = (int) $coupon->get_usage_limit_per_user();
	if ( 1 === $per_user ) {
		$rules[] = '1 uso por cliente';
	} elseif ( $per_user > 1 ) {
		$rules[] = sprintf( '%d usos por cliente', $per_user );
	}
	if ( (float) $coupon->get_minimum_amount() > 0 ) {
		$rules[] = 'Compra mínima de ' . lo_cp_money( $coupon->get_minimum_amount() );
	}
	if ( (float) $coupon->get_maximum_amount() > 0 ) {
		$rules[] = 'Para compras de até ' . lo_cp_money( $coupon->get_maximum_amount() );
	}
	$products = $coupon->get_product_ids();
	$cats     = $coupon->get_product_categories();
	if ( $products ) {
		$rules[] = 'Vale para: ' . lo_cp_names( $products );
	}
	if ( $cats ) {
		$rules[] = 'Vale para as categorias: ' . lo_cp_names( $cats, 'product_cat' );
	}
	if ( ! $products && ! $cats ) {
		$rules[] = 'Vale para todos os produtos da loja';
	}
	if ( $coupon->get_excluded_product_ids() ) {
		$rules[] = 'Não vale para: ' . lo_cp_names( $coupon->get_excluded_product_ids() );
	}
	if ( $coupon->get_excluded_product_categories() ) {
		$rules[] = 'Não vale para as categorias: ' . lo_cp_names( $coupon->get_excluded_product_categories(), 'product_cat' );
	}
	if ( $coupon->get_exclude_sale_items() ) {
		$rules[] = 'Não vale para produtos em promoção';
	}
	if ( $coupon->get_free_shipping() && (float) $coupon->get_amount() > 0 ) {
		$rules[] = 'Inclui frete grátis';
	}
	if ( $coupon->get_individual_use() ) {
		$rules[] = 'Não pode ser somado a outros cupons';
	}
	return $rules;
}

function lo_cp_apply_url( $code ) {
	return add_query_arg( 'lo_cupom', rawurlencode( $code ), wc_get_cart_url() );
}

function lo_cp_page_id() {
	return (int) get_option( 'lo_cp_page_id', 0 );
}

function lo_cp_page_url() {
	$id = lo_cp_page_id();
	return $id ? get_permalink( $id ) : home_url( '/cupons/' );
}

function lo_cp_sync_page() {
	$status = lo_cp_is_live() ? 'publish' : 'private';
	$id     = lo_cp_page_id();
	$page   = $id ? get_post( $id ) : null;
	if ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) {
		$id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_title'     => 'Cupons',
				'post_name'      => 'cupons',
				'post_status'    => $status,
				'post_content'   => '[ledsone_cupons]',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( 'lo_cp_page_id', (int) $id );
		}
		return;
	}
	if ( $page->post_status !== $status ) {
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => $status,
			)
		);
	}
}

function lo_cp_purge_cache() {
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}
}

register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( 'lo_cp_opts', false ) ) {
			add_option( 'lo_cp_opts', lo_cp_defaults() );
		}
		lo_cp_sync_page();
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		$id = lo_cp_page_id();
		if ( $id && get_post( $id ) ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'private',
				)
			);
		}
		lo_cp_purge_cache();
	}
);

add_filter(
	'private_title_format',
	function ( $format, $post ) {
		return ( $post && (int) $post->ID === lo_cp_page_id() ) ? '%s' : $format;
	},
	10,
	2
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( lo_cp_page_id() && is_page( lo_cp_page_id() ) ) {
			$classes[] = 'lo-cp-page';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! lo_cp_can_see() ) {
			return;
		}
		wp_enqueue_style( 'ledsone-cupons', LO_CP_URL . 'assets/cupons.css', array(), LO_CP_VER );
		wp_enqueue_script( 'ledsone-cupons', LO_CP_URL . 'assets/cupons.js', array(), LO_CP_VER, true );
	},
	30
);

function lo_cp_icon_tag() {
	return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="7.6" cy="7.6" r="1.6" fill="currentColor"/></svg>';
}

function lo_cp_icon_copy() {
	return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="8" y="8" width="12" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>';
}

function lo_cp_icon_cart() {
	return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 4h2.2l2.1 10.2a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 2-1.5L20.5 8H6.1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.4" fill="currentColor"/><circle cx="17" cy="20" r="1.4" fill="currentColor"/></svg>';
}

add_shortcode(
	'ledsone_cupons',
	function () {
		if ( ! lo_cp_can_see() ) {
			return '';
		}
		$coupons = lo_cp_active_coupons();
		ob_start();
		?>
		<section class="lo-cp-wrap" aria-labelledby="lo-cp-title">
			<?php if ( ! lo_cp_is_live() ) : ?>
				<p class="lo-cp-preview">Prévia: só administradores veem esta página, o botão e o aviso de cupons.</p>
			<?php endif; ?>
			<header class="lo-cp-hero">
				<span class="lo-cp-eyebrow"><?php echo lo_cp_icon_tag(); ?> Descontos LEDS ONE</span>
				<h1 id="lo-cp-title">Cupons ativos</h1>
				<p>Copie o código e cole no carrinho ou na finalização da compra. Se preferir, toque em “Usar no carrinho” e o desconto entra sozinho.</p>
			</header>
			<?php if ( ! $coupons ) : ?>
				<div class="lo-cp-empty">
					<h2>Nenhum cupom ativo no momento</h2>
					<p>Volte em breve ou fale com a gente no WhatsApp para conhecer as condições do dia.</p>
					<a class="lo-cp-btn lo-cp-btn-solid" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Ver produtos</a>
				</div>
			<?php else : ?>
				<div class="lo-cp-grid">
					<?php foreach ( $coupons as $coupon ) : ?>
						<?php
						$code  = strtoupper( $coupon->get_code() );
						$desc  = trim( (string) $coupon->get_description() );
						$first = lo_cp_is_first_purchase_coupon( $coupon );
						?>
						<article class="lo-cp-card">
							<div class="lo-cp-value">
								<?php if ( $first ) : ?>
									<span class="lo-cp-badge">Primeira compra</span>
								<?php endif; ?>
								<b><?php echo esc_html( lo_cp_discount_label( $coupon ) ); ?></b>
								<small><?php echo esc_html( lo_cp_discount_kind( $coupon ) ); ?></small>
							</div>
							<div class="lo-cp-body">
								<div class="lo-cp-code-row">
									<span class="lo-cp-code" data-lo-cp-code><?php echo esc_html( $code ); ?></span>
									<button type="button" class="lo-cp-btn lo-cp-btn-ghost" data-lo-cp-copy="<?php echo esc_attr( $code ); ?>"><?php echo lo_cp_icon_copy(); ?><span>Copiar código</span></button>
								</div>
								<?php if ( $desc ) : ?>
									<p class="lo-cp-desc"><?php echo esc_html( $desc ); ?></p>
								<?php endif; ?>
								<ul class="lo-cp-rules">
									<?php foreach ( lo_cp_rules( $coupon ) as $rule ) : ?>
										<li><?php echo esc_html( $rule ); ?></li>
									<?php endforeach; ?>
								</ul>
								<a class="lo-cp-btn lo-cp-btn-solid" href="<?php echo esc_url( lo_cp_apply_url( $code ) ); ?>" rel="nofollow"><?php echo lo_cp_icon_cart(); ?><span>Usar no carrinho</span></a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<p class="lo-cp-foot">Cada cupom segue as regras mostradas no cartão. O desconto é conferido na finalização da compra, junto com o seu CPF ou CNPJ.</p>
		</section>
		<?php
		return ob_get_clean();
	}
);

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['lo_cupom'] ) || ! function_exists( 'WC' ) || ! WC()->cart || ! lo_cp_can_see() ) {
			return;
		}
		$code   = wc_format_coupon_code( wp_unslash( $_GET['lo_cupom'] ) );
		$coupon = new WC_Coupon( $code );
		$target = wc_get_cart_url();
		if ( ! lo_cp_coupon_is_open( $coupon ) ) {
			wc_add_notice( 'Esse cupom não está mais ativo.', 'error' );
		} elseif ( WC()->cart->has_discount( $code ) ) {
			wc_add_notice( sprintf( 'O cupom %s já está no seu carrinho.', strtoupper( $code ) ), 'notice' );
		} elseif ( WC()->cart->is_empty() ) {
			WC()->session->set_customer_session_cookie( true );
			WC()->session->set( 'lo_cp_pendente', $code );
			wc_add_notice( sprintf( 'Cupom %s guardado. Ele entra no carrinho assim que você adicionar um produto.', strtoupper( $code ) ), 'success' );
			$target = wc_get_page_permalink( 'shop' );
		} else {
			WC()->cart->apply_coupon( $code );
		}
		wp_safe_redirect( $target );
		exit;
	},
	5
);

add_action(
	'woocommerce_add_to_cart',
	function () {
		if ( ! WC()->session ) {
			return;
		}
		$code = WC()->session->get( 'lo_cp_pendente' );
		if ( ! $code ) {
			return;
		}
		WC()->session->set( 'lo_cp_pendente', null );
		if ( ! WC()->cart->has_discount( $code ) ) {
			WC()->cart->apply_coupon( $code );
		}
	},
	30
);

function lo_cp_mark_buyer() {
	if ( headers_sent() ) {
		return;
	}
	wc_setcookie( LO_CP_COOKIE, '1', time() + 5 * YEAR_IN_SECONDS, is_ssl(), false );
}
add_action( 'woocommerce_checkout_order_processed', 'lo_cp_mark_buyer' );
add_action( 'woocommerce_store_api_checkout_order_processed', 'lo_cp_mark_buyer' );

add_action(
	'woocommerce_thankyou',
	function () {
		printf(
			'<script>try{document.cookie=%1$s+"=1;path=/;max-age=157680000;SameSite=Lax";localStorage.setItem(%1$s,"1")}catch(e){}</script>',
			wp_json_encode( LO_CP_COOKIE )
		);
	},
	1
);

function lo_cp_user_has_orders( $user_id ) {
	if ( ! $user_id ) {
		return false;
	}
	if ( wc_get_customer_order_count( $user_id ) > 0 ) {
		return true;
	}
	$user = get_userdata( $user_id );
	if ( ! $user || ! $user->user_email ) {
		return false;
	}
	$found = wc_get_orders(
		array(
			'billing_email' => $user->user_email,
			'status'        => array( 'wc-processing', 'wc-completed', 'wc-on-hold' ),
			'limit'         => 1,
			'return'        => 'ids',
		)
	);
	return ! empty( $found );
}

function lo_cp_tip_coupon() {
	$opts = lo_cp_opts();
	if ( '1' !== $opts['balao'] || '' === trim( $opts['balao_cupom'] ) ) {
		return null;
	}
	$coupon = new WC_Coupon( wc_format_coupon_code( $opts['balao_cupom'] ) );
	return lo_cp_coupon_is_open( $coupon ) ? $coupon : null;
}

add_action(
	'wp_footer',
	function () {
		if ( ! lo_cp_can_see() || is_admin() ) {
			return;
		}
		$opts = lo_cp_opts();
		if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
			return;
		}
		$on_page = lo_cp_page_id() && is_page( lo_cp_page_id() );
		$tip     = lo_cp_tip_coupon();
		if ( '1' !== $opts['botao'] && ! $tip ) {
			return;
		}
		$code    = $tip ? strtoupper( $tip->get_code() ) : '';
		$applied = false;
		if ( $tip && function_exists( 'WC' ) && WC()->cart && ( is_cart() || is_checkout() ) ) {
			$applied = WC()->cart->has_discount( $tip->get_code() );
		}
		$cfg = array(
			'buyer'   => is_user_logged_in() && lo_cp_user_has_orders( get_current_user_id() ),
			'applied' => $applied,
			'force'   => current_user_can( 'manage_options' ) && isset( $_GET['lo_cp_balao'] ),
			'cookie'  => LO_CP_COOKIE,
		);
		$text = '';
		if ( $tip ) {
			$text = esc_html( $opts['balao_texto'] );
			$text = str_replace(
				array( '{cupom}', '{desconto}' ),
				array( '<b>' . esc_html( $code ) . '</b>', '<b>' . esc_html( lo_cp_discount_label( $tip ) ) . '</b>' ),
				$text
			);
		}
		?>
		<div class="lo-cp-dock<?php echo '1' === $opts['botao'] ? '' : ' lo-cp-no-fab'; ?>" id="lo-cp-dock" data-cfg="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
			<?php if ( '1' === $opts['botao'] ) : ?>
				<a class="lo-cp-fab" href="<?php echo esc_url( lo_cp_page_url() ); ?>"<?php echo $on_page ? ' aria-current="page"' : ''; ?> aria-label="Ver cupons de desconto">
					<?php echo lo_cp_icon_tag(); ?><span>Cupons</span>
				</a>
			<?php endif; ?>
			<?php if ( $tip && ! $on_page ) : ?>
				<div class="lo-cp-tip" id="lo-cp-tip" role="dialog" aria-label="Cupom de primeira compra" hidden>
					<button type="button" class="lo-cp-tip-x" aria-label="Fechar aviso">&times;</button>
					<p><?php echo wp_kses( $text, array( 'b' => array() ) ); ?></p>
					<div class="lo-cp-tip-actions">
						<button type="button" class="lo-cp-btn lo-cp-btn-solid lo-cp-btn-sm" data-lo-cp-copy="<?php echo esc_attr( $code ); ?>"><?php echo lo_cp_icon_copy(); ?><span>Copiar código</span></button>
						<a href="<?php echo esc_url( lo_cp_page_url() ); ?>">Ver regras</a>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	},
	5
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'woocommerce', 'Cupons da loja', 'Cupons da loja', 'manage_woocommerce', 'ledsone-cupons', 'lo_cp_admin_page' );
	},
	60
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=ledsone-cupons' ) ) . '">Configurações</a>' );
		return $links;
	}
);

add_action(
	'admin_post_lo_cp_save',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Sem permissão.' );
		}
		check_admin_referer( 'lo_cp_save' );
		$in   = wp_unslash( $_POST );
		$old  = lo_cp_opts();
		$opts = array(
			'live'        => ( isset( $in['live'] ) && '1' === $in['live'] ) ? '1' : '0',
			'botao'       => empty( $in['botao'] ) ? '0' : '1',
			'balao'       => empty( $in['balao'] ) ? '0' : '1',
			'balao_cupom' => isset( $in['balao_cupom'] ) ? wc_format_coupon_code( $in['balao_cupom'] ) : '',
			'balao_texto' => isset( $in['balao_texto'] ) ? sanitize_text_field( $in['balao_texto'] ) : '',
			'primeira'    => isset( $in['primeira'] ) ? implode( ', ', array_map( 'strtoupper', lo_cp_codes( $in['primeira'] ) ) ) : '',
			'ocultos'     => isset( $in['ocultos'] ) ? implode( ', ', array_map( 'strtoupper', lo_cp_codes( $in['ocultos'] ) ) ) : '',
		);
		if ( '' === $opts['balao_texto'] ) {
			$opts['balao_texto'] = lo_cp_defaults()['balao_texto'];
		}
		update_option( 'lo_cp_opts', $opts );
		lo_cp_sync_page();
		if ( $opts !== $old ) {
			lo_cp_purge_cache();
		}
		wp_safe_redirect( admin_url( 'admin.php?page=ledsone-cupons&salvo=1' ) );
		exit;
	}
);

function lo_cp_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	lo_cp_sync_page();
	$opts    = lo_cp_opts();
	$all     = lo_cp_active_coupons( true );
	$visible = array_map(
		function ( $c ) {
			return $c->get_id();
		},
		lo_cp_active_coupons()
	);
	?>
	<div class="wrap">
		<h1>Cupons da loja</h1>
		<?php if ( isset( $_GET['salvo'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p>Configurações salvas.</p></div>
		<?php endif; ?>
		<p>Página dos cupons: <a href="<?php echo esc_url( lo_cp_page_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( lo_cp_page_url() ); ?></a></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="lo_cp_save">
			<?php wp_nonce_field( 'lo_cp_save' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Quem vê</th>
					<td>
						<label><input type="radio" name="live" value="0" <?php checked( '0', $opts['live'] ); ?>> Só administradores (prévia)</label><br>
						<label><input type="radio" name="live" value="1" <?php checked( '1', $opts['live'] ); ?>> Todos os clientes</label>
						<p class="description">Na prévia, a página fica privada e o botão e o aviso aparecem só para administradores.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Botão “Cupons”</th>
					<td><label><input type="checkbox" name="botao" value="1" <?php checked( '1', $opts['botao'] ); ?>> Mostrar o botão fixo em todas as páginas</label></td>
				</tr>
				<tr>
					<th scope="row">Aviso de primeira compra</th>
					<td>
						<label><input type="checkbox" name="balao" value="1" <?php checked( '1', $opts['balao'] ); ?>> Mostrar o balão para quem ainda não comprou</label>
						<p class="description">Para ver o balão mesmo já tendo comprado, abra qualquer página com <code>?lo_cp_balao=1</code> no fim do endereço.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lo-cp-balao-cupom">Cupom do aviso</label></th>
					<td>
						<select id="lo-cp-balao-cupom" name="balao_cupom">
							<?php foreach ( $all as $coupon ) : ?>
								<option value="<?php echo esc_attr( strtoupper( $coupon->get_code() ) ); ?>" <?php selected( wc_strtolower( $opts['balao_cupom'] ), wc_strtolower( $coupon->get_code() ) ); ?>><?php echo esc_html( strtoupper( $coupon->get_code() ) . ' — ' . lo_cp_discount_label( $coupon ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lo-cp-balao-texto">Texto do aviso</label></th>
					<td>
						<input id="lo-cp-balao-texto" class="large-text" type="text" name="balao_texto" value="<?php echo esc_attr( $opts['balao_texto'] ); ?>">
						<p class="description"><code>{cupom}</code> vira o código e <code>{desconto}</code> vira o valor do desconto.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lo-cp-primeira">Cupons de primeira compra</label></th>
					<td>
						<input id="lo-cp-primeira" class="regular-text" type="text" name="primeira" value="<?php echo esc_attr( $opts['primeira'] ); ?>">
						<p class="description">Recebem o selo “Primeira compra” na página. Separe por vírgula.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lo-cp-ocultos">Esconder da página</label></th>
					<td>
						<input id="lo-cp-ocultos" class="regular-text" type="text" name="ocultos" value="<?php echo esc_attr( $opts['ocultos'] ); ?>">
						<p class="description">Cupons ativos que não devem aparecer na página. Separe por vírgula. Cupons presos a um e-mail e cupons vencidos ou esgotados já ficam de fora sozinhos.</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Salvar' ); ?>
		</form>
		<h2>Cupons ativos agora</h2>
		<table class="widefat striped" style="max-width:760px">
			<thead><tr><th>Código</th><th>Desconto</th><th>Validade</th><th>Na página</th></tr></thead>
			<tbody>
				<?php if ( ! $all ) : ?>
					<tr><td colspan="4">Nenhum cupom ativo.</td></tr>
				<?php endif; ?>
				<?php foreach ( $all as $coupon ) : ?>
					<?php $exp = $coupon->get_date_expires(); ?>
					<tr>
						<td><strong><?php echo esc_html( strtoupper( $coupon->get_code() ) ); ?></strong></td>
						<td><?php echo esc_html( lo_cp_discount_label( $coupon ) ); ?></td>
						<td><?php echo esc_html( $exp ? wp_date( 'd/m/Y', $exp->getTimestamp() - 1 ) : 'Sem validade' ); ?></td>
						<td><?php echo in_array( $coupon->get_id(), $visible, true ) ? 'Sim' : 'Escondido'; ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
