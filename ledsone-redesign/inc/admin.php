<?php
/**
 * Desenvolvido por Paulo Sergio
 * pboavadesouza@gmail.com
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page( 'Novo visual LEDS ONE', 'Novo visual LEDS ONE', 'manage_options', 'lo-redesign', 'lo_rd_admin_page' );
} );

add_action( 'admin_post_lo_rd_toggle', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sem permissão.', 'ledsone-redesign' ), 403 );
	}
	check_admin_referer( 'lo_rd_toggle' );
	$chaves = array( 'site' => 'lo_rd_live', 'pdp' => 'lo_rd_pdp_live', 'frete' => 'lo_rd_frete_live', 'natal' => 'lo_rd_natal_live', 'ajustes' => 'lo_rd_aj_live', 'cep' => 'lo_rd_cep_live' );
	$target = isset( $_POST['lo_rd_target'] ) ? sanitize_key( wp_unslash( $_POST['lo_rd_target'] ) ) : 'site';
	$target = isset( $chaves[ $target ] ) ? $target : 'site';
	$key    = $chaves[ $target ];
	$live   = ( isset( $_POST['lo_rd_live'] ) && '1' === $_POST['lo_rd_live'] ) ? '1' : '0';
	update_option( $key, $live, true );
	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'options-general.php?page=lo-redesign&updated=' . $target ) );
	exit;
} );

function lo_rd_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$live     = '1' === get_option( 'lo_rd_live', '0' );
	$pdp_live = '1' === get_option( 'lo_rd_pdp_live', '0' );
	$frete_live = '1' === get_option( 'lo_rd_frete_live', '0' );
	$natal_live = '1' === get_option( 'lo_rd_natal_live', '0' );
	$aj_live    = '1' === get_option( 'lo_rd_aj_live', '0' );
	$cep_live   = '1' === get_option( 'lo_rd_cep_live', '0' );
	?>
	<div class="wrap">
		<h1>Novo visual LEDS ONE</h1>
		<?php if ( isset( $_GET['updated'] ) ) : $alvo = sanitize_key( wp_unslash( $_GET['updated'] ) ); $nomes = array( 'site' => array( 'Novo visual: ', $live ), 'pdp' => array( 'Atualização da página de produto e dos textos: ', $pdp_live ), 'frete' => array( 'Barra de frete grátis e explicação da retirada: ', $frete_live ), 'natal' => array( 'Versão de Natal e Black Friday: ', $natal_live ), 'ajustes' => array( 'Ajustes do roteiro: ', $aj_live ), 'cep' => array( 'Verificação de CEP no finalizar pedido: ', $cep_live ) ); $n = isset( $nomes[ $alvo ] ) ? $nomes[ $alvo ] : $nomes['site']; ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $n[0] . ( $n[1] ? 'publicado para todos os visitantes.' : 'voltou para o modo prévia (só administradores veem).' ) ); ?></p></div>
		<?php endif; ?>
		<p><strong>Situação:</strong> <?php echo $live ? '🟢 Publicado — todos os visitantes veem o novo visual.' : '🟡 Prévia — só administradores logados veem o novo visual. Clientes veem o site atual.'; ?></p>
		<p>Este plugin só muda a aparência. Produtos, estoque, carrinho, checkout, pagamentos, frete, cupons e pedidos continuam com o WooCommerce, sem alteração.</p>
		<p>Para ver o site antigo enquanto estiver logado, adicione <code>?lo_preview=0</code> ao endereço. Para desfazer tudo de vez, basta desativar este plugin.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lo_rd_toggle' ); ?>
			<input type="hidden" name="action" value="lo_rd_toggle">
			<input type="hidden" name="lo_rd_live" value="<?php echo $live ? '0' : '1'; ?>">
			<?php submit_button( $live ? 'Voltar para prévia (só administradores)' : 'Publicar para todos os visitantes', $live ? 'secondary' : 'primary' ); ?>
		</form>
		<hr>
		<h2>Atualização: página de produto e textos mais legíveis</h2>
		<p><strong>Situação:</strong> <?php echo $pdp_live ? '🟢 Publicada — todos os visitantes veem a página de produto nova e os textos maiores e mais escuros.' : '🟡 Prévia — só administradores logados veem a página de produto nova e os textos maiores e mais escuros.'; ?></p>
		<p>Para comparar com a versão anterior, adicione <code>?lo_pdp=0</code> ao endereço de qualquer página.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lo_rd_toggle' ); ?>
			<input type="hidden" name="action" value="lo_rd_toggle">
			<input type="hidden" name="lo_rd_target" value="pdp">
			<input type="hidden" name="lo_rd_live" value="<?php echo $pdp_live ? '0' : '1'; ?>">
			<?php submit_button( $pdp_live ? 'Voltar esta atualização para prévia' : 'Publicar esta atualização para todos', $pdp_live ? 'secondary' : 'primary', 'submit-pdp' ); ?>
		</form>
		<hr>
		<h2>Atualização: barra de frete grátis e explicação da retirada</h2>
		<p><strong>Situação:</strong> <?php echo $frete_live ? '🟢 Publicada — todos os visitantes veem a barra de frete grátis e o balão da retirada.' : '🟡 Prévia — só administradores logados veem a barra de frete grátis e o balão da retirada.'; ?></p>
		<p>No carrinho e no finalizar pedido: barra de progresso até o frete grátis, confete quando o valor é atingido, frete grátis selecionado automaticamente nesse momento e um balão explicando a opção de retirada no local.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lo_rd_toggle' ); ?>
			<input type="hidden" name="action" value="lo_rd_toggle">
			<input type="hidden" name="lo_rd_target" value="frete">
			<input type="hidden" name="lo_rd_live" value="<?php echo $frete_live ? '0' : '1'; ?>">
			<?php submit_button( $frete_live ? 'Voltar esta atualização para prévia' : 'Publicar esta atualização para todos', $frete_live ? 'secondary' : 'primary', 'submit-frete' ); ?>
		</form>
		<hr>
		<h2>Versão de Natal e Black Friday</h2>
		<p><strong>Situação:</strong> <?php echo $natal_live ? '🟢 Ligada — todos os visitantes veem a versão de Natal e Black Friday.' : '⚪ Desligada — o site aparece no visual normal.'; ?></p>
		<p>Paleta de Natal, luzinhas, neve, boneco de neve no WhatsApp, barra de categorias preta com neve, botão Black Friday pulsando e selo de desconto pulsando em todos os produtos com desconto. Na página inicial também entram a faixa e o banner da Black Friday com a contagem até 27/11.</p>
		<p>Para comparar com o visual normal enquanto estiver logado, adicione <code>?lo_natal=0</code> ao endereço.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lo_rd_toggle' ); ?>
			<input type="hidden" name="action" value="lo_rd_toggle">
			<input type="hidden" name="lo_rd_target" value="natal">
			<input type="hidden" name="lo_rd_live" value="<?php echo $natal_live ? '0' : '1'; ?>">
			<?php submit_button( $natal_live ? 'Desligar a versão de Natal e Black Friday' : 'Ligar a versão de Natal e Black Friday para todos', $natal_live ? 'secondary' : 'primary', 'submit-natal' ); ?>
		</form>
		<hr>
		<h2>Ajustes do roteiro (crítica do site)</h2>
		<p><strong>Situação:</strong> <?php echo $aj_live ? '🟢 Publicada — todos os visitantes veem os ajustes. A compra não exige login.' : '🟡 Prévia — só administradores logados veem os ajustes. Clientes continuam comprando como antes.'; ?></p>
		<p>Inclui: carrossel da página inicial com altura fixa e pontos maiores para tocar, banner da Black Friday sem a espera de 2,5 s, efeitos mais leves no celular, aviso para escolher a tonalidade, botão de comparar removido, textos do finalizar pedido em português, lista de desejos ajustada, botão do WhatsApp menor no celular, logo maior no topo fixo e assinatura no rodapé.</p>
		<p><strong>Testar como cliente (janela anônima):</strong> abra <code><?php echo esc_html( add_query_arg( 'lo_teste', lo_rd_aj_chave(), home_url( '/' ) ) ); ?></code> — esse navegador passa a ver os ajustes por 7 dias. Para sair do teste, abra o site com <code>?lo_teste=sair</code>.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lo_rd_toggle' ); ?>
			<input type="hidden" name="action" value="lo_rd_toggle">
			<input type="hidden" name="lo_rd_target" value="ajustes">
			<input type="hidden" name="lo_rd_live" value="<?php echo $aj_live ? '0' : '1'; ?>">
			<?php submit_button( $aj_live ? 'Voltar estes ajustes para prévia' : 'Publicar estes ajustes para todos', $aj_live ? 'secondary' : 'primary', 'submit-ajustes' ); ?>
		</form>
		<hr>
		<h2>Verificação de CEP no finalizar pedido</h2>
		<p><strong>Situação:</strong> <?php echo $cep_live ? '🟢 Publicada — todos os clientes têm o CEP verificado ao finalizar o pedido.' : '🟡 Prévia — só administradores logados veem a verificação de CEP. Clientes finalizam como antes.'; ?></p>
		<p>Confere se o CEP existe enquanto o cliente digita, acerta cidade e estado pelo CEP e trava a cidade, avisa quando a rua não é a do CEP e mostra um balão acima do botão de finalizar para o cliente conferir o endereço. Ao finalizar, o site confere de novo: CEP inexistente ou cidade diferente do CEP não deixam fechar o pedido. Rua diferente do CEP ou serviço de CEP fora do ar não bloqueiam a compra, mas deixam uma observação no pedido para conferir antes de postar.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lo_rd_toggle' ); ?>
			<input type="hidden" name="action" value="lo_rd_toggle">
			<input type="hidden" name="lo_rd_target" value="cep">
			<input type="hidden" name="lo_rd_live" value="<?php echo $cep_live ? '0' : '1'; ?>">
			<?php submit_button( $cep_live ? 'Voltar a verificação de CEP para prévia' : 'Publicar a verificação de CEP para todos', $cep_live ? 'secondary' : 'primary', 'submit-cep' ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! current_user_can( 'manage_options' ) || is_admin() ) {
		return;
	}
	$live = '1' === get_option( 'lo_rd_live', '0' );
	$bar->add_node( array(
		'id'    => 'lo-rd',
		'title' => $live ? 'Novo visual: publicado' : 'Novo visual: prévia',
		'href'  => admin_url( 'options-general.php?page=lo-redesign' ),
	) );
	$bar->add_node( array(
		'parent' => 'lo-rd',
		'id'     => 'lo-rd-pdp-old',
		'title'  => 'Ver esta página sem a atualização nova',
		'href'   => esc_url( add_query_arg( 'lo_pdp', '0' ) ),
	) );
	$bar->add_node( array(
		'parent' => 'lo-rd',
		'id'     => 'lo-rd-old',
		'title'  => 'Ver esta página no visual antigo',
		'href'   => esc_url( add_query_arg( 'lo_preview', '0' ) ),
	) );
}, 100 );

register_deactivation_hook( LO_RD_FILE, function () {
	update_option( 'lo_rd_live', '0', true );
	update_option( 'lo_rd_pdp_live', '0', true );
	update_option( 'lo_rd_frete_live', '0', true );
	update_option( 'lo_rd_natal_live', '0', true );
	update_option( 'lo_rd_aj_live', '0', true );
	update_option( 'lo_rd_cep_live', '0', true );
	do_action( 'litespeed_purge_all' );
} );

function lo_rd_etiqueta_origem( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return null;
	}
	foreach ( $order->get_shipping_methods() as $item ) {
		$metodo = (string) $item->get_method_id();
		if ( 0 === strpos( $metodo, 'infixs-correios' ) ) {
			return array( 'Correios Automático', '#1d4ed8', 'Gerar a etiqueta em WooCommerce › Correios Automático.' );
		}
		if ( 'melhor_envio' === $metodo || 0 === strpos( $metodo, 'melhorenvio' ) ) {
			return array( 'Melhor Envio', '#c2410c', 'Comprar a etiqueta no painel WooCommerce › Melhor Envio. Não imprimir pelo Correios Automático.' );
		}
		if ( 'ds_local_pickup' === $metodo || 'local_pickup' === $metodo ) {
			return array( 'Retirada no local', '#15803d', 'Cliente retira na loja. Não precisa de etiqueta.' );
		}
		if ( 'free_shipping' === $metodo ) {
			return array( 'Frete grátis', '#6b7280', 'Escolher o envio e gerar a etiqueta manualmente.' );
		}
	}
	return null;
}

function lo_rd_etiqueta_selo( $order ) {
	$origem = lo_rd_etiqueta_origem( $order );
	if ( ! $origem ) {
		return '';
	}
	return sprintf(
		'<span title="%3$s" style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;line-height:1.6;color:#fff;background:%2$s;white-space:nowrap;">%1$s</span>',
		esc_html( $origem[0] ),
		esc_attr( $origem[1] ),
		esc_attr( $origem[2] )
	);
}

function lo_rd_etiqueta_coluna( $colunas ) {
	$novas = array();
	foreach ( $colunas as $chave => $nome ) {
		$novas[ $chave ] = $nome;
		if ( 'order_status' === $chave ) {
			$novas['lo_etiqueta'] = 'Etiqueta';
		}
	}
	if ( ! isset( $novas['lo_etiqueta'] ) ) {
		$novas['lo_etiqueta'] = 'Etiqueta';
	}
	return $novas;
}
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'lo_rd_etiqueta_coluna', 20 );
add_filter( 'manage_edit-shop_order_columns', 'lo_rd_etiqueta_coluna', 20 );

add_action( 'manage_woocommerce_page_wc-orders_custom_column', function ( $coluna, $order ) {
	if ( 'lo_etiqueta' === $coluna ) {
		echo lo_rd_etiqueta_selo( $order );
	}
}, 10, 2 );

add_action( 'manage_shop_order_posts_custom_column', function ( $coluna, $post_id ) {
	if ( 'lo_etiqueta' === $coluna && function_exists( 'wc_get_order' ) ) {
		echo lo_rd_etiqueta_selo( wc_get_order( $post_id ) );
	}
}, 10, 2 );

add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $order ) {
	$origem = lo_rd_etiqueta_origem( $order );
	if ( ! $origem ) {
		return;
	}
	printf(
		'<div style="clear:both;margin-top:12px;padding:10px 12px;border-left:4px solid %1$s;background:#f8fafc;"><p style="margin:0 0 6px;"><strong>Etiqueta:</strong> %2$s</p><p style="margin:0;">%3$s</p></div>',
		esc_attr( $origem[1] ),
		lo_rd_etiqueta_selo( $order ),
		esc_html( $origem[2] )
	);
} );
