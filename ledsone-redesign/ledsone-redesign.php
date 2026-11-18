<?php
/**
 * Plugin Name:       LEDS ONE — Novo Visual
 * Description:       Aplica o novo visual da LEDS ONE por cima do tema e do WooCommerce, sem alterar produtos, pedidos, pagamentos ou frete. Fica visível só para administradores até ser publicado em Configurações › Novo visual LEDS ONE.
 * Version:           1.6.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Paulo Sergio
 * Text Domain:       ledsone-redesign
 *
 * Desenvolvido por Paulo Sergio
 * pboavadesouza@gmail.com
 */

defined( 'ABSPATH' ) || exit;

define( 'LO_RD_VER', '1.6.0' );
define( 'LO_RD_FILE', __FILE__ );
define( 'LO_RD_DIR', plugin_dir_path( __FILE__ ) );
define( 'LO_RD_URL', plugin_dir_url( __FILE__ ) );
define( 'LO_RD_WA', '5544997607637' );
define( 'LO_RD_WA_LABEL', '(44) 99760-7637' );
define( 'LO_RD_COUPON', 'INTERONE10' );

require_once LO_RD_DIR . 'inc/helpers.php';
require_once LO_RD_DIR . 'inc/admin.php';
require_once LO_RD_DIR . 'inc/frontend.php';
require_once LO_RD_DIR . 'inc/product.php';
require_once LO_RD_DIR . 'inc/viewer3d.php';
