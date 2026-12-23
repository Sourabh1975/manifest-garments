<?php
defined( 'ABSPATH' ) || exit;
global $product;
if ( ! $product instanceof WC_Product || ! $product->is_visible() ) return;
?>
<li <?php wc_product_class( 'mg-item', $product ); ?>><?php mg_product_card( $product ); ?></li>
