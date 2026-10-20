<?php
/**
 * Card de produto nas listagens do WooCommerce (substitui só a aparência do item).
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
	return;
}

$lo_index = (int) wc_get_loop_prop( 'loop' );
?>
<li <?php wc_product_class( 'lo-li', $product ); ?>>
	<?php echo lo_rd_product_card( $product, $lo_index ); // phpcs:ignore WordPress.Security.EscapeOutput -- valores escapados dentro da função. ?>
</li>
