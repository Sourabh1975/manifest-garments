<?php
defined( 'ABSPATH' ) || exit;

function mg_icon( $key, $size = 22 ) {
    $paths = array(
        'search' => '<circle cx="10.7" cy="10.7" r="7.5"/><path d="m16 16 5 5"/>',
        'whatsapp' => '<path d="M2.4 21.6 3.8 16.7A9.6 9.6 0 1 1 7.2 20.3Z"/><path fill="currentColor" stroke="none" d="M8.1 6.7c-.5 0-1.7 1.3-1.7 2.7 0 1.1.5 2.4 2.4 4.5 2 2.3 4.8 3.5 6.2 3.5 1 0 2.3-.7 2.6-1.7.2-.7.2-1 0-1.2l-2.8-1.4c-.3-.1-.5-.1-.7.2l-1 1.2c-.1.2-.4.2-.6.1a9.2 9.2 0 0 1-3.3-3c-.2-.3-.1-.5.1-.7l.8-1c.2-.3.1-.5 0-.8l-1-2.1c-.2-.4-.5-.3-1-.3Z"/>',
        'heart'  => '<path d="M12 21 3.8 13C-2.1 7 6.4-.6 12 5.6 17.6-.6 26.1 7 20.2 13Z"/>',
        'chev'   => '<path d="m5 9 7 7 7-7"/>',
        'arrow'  => '<path d="M2 12h19m-6-6 6 6-6 6"/>',
        'close'  => '<path d="M5 5l14 14M5 19 19 5"/>',
        'menu'   => '<path d="M2 5h20M2 12h20M2 19h14"/>',
        'plus'   => '<path d="M4 12h16M12 4v16"/>',
        'truck'  => '<path d="M2 6h12v11H8m-4 0H2M14 9h4l4 5v3h-2m-4 0h-2"/><circle cx="6" cy="17" r="2"/><circle cx="18" cy="17" r="2"/>',
    );
    if ( isset( $paths[ $key ] ) ) {
        printf( '<svg aria-hidden="true" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">%2$s</svg>', absint( $size ), $paths[ $key ] );
    }
}

function mg_mark() {
    ?>
    <svg viewBox="0 0 52 52" width="48" height="48" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.55">
        <?php for ( $i = 0; $i < 8; ++$i ) : ?>
            <g transform="rotate(<?php echo $i * 45; ?> 26 26)"><path d="M26 2C14 13 18 19 26 25C34 19 38 13 26 2Z"/><path d="M26 9Q20 17 26 23Q32 17 26 9Z" stroke-width="1"/></g>
        <?php endfor; ?>
        <circle cx="26" cy="26" r="3.2" fill="currentColor"/>
    </svg>
    <?php
}

function mg_brand() {
    if ( has_custom_logo() ) {
        the_custom_logo();
        return;
    }
    ?>
    <a class="mg-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Manifest Garments home">
        <?php mg_mark(); ?><span>Manifest<small>Garments</small></span>
    </a>
    <?php
}

function mg_shop( $sort = '' ) {
    // With plain permalinks the shop page redirects to the archive and drops orderby.
    $url = get_post_type_archive_link( 'product' ) ?: home_url( '/' );
    return $sort ? add_query_arg( 'orderby', $sort, $url ) : $url;
}

function mg_header() {
    $wc      = class_exists( 'WooCommerce' );
    $minimum = function_exists( 'mgb_minimum' ) ? mgb_minimum() : 1;
    $extra   = get_theme_mod( 'mg_notice', '' );
    $whatsapp = 'https://wa.me/' . mg_whatsapp_number() . '?text=' . rawurlencode( 'Hello Manifest Garments, I would like to enquire about wholesale orders.' );
    $sort    = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
    ?>
    <a class="skip-link screen-reader-text" href="#content">Skip to content</a>
    <div class="mg-announcement">
        <span>Wholesale Only</span>
        <?php if ( $minimum > 1 ) : ?><i></i><span>Minimum Order: <?php echo (int) $minimum; ?> Pieces</span><?php endif; ?>
        <?php if ( $extra ) : ?><i></i><span><?php echo esc_html( $extra ); ?></span><?php endif; ?>
    </div>
    <div class="mg-bar mg-wrap">
        <button type="button" class="mg-icon mg-mobile" data-dialog="mg-menu" aria-label="Open menu"><?php mg_icon( 'menu' ); ?></button>
        <?php mg_brand(); ?>
        <nav class="mg-navigation" aria-label="Main navigation">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" <?php if ( is_front_page() ) echo 'aria-current="page"'; ?>>Home</a>
            <?php if ( $wc ) : ?>
                <div class="mg-dropdown">
                    <button type="button" aria-expanded="false" aria-controls="mg-shop-list">Shop <?php mg_icon( 'chev', 15 ); ?></button>
                    <div id="mg-shop-list">
                        <a href="<?php echo esc_url( mg_shop() ); ?>">Shop All</a>
                        <?php mg_category_links(); ?>
                    </div>
                </div>
                <a href="<?php echo esc_url( mg_shop( 'date' ) ); ?>" <?php if ( is_shop() && 'date' === $sort ) echo 'aria-current="page"'; ?>>New Arrivals</a>
                <a href="<?php echo esc_url( mg_shop( 'popularity' ) ); ?>" <?php if ( is_shop() && 'popularity' === $sort ) echo 'aria-current="page"'; ?>>Best Sellers</a>
            <?php endif; ?>
            <button type="button" data-dialog="mg-guide">How to Order</button>
        </nav>
        <div class="mg-tools">
            <?php if ( $wc ) : ?>
                <button class="mg-icon" type="button" data-dialog="mg-search" aria-label="Search catalogue"><?php mg_icon( 'search', 24 ); ?></button>
                <button class="mg-icon mg-saved" type="button" data-dialog="mg-favorites" aria-label="Wishlist"><?php mg_icon( 'heart', 23 ); ?></button>
            <?php endif; ?>
            <a class="mg-header-whatsapp" href="<?php echo esc_url( $whatsapp ); ?>" target="_blank" rel="noopener noreferrer"><?php mg_icon( 'whatsapp', 20 ); ?>WhatsApp Us</a>
        </div>
    </div>
    <?php
}

function mg_footer() {
    ?>
    <div class="mg-foot">
        <div><?php mg_brand(); ?><p>Women’s fashion for boutiques and retailers.</p></div>
        <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <div><h3>Catalogue</h3>
                <a href="<?php echo esc_url( mg_shop() ); ?>">Shop All</a>
                <a href="<?php echo esc_url( mg_shop( 'date' ) ); ?>">New Arrivals</a>
                <a href="<?php echo esc_url( mg_shop( 'popularity' ) ); ?>">Best Sellers</a>
            </div>
            <div><h3>Retailers</h3>
                <button type="button" data-dialog="mg-guide">How to Order</button>
                <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">My Account</a>
                <a href="<?php echo esc_url( wc_get_cart_url() ); ?>">Shopping Bag</a>
            </div>
        <?php endif;
        if ( has_nav_menu( 'mg_footer' ) ) {
            wp_nav_menu( array( 'theme_location' => 'mg_footer', 'depth' => 1 ) );
        } ?>
    </div>
    <small>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Manifest Garments</small>
    <?php
}

function mg_dialog_start( $id, $title ) {
    ?>
    <dialog class="mg-dialog" id="<?php echo esc_attr( $id ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
        <button type="button" class="mg-icon mg-close" aria-label="Close" data-close><?php mg_icon( 'close' ); ?></button>
        <h2><?php echo esc_html( $title ); ?></h2>
    <?php
}

function mg_dialogs() {
    $min = function_exists( 'mgb_minimum' ) ? mgb_minimum() : 1;
    mg_dialog_start( 'mg-guide', 'How to Order' );
    ?>
        <ol class="mg-steps">
            <li><strong>Choose your designs</strong><br>Browse the catalogue and save your favourites with the heart icon.</li>
            <li><strong>Choose quantities</strong><br><?php echo function_exists( 'mgb_minimum' ) ? 'Use Bulk order to enter quantities for each available size.' : 'Open a design to choose sizes and quantities.'; ?>
            <?php if ( $min > 1 ) : ?>Mix sizes and styles to reach <?php echo $min; ?> pieces per order.<?php endif; ?></li>
            <li><strong>Review your bag</strong><br>Check your sizes and quantities, then enter your billing and delivery details at checkout.</li>
        </ol>
        <a class="mg-primary" href="<?php echo esc_url( mg_shop() ); ?>">Shop All <?php mg_icon( 'arrow' ); ?></a>
    </dialog>
    <?php
    mg_dialog_start( 'mg-menu', 'Menu' );
    ?>
        <nav class="mg-links" aria-label="Mobile">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <a href="<?php echo esc_url( mg_shop() ); ?>">Shop All</a>
            <a href="<?php echo esc_url( mg_shop( 'date' ) ); ?>">New Arrivals</a>
            <a href="<?php echo esc_url( mg_shop( 'popularity' ) ); ?>">Best Sellers</a>
            <?php mg_category_links(); ?>
            <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">My Account</a>
            <button type="button" data-dialog="mg-favorites">Wishlist</button>
            <?php endif; ?>
            <button type="button" data-dialog="mg-guide">How to Order</button>
        </nav>
    </dialog>
    <?php
    if ( ! class_exists( 'WooCommerce' ) ) return;
    mg_dialog_start( 'mg-search', 'Search Catalogue' );
    ?>
        <form method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
            <input name="s" type="search" aria-label="Search products" placeholder="Search for kurtis, dresses…" required autofocus>
            <input name="post_type" type="hidden" value="product">
            <button type="submit" class="mg-primary" aria-label="Search"><?php mg_icon( 'search' ); ?></button>
        </form>
        <div class="mg-filters"><?php mg_category_links(); ?></div>
    </dialog>
    <?php mg_dialog_start( 'mg-favorites', 'Your Wishlist' ); ?>
        <div class="mg-list" aria-live="polite"></div>
        <a class="mg-more" href="<?php echo esc_url( mg_shop() ); ?>">Explore Catalogue <?php mg_icon( 'arrow', 18 ); ?></a>
    </dialog>
    <?php
}
