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
	$target = ( isset( $_POST['lo_rd_target'] ) && 'pdp' === $_POST['lo_rd_target'] ) ? 'pdp' : 'site';
	$key    = 'pdp' === $target ? 'lo_rd_pdp_live' : 'lo_rd_live';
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
	?>
	<div class="wrap">
		<h1>Novo visual LEDS ONE</h1>
		<?php if ( isset( $_GET['updated'] ) ) : $is_pdp = 'pdp' === $_GET['updated']; $on = $is_pdp ? $pdp_live : $live; ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( ( $is_pdp ? 'Atualização da página de produto e dos textos: ' : 'Novo visual: ' ) . ( $on ? 'publicado para todos os visitantes.' : 'voltou para o modo prévia (só administradores veem).' ) ); ?></p></div>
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
	do_action( 'litespeed_purge_all' );
} );
