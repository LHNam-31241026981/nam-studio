<?php
/**
 * NAM Studio theme setup.
 */

defined( 'ABSPATH' ) || exit;

function nam_studio_setup() {
    load_theme_textdomain( 'nam-studio', get_template_directory() . '/languages' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    add_theme_support( 'woocommerce', array(
        'thumbnail_image_width' => 440,
        'single_image_width'    => 720,
        'product_grid'          => array( 'default_columns' => 4, 'default_rows' => 3 ),
    ) );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'nam_studio_setup' );

function nam_studio_assets() {
    $style_path = get_stylesheet_directory() . '/style.css';
    wp_enqueue_style( 'nam-studio', get_stylesheet_uri(), array(), (string) filemtime( $style_path ) );
    if ( class_exists( 'WooCommerce' ) ) {
        wp_enqueue_script( 'wc-cart-fragments' );
    }
}
add_action( 'wp_enqueue_scripts', 'nam_studio_assets', 20 );

function nam_studio_wc_open() {
    echo '<main id="main-content" class="site-main shop-shell container">';
}

function nam_studio_wc_close() {
    echo '</main>';
}

function nam_studio_woo_wrappers() {
    remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
    remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
    remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
    add_action( 'woocommerce_before_main_content', 'nam_studio_wc_open', 10 );
    add_action( 'woocommerce_after_main_content', 'nam_studio_wc_close', 10 );
}
add_action( 'after_setup_theme', 'nam_studio_woo_wrappers', 20 );

function nam_studio_catalog_terms() {
    if ( ! taxonomy_exists( 'product_cat' ) ) {
        return array();
    }

    $result = array();
    foreach ( array( 'ao-thun', 'ao-khoac', 'phu-kien' ) as $slug ) {
        $term = get_term_by( 'slug', $slug, 'product_cat' );
        if ( ! $term instanceof WP_Term ) {
            continue;
        }
        $link = get_term_link( $term );
        if ( ! is_wp_error( $link ) ) {
            $result[] = array( 'term' => $term, 'url' => $link );
        }
    }

    return $result;
}

function nam_studio_about_link() {
    $page = get_page_by_path( 'gioi-thieu' );
    return $page instanceof WP_Post && 'publish' === $page->post_status ? get_permalink( $page ) : '';
}

function nam_studio_cart_count() {
    $count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    return '<span class="cart-count">' . esc_html( number_format_i18n( $count ) ) . '</span>';
}

function nam_studio_cart_fragments( $fragments ) {
    $fragments['span.cart-count'] = nam_studio_cart_count();
    return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'nam_studio_cart_fragments' );

function nam_studio_related_title() {
    return 'Sản phẩm cùng danh mục';
}
add_filter( 'woocommerce_product_related_products_heading', 'nam_studio_related_title' );

function nam_studio_related_args( $args ) {
    $args['posts_per_page'] = 4;
    $args['columns']        = 4;
    return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'nam_studio_related_args' );
add_filter( 'woocommerce_product_related_posts_relate_by_tag', '__return_false' );

function nam_studio_cart_fragment_timeout( $params, $handle ) {
    if ( 'wc-cart-fragments' === $handle && is_array( $params ) ) {
        // Give the cart request time to complete on the local PHP runtime.
        $params['request_timeout'] = 20000;
    }
    return $params;
}
add_filter( 'woocommerce_get_script_data', 'nam_studio_cart_fragment_timeout', 10, 2 );
