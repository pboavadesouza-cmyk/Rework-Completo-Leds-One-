<?php
defined( 'ABSPATH' ) || exit;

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
