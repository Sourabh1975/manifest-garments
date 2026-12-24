<?php
defined( 'ABSPATH' ) || exit;

/** Read both global attributes (pa_color etc.) and per-product attributes. */
function mg_style_attributes( $product ) {
    $details = array( 'colour' => array(), 'size' => array(), 'fabric' => array() );
    foreach ( $product->get_attributes() as $attribute ) {
        if ( ! $attribute->get_visible() && ! $attribute->get_variation() ) continue;
        $name = preg_replace( '/^pa_/', '', sanitize_title( $attribute->get_name() ) );
        $key = array(
            'color' => 'colour', 'colors' => 'colour', 'colours' => 'colour', 'shade' => 'colour',
            'material' => 'fabric', 'sizes' => 'size',
        )[ $name ] ?? $name;
        if ( ! isset( $details[ $key ] ) ) continue;
        $values = $attribute->is_taxonomy() ? $attribute->get_terms() : $attribute->get_options();
        foreach ( (array) $values as $value ) {
            $label = is_object( $value ) ? $value->name : $value;
            $details[ $key ][ is_object( $value ) ? $value->slug : $label ] = $label;
        }
    }
    return $details;
}

function mg_colour_dot( $name ) {
    $colours = array(
        'wine'=>'#85203b','burgundy'=>'#6c102d','navy'=>'#1c2c49','midnight'=>'#202845','emerald'=>'#125644',
        'dusty rose'=>'#c17b81','rose'=>'#d39198','ivory'=>'#f3eddb','pink'=>'#edb3c4','sage'=>'#939e7f',
        'indigo'=>'#35497b','rani'=>'#c32658','marigold'=>'#d7871e','coral'=>'#e58f78','teal'=>'#1d7774',
        'powder blue'=>'#9ab9db','terracotta'=>'#ad5138','mustard'=>'#d69715','cream'=>'#fff3da',
        'pista'=>'#b4cda9','rama'=>'#286162','peach'=>'#ffb794','lavender'=>'#bba8d1','olive'=>'#78845c',
        'green'=>'#397650','purple'=>'#815786','black'=>'#191819','blue'=>'#427bba','red'=>'#bf223a',
        'rust'=>'#bd4d24','mehendi'=>'#83824f','mustard yellow'=>'#dca628','mauve'=>'#ac829c',
    );
    $key = strtolower( trim( $name ) );
    $value = $colours[ $key ] ?? preg_replace( '/[^a-z]/', '', $key );
    $value = apply_filters( 'mg_swatch_colour', $value, $name );
    if ( ! sanitize_hex_color( $value ) && ! preg_match( '/^[a-z]+$/iD', $value ) ) $value = '#c8c3be';
    printf( '<i class="mg-dot" style="background-color:%s" title="%s" aria-hidden="true"></i>', esc_attr( $value ), esc_attr( $name ) );
}

function mg_rate( $product, $large = false ) {
    if ( '' === $product->get_price() ) return;
    if ( $product->is_type( 'variable' ) ) {
        $low = $product->get_variation_price( 'min', true );
        $high = $product->get_variation_price( 'max', true );
        if ( '' === $low ) return;
        $rate = ( $low != $high ? 'From ' : '' ) . wc_price( $low );
    } elseif ( $product->is_type( 'simple' ) ) {
        $rate = wc_price( wc_get_price_to_display( $product ) );
    } else {
        echo wp_kses_post( $product->get_price_html() );
        return;
    }
    echo wp_kses_post( $rate );
    // Use the configured WooCommerce tax suffix, never assume GST is additional.
    $suffix = $product->get_price_suffix();
    echo '<small>' . ( $large ? 'wholesale' : '' ) . ( $suffix ? wp_kses_post( $suffix ) : ' / piece' ) . '</small>';
}

// Short titles opt ordinary product photos into the same catalogue treatment as the samples.
add_action( 'woocommerce_product_options_general_product_data', function () {
    woocommerce_wp_text_input( array(
        'id' => '_mg_poster_title', 'label' => 'Catalogue photo title',
        'description' => 'A short name adds Manifest branding, fabric and price to the main photo. Leave blank for an unaltered photo.',
        'custom_attributes' => array( 'maxlength' => 24 ),
    ) );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
    if ( isset( $_POST['_mg_poster_title'] ) && is_string( $_POST['_mg_poster_title'] ) ) {
        $product->update_meta_data( '_mg_poster_title', sanitize_text_field( wp_unslash( $_POST['_mg_poster_title'] ) ) );
    }
} );

function mg_style_photo( $product, $attrs, $large = false ) {
    $name = $product->get_meta( '_mg_poster_title' );
    $photo = $product->get_image( $large ? 'full' : 'medium_large', $large ? array( 'fetchpriority' => 'high', 'loading' => 'eager' ) : array() );
    if ( ! $name || ! $product->get_image_id() || '' === $product->get_price() ) {
        echo $photo;
        return;
    }
    $number = has_term( 'manifest-demo', 'product_tag', $product->get_id() ) ? (int) substr( $product->get_sku(), -3 ) : 0;
    ?>
    <span class="mg-look mg-look-<?php echo $number; ?>">
        <span class="mg-look-model"><?php echo $photo; ?></span>
        <span class="mg-look-note" aria-hidden="true">
            <span class="mg-look-logo"><?php mg_mark(); ?>Manifest</span>
            <span class="mg-look-title"><?php echo esc_html( $name ); ?></span>
            <?php if ( $attrs['fabric'] ) : ?><span class="mg-look-fabric"><?php echo esc_html( implode( ' · ', $attrs['fabric'] ) ); ?></span><?php endif; ?>
            <span class="mg-look-crop"><?php echo $photo; ?></span>
            <span class="mg-look-price"><?php echo wp_kses_post( wc_price( wc_get_price_to_display( $product ) ) ); ?></span>
        </span>
    </span>
    <?php
}

function mg_swatches( $attrs, $card = false ) {
    foreach ( array( 'colour', 'size' ) as $type ) {
        $values = $attrs[ $type ];
        if ( ! $values ) continue;
        $colour = 'colour' === $type;
        $count = count( $values );
        $limit = $card ? 5 : $count;
        $heading = $colour ? sprintf( '%d colourway%s', $count, 1 === $count ? '' : 's' ) : 'Size run';
        if ( ! $card ) echo '<h2 class="mg-spec-label">' . esc_html( $heading ) . '</h2>';
        ?>
        <div class="mg-swatches mg-<?php echo $type; ?>s" aria-label="<?php echo esc_attr( $heading ); ?>">
            <?php foreach ( array_slice( $values, 0, $limit, true ) as $slug => $label ) : ?>
                <?php if ( $colour && $card ) : ?>
                    <?php mg_colour_dot( $label ); ?><span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
                <?php elseif ( $colour ) : ?>
                    <button type="button" class="mg-tag" data-shade="<?php echo esc_attr( $slug ); ?>"><?php mg_colour_dot( $label ); echo esc_html( $label ); ?></button>
                <?php else : ?>
                    <span class="mg-tag"><?php echo esc_html( $label ); ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ( $count > $limit ) : ?><span class="mg-overflow" title="<?php echo esc_attr( implode( ', ', array_slice( $values, $limit ) ) ); ?>">+<?php echo $count - $limit; ?></span><?php endif; ?>
        </div>
        <?php
    }
}

function mg_save_button( $product ) {
    ?>
    <button type="button" class="mg-icon mg-save" aria-label="Save <?php echo esc_attr( $product->get_name() ); ?> to wishlist" aria-pressed="false" data-save="<?php echo (int) $product->get_id(); ?>"><?php mg_icon( 'heart', 19 ); ?></button>
    <?php
}

function mg_product_card( $item ) {
    $url = $item->get_permalink();
    $attrs = mg_style_attributes( $item );
    $count = count( $attrs['colour'] );
    $subtitle = array_filter( array( implode( ', ', $attrs['fabric'] ), $count ? $count . ( 1 === $count ? ' colour' : ' colours' ) : '' ) );
    ?>
    <article class="mg-card">
        <div class="mg-card-top">
            <a class="mg-picture" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $item->get_name() ); ?>"><?php mg_style_photo( $item, $attrs ); ?></a>
            <?php mg_save_button( $item ); ?>
        </div>
        <div class="mg-design">
            <?php if ( $item->get_sku() ) : ?><div class="mg-style-code">SKU <?php echo esc_html( $item->get_sku() ); ?></div><?php endif; ?>
            <h3><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $item->get_name() ); ?></a></h3>
            <?php if ( $subtitle ) : ?><div class="mg-material"><?php echo esc_html( implode( ' · ', $subtitle ) ); ?></div><?php endif; ?>
        </div>
        <div class="mg-price"><?php mg_rate( $item ); ?></div>
        <div class="mg-options"><?php mg_swatches( $attrs, true ); ?></div>
        <?php if ( ! $item->is_in_stock() ) : ?>
            <span class="mg-unavailable">Out of stock</span>
        <?php elseif ( function_exists( 'mgb_button' ) && $item->is_type( array( 'variable', 'simple' ) ) && $item->is_purchasable() && ! post_password_required( $item->get_id() ) ) : ?>
            <?php mgb_button( $item ); ?>
        <?php else : ?>
            <a class="mg-outline" href="<?php echo esc_url( $url ); ?>">View details</a>
        <?php endif; ?>
    </article>
    <?php
}

// Build the detailed colour-to-photo map once, only on an individual product page.
function mg_style_data( $product ) {
    static $cache = array();
    $id = $product->get_id();
    if ( isset( $cache[ $id ] ) ) return $cache[ $id ];
    $attrs = mg_style_attributes( $product );
    $images = array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() );
    $map = array();
    $skus = array();
    $variants = array();
    $has_wildcards = false;
    if ( $product->is_type( 'variable' ) ) {
        foreach ( $product->get_available_variations( 'objects' ) as $variation ) {
            if ( ! $variation->variation_is_active() || ! $variation->is_purchasable() || ! $variation->is_in_stock() ) continue;
            $options = $variation->get_attributes();
            if ( in_array( '', $options, true ) ) $has_wildcards = true;
            $sku = $variation->get_sku( 'edit' );
            if ( $sku ) $skus[] = $sku;
            $photo = $variation->get_image_id( 'edit' );
            if ( $photo ) $images[] = $photo;
            $variant = array(
                'id' => $variation->get_id(), 'sku' => $sku,
                'price' => html_entity_decode( wp_strip_all_tags( wc_price( wc_get_price_to_display( $variation ) ) ), ENT_QUOTES, 'UTF-8' ),
            );
            foreach ( $options as $key => $value ) {
                if ( preg_match( '/^(pa_)?(colou?rs?|shade)$/i', $key ) ) {
                    if ( $photo && $value ) $map[ $value ] = $photo;
                    $variant['colour'] = $value;
                }
                if ( preg_match( '/^(pa_)?sizes?$/i', $key ) ) $variant['size'] = $value;
            }
            $variants[] = $variant;
        }
    }
    if ( ! $skus && $product->get_sku() ) $skus[] = $product->get_sku();
    $images = array_values( array_unique( array_filter( $images ) ) );
    if ( $images && count( $attrs['colour'] ) === 1 ) $map[ array_key_first( $attrs['colour'] ) ] = $images[0];
    return $cache[ $id ] = compact( 'attrs', 'images', 'map', 'skus', 'variants', 'has_wildcards' );
}

function mg_gallery() {
    global $product;
    $data = mg_style_data( $product );
    $images = $data['images'];
    ?>
    <div class="mg-gallery" data-photos="<?php echo esc_attr( wp_json_encode( $data['map'] ) ); ?>">
        <div class="mg-gallery-face">
            <button class="mg-zoom" type="button" aria-label="Enlarge product image">
                <span class="mg-main-shot"><?php mg_style_photo( $product, $data['attrs'], true ); ?></span>
                <img class="mg-alt-shot" alt="" hidden>
            </button>
            <?php mg_save_button( $product ); ?>
        </div>
        <?php if ( count( $images ) > 1 ) : ?>
        <div class="mg-thumbnails" aria-label="Product photos">
            <?php foreach ( $images as $index => $image ) :
                $colour = array_search( $image, $data['map'] );
                $caption = false !== $colour && isset( $data['attrs']['colour'][ $colour ] ) ? $data['attrs']['colour'][ $colour ] : 'photo ' . ( $index + 1 );
                ?>
                <button type="button" data-image="<?php echo (int) $image; ?>" data-url="<?php echo esc_url( wp_get_attachment_image_url( $image, 'full' ) ); ?>" aria-label="<?php echo esc_attr( 'Show ' . $caption ); ?>" aria-pressed="<?php echo 0 === $index ? 'true' : 'false'; ?>">
                    <?php echo wp_get_attachment_image( $image, 'medium', false, array( 'alt' => '' ) ); ?>
                </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <dialog id="mg-zoom-panel" aria-label="Product photo">
            <button type="button" class="mg-icon mg-zoom-close" data-close aria-label="Close"><?php mg_icon( 'close' ); ?></button>
            <img alt="<?php echo esc_attr( $product->get_name() ); ?>">
        </dialog>
    </div>
    <?php
}

function mg_product_category( $product ) {
    $terms = get_the_terms( $product->get_id(), 'product_cat' );
    if ( ! $terms || is_wp_error( $terms ) ) return null;
    foreach ( $terms as $term ) {
        if ( (int) get_option( 'default_product_cat' ) !== $term->term_id ) return $term;
    }
    return null;
}

function mg_product_info() {
    global $product;
    $data = mg_style_data( $product );
    $attrs = $data['attrs'];
    $category = mg_product_category( $product );
    $skus = $data['skus'];
    $number = mg_whatsapp_number();
    ?>
    <div class="mg-facts">
        <h1 class="product_title entry-title"><?php echo esc_html( $product->get_name() ); ?></h1>
        <div class="mg-subhead">Wholesale<?php if ( $product->get_sku() ) : ?> · SKU <?php echo esc_html( $product->get_sku() ); ?><?php endif; ?></div>
        <div class="mg-price" aria-live="polite"><?php mg_rate( $product, true ); ?></div>
        <div class="mg-fabric">
            <?php echo esc_html( implode( ', ', $attrs['fabric'] ) ); ?>
            <?php if ( $category ) : ?>
                <?php if ( $attrs['fabric'] ) echo ' · '; ?>
                <a href="<?php echo esc_url( get_term_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
            <?php endif; ?>
        </div>
        <?php if ( ! has_term( 'manifest-demo', 'product_tag', $product->get_id() ) ) woocommerce_template_single_excerpt(); ?>
        <?php mg_swatches( $attrs ); ?>
        <?php if ( $skus ) : ?>
            <h2 class="mg-spec-label"><?php echo count( $skus ); ?> SKU<?php echo count( $skus ) > 1 ? 's' : ''; ?></h2>
            <div class="mg-codes">
                <?php foreach ( $skus as $i => $sku ) : ?><span <?php if ( $i >= 5 ) echo 'hidden'; ?>><?php echo esc_html( $sku ); ?></span><?php endforeach; ?>
                <?php if ( count( $skus ) > 5 ) : ?><button type="button" aria-expanded="false">+<?php echo count( $skus ) - 5; ?> more</button><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ( ! $product->is_in_stock() ) echo wp_kses_post( wc_get_stock_html( $product ) ); ?>
    </div>
    <form id="mg-enquire" data-sku="<?php echo esc_attr( $product->get_sku() ); ?>" data-number="<?php echo esc_attr( $number ); ?>"
        data-url="<?php echo esc_url( $product->get_permalink() ); ?>" data-variants="<?php echo esc_attr( wp_json_encode( $data['variants'] ) ); ?>">
        <?php foreach ( array( 'colour', 'size' ) as $type ) :
            if ( ! $attrs[ $type ] ) continue; ?>
            <fieldset data-set="<?php echo $type; ?>">
                <legend class="mg-spec-label"><?php echo esc_html( ucfirst( $type ) ); ?></legend>
                <button type="button" value="" aria-pressed="true">Any</button>
                <?php foreach ( $attrs[ $type ] as $slug => $name ) : ?>
                    <button type="button" value="<?php echo esc_attr( $slug ); ?>" aria-pressed="false"><?php if ( 'colour' === $type ) mg_colour_dot( $name ); echo esc_html( $name ); ?></button>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>
        <label for="mg-pieces" class="mg-spec-label">Quantity</label>
        <input id="mg-pieces" type="number" min="1" max="99999" step="1" required inputmode="numeric" value="<?php echo function_exists( 'mgb_minimum' ) ? mgb_minimum() : 1; ?>"> <span>pieces</span>
        <div class="mg-selection-note" role="status"></div>
    </form>
    <?php
}

function mg_enquiry_contact() {
    global $product;
    $number = mg_whatsapp_number();
    $message = 'Please confirm the wholesale rate and availability of ' . $product->get_name() . ' at Manifest Garments. ' . $product->get_permalink();
    ?>
    <div class="mg-contact">
        <a class="mg-whatsapp" href="<?php echo esc_url( 'https://wa.me/' . $number . '?text=' . rawurlencode( $message ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo $number ? 'Ask about this style on WhatsApp' : 'Share this style on WhatsApp'; ?></a>
        <?php if ( function_exists( 'mgb_minimum' ) && mgb_minimum() > 1 ) : ?><p>Mix sizes and designs to reach the minimum of <?php echo mgb_minimum(); ?> pieces per order.</p><?php endif; ?>
    </div>
    <dialog class="mg-dialog" id="mg-enquiries" aria-label="Your enquiry">
        <button type="button" class="mg-icon mg-close" data-close aria-label="Close"><?php mg_icon( 'close' ); ?></button>
        <h2>Your enquiry</h2>
        <div class="mg-enquiry-items"></div>
        <p class="mg-enquiry-message" aria-live="polite"></p>
        <div class="mg-share-list">
            <a class="mg-whatsapp" target="_blank" rel="noopener noreferrer"><?php echo $number ? 'Enquire on WhatsApp' : 'Share on WhatsApp'; ?></a>
            <button type="button" class="mg-copy">Copy list</button>
        </div>
        <button type="button" data-close class="mg-continue">Keep browsing</button>
    </dialog>
    <?php
}

function mg_more_styles() {
    global $product;
    $category = mg_product_category( $product );
    if ( ! $category ) return;
    $related = wc_get_products( array(
        'limit' => 8, 'category' => array( $category->slug ), 'exclude' => array( $product->get_id() ),
        'status' => 'publish', 'visibility' => 'catalog', 'orderby' => 'date', 'order' => 'DESC',
    ) );
    $related = array_filter( $related, function ( $item ) { return $item->is_visible(); } );
    if ( ! $related ) return;
    ?>
    <section class="mg-related">
        <div class="mg-related-top"><h2>More from <?php echo esc_html( $category->name ); ?></h2>
            <a href="<?php echo esc_url( get_term_link( $category ) ); ?>">See all <?php echo (int) $category->count; ?></a>
        </div>
        <div class="mg-rail">
            <div class="mg-track"><?php foreach ( $related as $item ) mg_product_card( $item ); ?></div>
            <button type="button" data-move="-1" aria-label="Scroll left" hidden><?php mg_icon( 'chev' ); ?></button>
            <button type="button" data-move="1" aria-label="Scroll right" hidden><?php mg_icon( 'chev' ); ?></button>
        </div>
    </section>
    <?php
}

// Keep WooCommerce's product wrapper, structured data, notices and third-party hooks.
add_action( 'wp', function () {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) return;
    remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
    remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
    add_action( 'woocommerce_before_single_product_summary', 'mg_gallery', 20 );
    $hook = 'woocommerce_single_product_summary';
    foreach ( array( 'title'=>5, 'price'=>10, 'rating'=>10, 'excerpt'=>20, 'meta'=>40, 'add_to_cart'=>30 ) as $template => $priority ) {
        remove_action( $hook, 'woocommerce_template_single_' . $template, $priority );
    }
    add_action( $hook, 'mg_product_info', 5 );
    add_action( $hook, function () {
        echo '<div class="mg-order-actions"><button type="submit" form="mg-enquire">Add to enquiry</button>';
    }, 24 );
    add_action( $hook, function () {
        echo '<button type="button" class="mg-review" data-dialog="mg-enquiries" hidden></button></div>';
    }, 26 );
    add_action( $hook, 'mg_enquiry_contact', 27 );
    add_action( $hook, function () {
        global $product;
        $fold = function_exists( 'mgb_button' ) && $product->is_type( array( 'simple', 'variable' ) ) && ! mg_style_data( $product )['has_wildcards'] && $product->is_purchasable() && $product->is_in_stock();
        if ( $fold ) echo '<details class="mg-single-buy"><summary>Order a single option</summary>';
        woocommerce_template_single_add_to_cart();
        if ( $fold ) echo '</details>';
    }, 30 );
    remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
    add_action( 'woocommerce_after_single_product_summary', 'mg_more_styles', 20 );
    add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
        global $product;
        if ( has_term( 'manifest-demo', 'product_tag', $product->get_id() ) ) {
            unset( $tabs['additional_information'] );
            if ( ! $product->get_review_count() ) unset( $tabs['reviews'] );
        }
        return $tabs;
    }, 99 );
} );
