<?php
/**
 * Manifest Garments — Storefront child theme.
 */
defined( 'ABSPATH' ) || exit;

const MG_WHATSAPP_DEFAULT = '918447078081';

const MG_TRADE_COPY = array(
    'eyebrow'  => 'Direct from the manufacturer',
    'title'    => 'Women’s wear',
    'accent'   => 'for retailers',
    'subtitle' => 'Stock your boutique with wholesale styles. Choose your own mix of designs, colours and sizes.',
    'button'   => 'Browse catalogue',
);

function mg_whatsapp_number() {
    return get_theme_mod( 'mg_whatsapp', MG_WHATSAPP_DEFAULT );
}

require_once __DIR__ . '/inc/components.php';
require_once __DIR__ . '/inc/catalogue.php';
require_once __DIR__ . '/inc/product.php';
if ( is_admin() ) {
    require_once __DIR__ . '/inc/demo.php';
}

add_action( 'after_setup_theme', function () {
    foreach ( array(
        0 => 'header_container', 5 => 'skip_links', 20 => 'site_branding',
        30 => 'secondary_navigation', 40 => 'product_search', 41 => 'header_container_close',
        42 => 'primary_navigation_wrapper', 50 => 'primary_navigation', 60 => 'header_cart',
        68 => 'primary_navigation_wrapper_close',
    ) as $priority => $function ) {
        remove_action( 'storefront_header', 'storefront_' . $function, $priority );
    }
    add_action( 'storefront_header', 'mg_header' );
    remove_action( 'storefront_sidebar', 'storefront_get_sidebar' );
    remove_action( 'storefront_footer', 'storefront_credit', 20 );
    remove_action( 'storefront_footer', 'storefront_handheld_footer_bar', 999 );
    remove_action( 'storefront_after_footer', 'storefront_sticky_single_add_to_cart', 999 );
    remove_action( 'woocommerce_after_single_product_summary', 'storefront_single_product_pagination', 30 );
    add_action( 'storefront_footer', 'mg_footer', 20 );
    add_action( 'wp_footer', 'mg_dialogs', 5 );
    register_nav_menu( 'mg_footer', 'Manifest footer links' );
}, 60 );

add_action( 'wp_enqueue_scripts', function () {
    // Storefront automatically loads style.css after its own WooCommerce styles.
    wp_dequeue_style( 'storefront-fonts' );
    wp_dequeue_script( 'storefront-navigation' );
    wp_dequeue_script( 'storefront-homepage' );
    wp_enqueue_style( 'mg-trade', get_stylesheet_directory_uri() . '/assets/trade.css', array( 'storefront-child-style' ), wp_get_theme()->get( 'Version' ) );
    wp_enqueue_script( 'mg-trade', get_stylesheet_directory_uri() . '/assets/trade.js', array(), wp_get_theme()->get( 'Version' ), true );
    wp_enqueue_script( 'manifest', get_stylesheet_directory_uri() . '/assets/shop.js', array(), wp_get_theme()->get( 'Version' ), true );
    if ( class_exists( 'WC_AJAX' ) ) {
        wp_enqueue_style( 'mg-products', get_stylesheet_directory_uri() . '/assets/products.css', array( 'storefront-child-style' ), wp_get_theme()->get( 'Version' ) );
        if ( is_product() ) {
            wp_enqueue_script( 'mg-product', get_stylesheet_directory_uri() . '/assets/product.js', array( 'manifest' ), wp_get_theme()->get( 'Version' ), true );
        }
        wp_localize_script( 'manifest', 'ManifestShop', array(
            'savedURL' => WC_AJAX::get_endpoint( 'mg_saved' ),
            'store'    => home_url(),
        ) );
    }
}, 99 );

add_action( 'customize_register', function ( $customizer ) {
    $section = 'mg_store';
    $customizer->add_section( $section, array( 'title' => 'Manifest Garments', 'priority' => 25 ) );
    $fields = array(
        'notice'   => array( 'Extra announcement (optional)', '' ),
        'eyebrow'  => array( 'Small heading', MG_TRADE_COPY['eyebrow'] ),
        'title'    => array( 'Headline', MG_TRADE_COPY['title'] ),
        'accent'   => array( 'Headline in italics', MG_TRADE_COPY['accent'] ),
        'subtitle' => array( 'Description', MG_TRADE_COPY['subtitle'] ),
        'button'   => array( 'Catalogue button', MG_TRADE_COPY['button'] ),
    );
    foreach ( $fields as $key => $field ) {
        $customizer->add_setting( 'mg_' . $key, array( 'default' => $field[1], 'sanitize_callback' => 'sanitize_text_field' ) );
        $customizer->add_control( 'mg_' . $key, array( 'label' => $field[0], 'section' => $section ) );
    }
    $customizer->add_setting( 'mg_whatsapp', array(
        'default' => MG_WHATSAPP_DEFAULT,
        'sanitize_callback' => function ( $value ) {
            $number = preg_replace( '/[^0-9]/', '', $value );
            return preg_match( '/^[1-9][0-9]{6,14}$/D', $number ) ? $number : '';
        },
    ) );
    $customizer->add_control( 'mg_whatsapp', array(
        'section' => $section, 'label' => 'WhatsApp for header and product enquiries',
        'description' => 'Include the country code. Leave empty to let the retailer choose a WhatsApp contact.',
    ) );
    foreach ( mg_factory_photos() as $setting => $photo ) {
        $customizer->add_setting( $setting, array( 'sanitize_callback' => 'absint' ) );
        $customizer->add_control( new WP_Customize_Media_Control( $customizer, $setting, array(
            'label' => 'Banner · ' . $photo[1], 'mime_type' => 'image', 'section' => $section,
            'description' => 'Choose a landscape photo. Remove it to use the included factory photo.',
        ) ) );
    }
} );

add_action( 'admin_notices', function () {
    if ( ! current_user_can( 'switch_themes' ) || ! in_array( get_current_screen()->id, array( 'themes', 'dashboard' ), true ) ) {
        return;
    }
    if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'mgb_minimum' ) ) {
        echo '<div class="notice notice-info"><p>Manifest Garments uses WooCommerce and the included Manifest Bulk Orders plugin for size quantities and minimum order validation. <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">Manage plugins</a></p></div>';
    }
} );

