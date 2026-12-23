<?php
/**
 * Plugin Name: Manifest Bulk Orders
 * Description: Enter quantities across WooCommerce variations and enforce a store-wide wholesale piece minimum.
 * Version: 1.0.0
 * Requires Plugins: woocommerce
 * Requires PHP: 8.0
 * License: GPL-3.0-or-later
 */
defined( 'ABSPATH' ) || exit;

add_action( 'before_woocommerce_init', function () {
    if ( class_exists( Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
} );

function mgb_minimum() {
    return max( 1, (int) get_option( 'mgb_minimum', 6 ) );
}

add_filter( 'woocommerce_products_general_settings', function ( $settings ) {
    $settings[] = array( 'title' => 'Manifest Bulk Orders', 'type' => 'title', 'id' => 'mgb_wholesale' );
    $settings[] = array(
        'title' => 'Minimum pieces per order', 'type' => 'number', 'default' => 6,
        'id' => 'mgb_minimum', 'desc' => 'Count all sizes and designs in the bag. Set to 1 to allow single pieces.',
        'custom_attributes' => array( 'min' => '1', 'step' => '1' ),
    );
    $settings[] = array( 'type' => 'sectionend', 'id' => 'mgb_wholesale' );
    return $settings;
} );

function mgb_cart_message( $cart ) {
    if ( ! $cart || $cart->is_empty() ) return '';
    $min = mgb_minimum();
    $need = $min - $cart->get_cart_contents_count();
    return $need > 0 ? sprintf( 'Minimum order of %d pieces. Add %d more %s across any designs or sizes.', $min, $need, 1 === $need ? 'piece' : 'pieces' ) : '';
}

add_action( 'woocommerce_check_cart_items', function () {
    $message = mgb_cart_message( WC()->cart );
    if ( $message && ! wc_has_notice( $message, 'error' ) ) wc_add_notice( $message, 'error' );
} );
add_action( 'woocommerce_store_api_cart_errors', function ( $errors, $cart ) {
    $message = mgb_cart_message( $cart );
    if ( $message ) $errors->add( 'mgb_minimum', $message );
}, 10, 2 );

function mgb_button( $product ) {
    printf( '<a href="%s" class="mgb-open" data-bulk="%d" aria-haspopup="dialog"><span aria-hidden="true">+</span> Bulk order</a>',
        esc_url( get_permalink( $product->get_id() ) ), (int) $product->get_id() );
}

add_action( 'woocommerce_single_product_summary', function () {
    global $product;
    if ( $product && $product->is_type( array( 'simple','variable' ) ) && $product->is_in_stock() && $product->is_purchasable() ) {
        mgb_button( $product );
    }
}, 25 );

add_action( 'wp_enqueue_scripts', function () {
    if ( ! class_exists( 'WooCommerce' ) ) return;
    wp_enqueue_style( 'mgb', plugins_url( 'bulk.css', __FILE__ ), array(), '1.0.0' );
    wp_enqueue_script( 'mgb', plugins_url( 'bulk.js', __FILE__ ), array(), '1.0.0', true );
    wp_localize_script( 'mgb', 'ManifestBulk', array(
        'load' => WC_AJAX::get_endpoint( 'mgb_load' ), 'add' => WC_AJAX::get_endpoint( 'mgb_add' ),
        'cart' => wc_get_cart_url(), 'currency' => get_woocommerce_currency(),
        'locale' => str_replace( '_', '-', get_locale() ), 'decimals' => wc_get_price_decimals(),
    ) );
}, 40 );

add_action( 'wp_footer', function () {
    if ( ! wp_script_is( 'mgb', 'enqueued' ) ) return;
    ?>
    <dialog id="mgb" aria-label="Bulk order">
        <button class="mgb-close" type="button" aria-label="Close">×</button>
        <div class="mgb-body" aria-live="polite"></div>
    </dialog>
    <?php
} );

function mgb_get_item() {
    $id = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;
    $item = wc_get_product( $id );
    if ( ! $item || 'publish' !== $item->get_status() || post_password_required( $id ) ||
         ! $item->is_type( array( 'simple', 'variable' ) ) || ! $item->is_purchasable() || ! $item->is_in_stock() ) {
        wp_send_json_error( 'This design is unavailable.' );
    }
    return $item;
}

// Rows with wildcard attributes require a specific selection on the product page.
function mgb_choices( $product ) {
    $items = $product->is_type( 'simple' ) ? array( $product ) : $product->get_available_variations( 'objects' );
    $valid = array();
    foreach ( $items as $item ) {
        if ( ! $item->is_in_stock() || ! $item->is_purchasable() ) continue;
        if ( $item->is_type( 'variation' ) && ( ! $item->variation_is_active() || in_array( '', $item->get_attributes(), true ) ) ) continue;
        $valid[ $item->get_id() ] = $item;
    }
    return $valid;
}

add_action( 'wc_ajax_mgb_load', function () {
    $product = mgb_get_item();
    $choices = mgb_choices( $product );
    $id = $product->get_id();
    $min = mgb_minimum();
    ob_start();
    ?>
    <div class="mgb-intro">
        <?php echo $product->get_image( 'woocommerce_thumbnail' ); ?>
        <div><span>Bulk order</span><h2><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h2></div>
    </div>
    <?php if ( $choices ) : ?>
        <form class="mgb-form">
            <input type="hidden" name="product" value="<?php echo (int) $id; ?>">
            <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'mgb_add_' . $id ) ); ?>">
            <p><?php echo $min > 1 ? 'Mix designs and sizes to reach ' . $min . ' pieces per order.' : 'Enter the quantity to add to your bag.'; ?></p>
            <?php foreach ( $choices as $key => $item ) :
                $label = $item->is_type( 'variation' ) ? wc_get_formatted_variation( $item, true, false, false ) : 'Quantity';
                $max = $item->get_max_purchase_quantity();
                $max = $max < 0 ? 99999 : min( 99999, $max );
            ?>
                <div class="mgb-row">
                    <label for="mgb-<?php echo $key; ?>"><?php echo esc_html( $label ); ?></label>
                    <span><?php echo wp_kses_post( wc_price( wc_get_price_to_display( $item ) ) ); ?></span>
                    <div class="mgb-qty">
                        <button type="button" data-step="-1" aria-label="Decrease <?php echo esc_attr( $label ); ?>">−</button>
                        <input type="number" id="mgb-<?php echo $key; ?>" data-price="<?php echo esc_attr( wc_get_price_to_display( $item ) ); ?>" name="qty[<?php echo $key; ?>]" min="0" max="<?php echo (int) $max; ?>" value="0" step="1" inputmode="numeric">
                        <button type="button" data-step="1" aria-label="Increase <?php echo esc_attr( $label ); ?>">+</button>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="mgb-total"><span>0 pieces</span><b></b></div>
            <button type="submit" class="mgb-add" disabled>Add to bag</button>
            <div class="mgb-status" role="status"></div>
        </form>
    <?php else : ?>
        <p>Select the available options on the <a href="<?php echo esc_url( $product->get_permalink() ); ?>">product page</a>.</p>
    <?php endif;
    wp_send_json_success( ob_get_clean() );
} );

add_action( 'wc_ajax_mgb_add', function () {
    $product = mgb_get_item();
    $id = $product->get_id();
    if ( ! check_ajax_referer( 'mgb_add_' . $id, 'nonce', false ) ) wp_send_json_error( 'Please reopen this design and try again.' );
    $choices = mgb_choices( $product );
    $inputs = isset( $_POST['qty'] ) && is_array( $_POST['qty'] ) ? wp_unslash( $_POST['qty'] ) : array();
    $requested = array();
    foreach ( $inputs as $key => $value ) {
        if ( '0' === $value || '' === $value ) continue;
        if ( ! isset( $choices[ $key ] ) || ! is_string( $value ) || ! preg_match( '/^[1-9][0-9]{0,4}$/D', $value ) ) {
            wp_send_json_error( 'Check the selected options and enter whole pieces.' );
        }
        $requested[ $key ] = (int) $value;
    }
    if ( ! $requested ) wp_send_json_error( 'Add a quantity first.' );

    $added = array();
    $errors = array();
    $old_notices = wc_get_notices();
    wc_clear_notices();
    foreach ( $requested as $key => $qty ) {
        $item = $choices[ $key ];
        $variation_id = $item->is_type( 'variation' ) ? $key : 0;
        $attributes = $variation_id ? $item->get_variation_attributes() : array();
        $max = $item->get_max_purchase_quantity();
        if ( ( $max < 0 || $qty <= $max ) &&
            apply_filters( 'woocommerce_add_to_cart_validation', true, $id, $qty, $variation_id, $attributes, array() ) &&
            WC()->cart->add_to_cart( $id, $qty, $variation_id, $attributes ) ) {
            $added[] = $key;
        } else {
            $notices = wc_get_notices( 'error' );
            $errors[] = $notices ? wp_strip_all_tags( $notices[0]['notice'] ) : 'A selected quantity is unavailable. Check the remaining rows.';
        }
        wc_clear_notices();
    }
    wc_set_notices( $old_notices );
    wp_send_json_success( array(
        'added' => $added, 'errors' => array_unique( $errors ),
        'count' => WC()->cart->get_cart_contents_count(), 'minimum' => mgb_cart_message( WC()->cart ),
    ) );
} );
