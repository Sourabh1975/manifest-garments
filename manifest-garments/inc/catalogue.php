<?php
defined( 'ABSPATH' ) || exit;

function mg_categories() {
    static $list;
    if ( isset( $list ) ) return $list;
    if ( ! taxonomy_exists( 'product_cat' ) ) return array();
    $terms = get_terms( array(
        'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true,
        'orderby' => 'menu_order', 'order' => 'ASC',
        'exclude' => array( (int) get_option( 'default_product_cat' ) ),
    ) );
    $list = is_wp_error( $terms ) ? array() : $terms;
    return $list;
}

function mg_category_links() {
    foreach ( mg_categories() as $category ) {
        $current = is_product_category( $category->slug );
        printf( '<a href="%s"%s>%s</a>', esc_url( get_term_link( $category ) ), $current ? ' aria-current="page"' : '', esc_html( $category->name ) );
    }
}

function mg_category_image( $term ) {
    $image_id = get_term_meta( $term->term_id, 'thumbnail_id', true );
    if ( ! $image_id ) {
        $products = wc_get_products( array( 'category' => array( $term->slug ), 'visibility' => 'catalog', 'status' => 'publish', 'limit' => 1 ) );
        if ( $products ) $image_id = $products[0]->get_image_id();
    }
    echo $image_id ? wp_get_attachment_image( $image_id, 'medium_large', false, array( 'alt' => '' ) ) : wc_placeholder_img();
}

add_action( 'wc_ajax_mg_saved', function () {
    $ids = isset( $_POST['ids'] ) ? array_slice( wp_parse_id_list( wp_unslash( $_POST['ids'] ) ), 0, 100 ) : array();
    ob_start();
    foreach ( $ids as $id ) {
        $item = wc_get_product( $id );
        if ( $item && ! $item->is_type( 'variation' ) && 'publish' === $item->get_status() && $item->is_visible() && ! post_password_required( $id ) ) {
            mg_product_card( $item );
        }
    }
    wp_send_json_success( ob_get_clean() );
} );

add_filter( 'woocommerce_page_title', function ( $title ) {
    if ( is_shop() && ! is_search() && isset( $_GET['orderby'] ) ) {
        if ( 'popularity' === $_GET['orderby'] ) return 'Best Sellers';
        if ( 'date' === $_GET['orderby'] ) return 'New Arrivals';
    }
    if ( is_shop() && ! is_search() && 'Shop' === $title ) return 'Wholesale catalogue';
    return $title;
} );
add_action( 'woocommerce_before_shop_loop', function () {
    ?>
    <div class="mg-catalogue-tools">
        <div class="mg-filters">
            <a href="<?php echo esc_url( mg_shop() ); ?>" <?php if ( is_shop() && ! is_search() ) echo 'aria-current="page"'; ?>>All Designs</a>
            <?php mg_category_links(); ?>
        </div>
        <?php mg_view_switch(); ?>
    </div>
    <?php
}, 5 );

// Match retailer reorders by the parent or variation SKU before the normal text search.
add_action( 'template_redirect', function () {
    if ( ! is_search() || 'product' !== get_query_var( 'post_type' ) || ! function_exists( 'wc_get_product_id_by_sku' ) ) return;
    $sku = trim( get_search_query( false ) );
    if ( '' === $sku ) return;
    $id = wc_get_product_id_by_sku( $sku );
    if ( ! $id ) return;
    $match = wc_get_product( $id );
    if ( ! $match || 'publish' !== $match->get_status() ) return;
    $style = $match->is_type( 'variation' ) ? wc_get_product( $match->get_parent_id() ) : $match;
    if ( ! $style || 'publish' !== $style->get_status() || ! $style->is_visible() || post_password_required( $style->get_id() ) ) return;
    if ( wp_safe_redirect( $style->get_permalink() ) ) exit;
}, 5 );

add_action( 'after_setup_theme', function () {
    remove_action( 'woocommerce_after_shop_loop', 'woocommerce_catalog_ordering', 10 );
    remove_action( 'woocommerce_after_shop_loop', 'woocommerce_result_count', 20 );
    remove_action( 'woocommerce_before_shop_loop', 'storefront_woocommerce_pagination', 30 );
}, 80 );

