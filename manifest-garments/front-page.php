<?php
defined( 'ABSPATH' ) || exit;
get_header();
$hero = wp_get_attachment_image_url( get_theme_mod( 'mg_banner' ), 'full' );
$hero = $hero ?: get_stylesheet_directory_uri() . '/assets/images/hero.webp';
$categories = mg_categories();
?>
<main id="main" class="mg-home">
    <section class="mg-hero">
        <img class="mg-hero-photo" src="<?php echo esc_url( $hero ); ?>" alt="" fetchpriority="high" loading="eager" width="2059" height="764">
        <div class="mg-hero-copy">
            <div class="mg-eyebrow"><?php echo esc_html( get_theme_mod( 'mg_eyebrow', 'Direct from the manufacturer' ) ); ?></div>
            <h1><?php echo esc_html( get_theme_mod( 'mg_title', 'Wholesale' ) ); ?><em><?php echo esc_html( get_theme_mod( 'mg_accent', 'Women’s Wear' ) ); ?></em></h1>
            <p><?php echo esc_html( get_theme_mod( 'mg_subtitle', 'Mix designs and sizes in a single bulk order.' ) ); ?></p>
            <?php if ( class_exists( 'WooCommerce' ) ) : ?>
                <a class="mg-primary" href="<?php echo esc_url( mg_shop() ); ?>"><?php echo esc_html( get_theme_mod( 'mg_button', 'Explore Catalogue' ) ); ?> <?php mg_icon( 'arrow', 21 ); ?></a>
            <?php endif; ?>
        </div>
    </section>
    <?php if ( $categories ) : ?>
    <section class="mg-wrap mg-categories" aria-labelledby="mg-cats">
        <h2 id="mg-cats" class="mg-title"><i></i>Shop by Category<i></i></h2>
        <div class="mg-category-list" style="--columns:<?php echo min( 6, count( $categories ) ); ?>">
            <?php foreach ( array_slice( $categories, 0, 6 ) as $category ) : ?>
            <a class="mg-cat" href="<?php echo esc_url( get_term_link( $category ) ); ?>">
                <div><?php mg_category_image( $category ); ?></div>
                <h3><?php echo esc_html( $category->name ); ?></h3>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif;
    $latest = function_exists( 'wc_get_products' ) ? wc_get_products( array(
        'limit' => 8, 'status' => 'publish', 'visibility' => 'catalog', 'orderby' => 'date', 'order' => 'DESC',
    ) ) : array();
    if ( $latest ) : ?>
    <section class="mg-wrap mg-new">
        <h2 class="mg-title"><i></i>New Arrivals<i></i></h2>
        <div class="mg-list"><?php foreach ( $latest as $item ) { if ( $item->is_visible() ) mg_product_card( $item ); } ?></div>
        <a class="mg-more" href="<?php echo esc_url( mg_shop( 'date' ) ); ?>">View All Designs <?php mg_icon( 'arrow', 18 ); ?></a>
    </section>
    <?php endif; ?>
    <?php if ( is_page() && have_posts() ) : the_post(); ?>
        <div class="mg-wrap mg-content"><?php the_content(); ?></div>
    <?php endif; ?>
</main>
<?php get_footer(); ?>

