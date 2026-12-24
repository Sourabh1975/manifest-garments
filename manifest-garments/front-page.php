<?php
defined( 'ABSPATH' ) || exit;
get_header();
$categories = mg_categories();
$minimum = function_exists( 'mgb_minimum' ) ? mgb_minimum() : 1;
$wc = class_exists( 'WooCommerce' );
$photos = mg_factory_photos();
$copy = array();
foreach ( MG_TRADE_COPY as $name => $default ) {
    $copy[ $name ] = get_theme_mod( 'mg_' . $name, $default );
}
?>
<main id="main" class="mg-home">
    <section class="mg-hero" aria-labelledby="mg-headline">
        <div class="mg-hero-copy">
            <div class="mg-eyebrow"><?php echo esc_html( $copy['eyebrow'] ); ?></div>
            <h1 id="mg-headline"><?php echo esc_html( $copy['title'] ); ?> <em><?php echo esc_html( $copy['accent'] ); ?></em></h1>
            <p><?php echo esc_html( $copy['subtitle'] ); ?></p>
            <?php if ( $wc ) : ?>
            <div class="mg-actions">
                <a class="mg-primary" href="<?php echo esc_url( mg_shop() ); ?>"><?php echo esc_html( $copy['button'] ); ?> <?php mg_icon( 'arrow', 20 ); ?></a>
                <a class="mg-quick" href="<?php echo esc_url( mg_shop() . '#quick-order' ); ?>"><?php mg_icon( 'list', 18 ); ?> Quick order</a>
            </div>
            <?php endif; ?>
        </div>
        <div class="mg-factory" role="region" aria-roledescription="carousel" aria-label="Inside Manifest Garments">
            <?php foreach ( $photos as $setting => $photo ) :
                $first = 'mg_banner' === $setting;
                $attachment = absint( get_theme_mod( $setting, 0 ) );
                $custom = $attachment ? wp_get_attachment_image_url( $attachment, 'full' ) : false;
                $src = $custom ?: get_stylesheet_directory_uri() . '/assets/images/' . $photo[0] . '.webp';
                $alt = $custom ? get_post_meta( $attachment, '_wp_attachment_image_alt', true ) : $photo[2];
                ?>
                <img class="mg-slide mg-<?php echo esc_attr( $photo[0] ); ?>" src="<?php echo esc_url( $src ); ?>"
                     data-caption="<?php echo esc_attr( $photo[1] ); ?>" alt="<?php echo esc_attr( $alt ); ?>"
                     width="<?php echo (int) $photo[3]; ?>" height="<?php echo (int) $photo[4]; ?>"
                     <?php echo $first ? 'fetchpriority="high" loading="eager"' : 'loading="lazy" hidden'; ?>>
            <?php endforeach; ?>
            <div class="mg-carousel-tools" hidden>
                <div class="mg-caption" aria-live="polite" aria-atomic="true">
                    <span>01 / <?php echo esc_html( sprintf( '%02d', count( $photos ) ) ); ?></span>
                    <b><?php echo esc_html( $photos['mg_banner'][1] ); ?></b>
                </div>
                <button type="button" aria-label="Previous factory photo" data-slide="-1"><?php mg_icon( 'next', 20 ); ?></button>
                <button type="button" aria-label="Next factory photo" data-slide="1"><?php mg_icon( 'next', 20 ); ?></button>
            </div>
        </div>
    </section>
    <div class="mg-terms">
        <div class="mg-wrap">
            <div><?php mg_icon( 'box', 30 ); ?><div><strong><?php echo (int) $minimum; ?>-piece minimum</strong><span>Across your entire order</span></div></div>
            <div><?php mg_icon( 'layers', 30 ); ?><div><strong>Mix and match</strong><span>Styles, colours &amp; sizes</span></div></div>
            <div><?php mg_icon( 'tag', 30 ); ?><div><strong>Wholesale rates</strong><span>Prices shown per piece</span></div></div>
            <a href="<?php echo esc_url( 'https://wa.me/' . mg_whatsapp_number() . '?text=' . rawurlencode( 'Hello Manifest Garments, I have a question about the wholesale catalogue.' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php mg_icon( 'headset', 30 ); ?><div><strong>Retailer support</strong><span>Chat on WhatsApp ↗</span></div></a>
        </div>
    </div>
    <?php if ( $categories ) : ?>
    <section class="mg-wrap mg-categories" aria-labelledby="mg-cats">
        <div class="mg-section-top">
            <h2 id="mg-cats" class="mg-title">Browse by category</h2>
            <a class="mg-see" href="<?php echo esc_url( mg_shop() ); ?>">All designs <?php mg_icon( 'arrow', 18 ); ?></a>
        </div>
        <div class="mg-category-list" style="--columns:<?php echo min( 6, count( $categories ) ); ?>">
            <?php foreach ( array_slice( $categories, 0, 6 ) as $category ) : ?>
            <a class="mg-cat" href="<?php echo esc_url( get_term_link( $category ) ); ?>">
                <div><?php mg_category_image( $category ); ?></div>
                <h3><?php echo esc_html( $category->name ); ?> <?php mg_icon( 'next', 15 ); ?></h3>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif;
    $latest = function_exists( 'wc_get_products' ) ? wc_get_products( array(
        'limit' => 8, 'status' => 'publish', 'visibility' => 'catalog', 'orderby' => 'date', 'order' => 'DESC',
    ) ) : array();
    if ( $latest ) : ?>
    <section class="mg-wrap mg-new" aria-labelledby="mg-latest">
        <div class="mg-section-top">
            <h2 class="mg-title" id="mg-latest">New arrivals</h2>
            <?php mg_view_switch(); ?>
        </div>
        <div class="mg-list"><?php foreach ( $latest as $item ) { if ( $item->is_visible() ) mg_product_card( $item ); } ?></div>
        <a class="mg-more" href="<?php echo esc_url( mg_shop( 'date' ) ); ?>">View all designs <?php mg_icon( 'arrow', 18 ); ?></a>
    </section>
    <?php endif; ?>
    <?php if ( is_page() && have_posts() ) : the_post(); ?>
        <div class="mg-wrap mg-content"><?php the_content(); ?></div>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
