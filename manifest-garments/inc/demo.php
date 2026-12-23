<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
    if ( class_exists( 'WooCommerce' ) ) {
        add_theme_page( 'Manifest samples', 'Manifest samples', 'manage_woocommerce', 'mg-samples', 'mg_samples_page' );
    }
} );

function mg_samples_page() {
    ?>
    <div class="wrap">
        <h1>Manifest Garments samples</h1>
        <?php if ( isset( $_GET['imported'] ) ) : ?>
            <div class="notice notice-success"><p>Added <?php echo absint( $_GET['imported'] ); ?> sample designs. <a href="<?php echo esc_url( home_url() ); ?>">View store</a></p></div>
        <?php endif; ?>
        <p>For a test store only. This publishes 12 fictional products with sample prices and AI images in 6 categories. They can receive real orders.</p>
        <p>Existing product SKUs and categories are preserved. Remove sample products (tagged Manifest Demo) before taking orders.</p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="mg_import">
            <?php wp_nonce_field( 'mg_import' ); ?>
            <?php submit_button( 'Publish sample catalogue' ); ?>
        </form>
    </div>
    <?php
}

add_action( 'admin_post_mg_import', function () {
    check_admin_referer( 'mg_import' );
    if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'publish_products' ) || ! current_user_can( 'upload_files' ) || ! current_user_can( 'manage_product_terms' ) ) {
        wp_die( 'Insufficient permissions.' );
    }
    $count = mg_import_samples();
    wp_safe_redirect( add_query_arg( 'imported', $count, admin_url( 'themes.php?page=mg-samples' ) ) );
    exit;
} );

function mg_sample_image( $file, $name ) {
    $found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'name' => 'mg-sample-' . $file, 'numberposts' => 1 ) );
    if ( $found ) return $found[0]->ID;
    $path = get_stylesheet_directory() . '/assets/images/' . $file . '.webp';
    $upload = wp_upload_bits( 'mg-sample-' . $file . '.webp', null, file_get_contents( $path ) );
    if ( $upload['error'] ) wp_die( esc_html( $upload['error'] ) );
    $id = wp_insert_attachment( array(
        'post_title' => $name, 'post_name' => 'mg-sample-' . $file,
        'post_mime_type' => 'image/webp', 'post_status' => 'inherit',
    ), $upload['file'], 0, true );
    if ( is_wp_error( $id ) ) wp_die( esc_html( $id->get_error_message() ) );
    wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
    update_post_meta( $id, '_wp_attachment_image_alt', $name );
    return $id;
}

// The catalogue uses ordinary WooCommerce attributes, images and variation IDs.
function mg_demo_details( $product, $index, $base_price ) {
    $fabrics = array( 'Cotton', 'Rayon', 'Cotton flex', 'Viscose', 'Cotton', 'Silk blend', 'Cotton slub', 'Cotton', 'Linen blend', 'Viscose', 'Cotton voile', 'Silk blend' );
    $palettes = array(
        array( 'Sage', 'Indigo' ), array( 'Rani', 'Emerald' ), array( 'Indigo', 'Terracotta' ),
        array( 'Coral', 'Powder blue' ), array( 'Indigo', 'Mustard' ), array( 'Marigold' ),
        array( 'Wine', 'Navy', 'Emerald', 'Dusty rose', 'Black' ), array( 'Ivory', 'Pink' ), array( 'Sage', 'Powder blue' ),
        array( 'Navy', 'Wine' ), array( 'Terracotta', 'Black' ), array( 'Rose' ),
    );
    $colours = $palettes[ $index ];
    $sized = $product->is_type( 'variable' );
    $sizes = $sized ? array( 'S','M','L','XL','XXL' ) : array( 'Free size' );
    $photos = array( $product->get_image_id() );
    if ( 6 === $index ) {
        for ( $i = 1; $i <= 4; $i++ ) {
            $photos[] = mg_sample_image( 'kurta-' . $i, $colours[ $i ] . ' embroidered kurta set' );
        }
    }
    $photos[] = mg_sample_image( 'alternate-' . ( $index + 1 ), $product->get_name() . ' — alternate view' );
    $product->set_gallery_image_ids( array_slice( $photos, 1 ) );
    $atts = array();
    foreach ( array( 'Colour' => $colours, 'Size' => $sizes, 'Fabric' => array( $fabrics[ $index ] ) ) as $name => $values ) {
        $att = new WC_Product_Attribute();
        $att->set_name( $name );
        $att->set_visible( true );
        $att->set_variation( $sized && 'Fabric' !== $name );
        $att->set_options( $values );
        $att->set_position( count( $atts ) );
        $atts[] = $att;
    }
    $product->set_attributes( $atts );
    $product->update_meta_data( '_mg_poster_title', preg_replace( '/^\S+\s+/', '', $product->get_name() ) );
    $product->save();
    if ( ! $sized ) return;
    foreach ( $colours as $c => $colour ) {
        foreach ( $sizes as $s => $size ) {
            $variation = new WC_Product_Variation();
            $variation->set_parent_id( $product->get_id() );
            $variation->set_attributes( array( 'colour' => $colour, 'size' => $size ) );
            $variation->set_regular_price( $base_price );
            $variation->set_image_id( $photos[ $c ] );
            $variation->set_sku( sprintf( 'MG%d-%s-%s', $index + 101, strtoupper( substr( $colour, 0, 2 ) ), $size ) );
            $variation->set_menu_order( $c * count( $sizes ) + $s );
            $variation->save();
        }
    }
    WC_Product_Variable::sync( $product->get_id() );
    wc_delete_product_transients( $product->get_id() );
}

function mg_import_samples() {
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $categories = array( 'Kurta Sets', 'Kurtis', 'Co-ord Sets', 'Dresses', 'Tops', 'Sarees' );
    $catalogue = array(
        array( 'Sage Printed Kurta Set', 795 ), array( 'Rani Embroidered Kurti', 395 ), array( 'Indigo Bloom Co-ord Set', 695 ),
        array( 'Coral Floral Midi Dress', 625 ), array( 'Indigo Peplum Top', 350 ), array( 'Marigold Border Saree', 985 ),
        array( 'Wine Embroidered Kurta Set', 895 ), array( 'Ivory Floral Kurti', 450 ), array( 'Sage Linen Co-ord Set', 745 ),
        array( 'Midnight Floral Dress', 675 ), array( 'Terracotta Embroidered Top', 395 ), array( 'Rose Zari Saree', 1095 ),
    );
    $tag = term_exists( 'Manifest Demo', 'product_tag' ) ?: wp_insert_term( 'Manifest Demo', 'product_tag' );
    if ( is_wp_error( $tag ) ) wp_die( esc_html( $tag->get_error_message() ) );
    $count = 0;
    foreach ( $categories as $index => $name ) {
        $term = term_exists( $name, 'product_cat' );
        if ( ! $term ) {
            $term = wp_insert_term( $name, 'product_cat' );
            if ( is_wp_error( $term ) ) wp_die( esc_html( $term->get_error_message() ) );
            update_term_meta( $term['term_id'], 'order', $index );
            update_term_meta( $term['term_id'], 'thumbnail_id', mg_sample_image( 'category-' . ( $index + 1 ), $name ) );
        }
        $ids[] = (int) $term['term_id'];
    }
    foreach ( $catalogue as $index => list( $name, $price ) ) {
        $sku = 'MG-DEMO-' . ( 101 + $index );
        if ( wc_get_product_id_by_sku( $sku ) ) continue;
        $category = $index % 6;
        $file = ( $index < 6 ? 'category-' : 'style-' ) . ( $category + 1 );
        $sized = 5 !== $category;
        $product = $sized ? new WC_Product_Variable() : new WC_Product_Simple();
        $product->set_name( $name );
        $product->set_sku( $sku );
        $product->set_status( 'publish' );
        $product->set_category_ids( array( $ids[ $category ] ) );
        $product->set_tag_ids( array( (int) $tag['term_id'] ) );
        $product->set_image_id( mg_sample_image( $file, $name ) );
        $product->set_short_description( $sized ? 'Choose the size mix for your store. Prices are per piece.' : 'One size. Choose the quantity for your store.' );
        $product->set_date_created( time() - 3600 * ( $index < 6 ? 12 - $index : $index - 5 ) );
        if ( ! $sized ) $product->set_regular_price( $price );
        mg_demo_details( $product, $index, $price );
        ++$count;
    }
    return $count;
}
