<?php
/**
 * Página de controle: publicar / voltar para prévia. Só administradores.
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
	$live = ( isset( $_POST['lo_rd_live'] ) && '1' === $_POST['lo_rd_live'] ) ? '1' : '0';
	update_option( 'lo_rd_live', $live, true );
	do_action( 'litespeed_purge_all' ); // limpa o cache para os visitantes verem a mudança.
	wp_safe_redirect( admin_url( 'options-general.php?page=lo-redesign&updated=' . $live ) );
	exit;
} );

function lo_rd_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$live = '1' === get_option( 'lo_rd_live', '0' );
	?>
	<div class="wrap">
		<h1>Novo visual LEDS ONE</h1>
		<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php echo $live ? 'Novo visual publicado para todos os visitantes.' : 'Novo visual voltou para o modo prévia (só administradores veem).'; ?></p></div>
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
	</div>
	<?php
}

/** Indicador na barra do administrador, com atalho para comparar com o site antigo. */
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
		'id'     => 'lo-rd-old',
		'title'  => 'Ver esta página no visual antigo',
		'href'   => esc_url( add_query_arg( 'lo_preview', '0' ) ),
	) );
}, 100 );

/** Ao desativar, volta ao estado seguro (prévia) e limpa o cache. */
register_deactivation_hook( LO_RD_FILE, function () {
	update_option( 'lo_rd_live', '0', true );
	do_action( 'litespeed_purge_all' );
} );
