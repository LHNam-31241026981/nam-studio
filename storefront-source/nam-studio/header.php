<?php
$nam_has_shop = function_exists( 'wc_get_cart_url' );
$nam_shop_url = $nam_has_shop ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$nam_about    = nam_studio_about_link();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main-content">Đến nội dung chính</a>
<header class="site-header">
    <div class="header-inner container">
        <a class="wordmark" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="NAM Studio, trang chủ">
            <span>NAM<span class="wordmark-dot">.</span></span><small>STUDIO</small>
        </a>
        <nav class="main-nav" aria-label="Điều hướng chính">
            <?php if ( $nam_has_shop ) : ?>
                <a href="<?php echo esc_url( $nam_shop_url ); ?>">Cửa hàng</a>
                <?php foreach ( nam_studio_catalog_terms() as $nam_item ) : ?>
                    <a href="<?php echo esc_url( $nam_item['url'] ); ?>"><?php echo esc_html( $nam_item['term']->name ); ?></a>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if ( $nam_about ) : ?>
                <a href="<?php echo esc_url( $nam_about ); ?>">Giới thiệu</a>
            <?php endif; ?>
        </nav>
        <?php if ( $nam_has_shop ) : ?>
            <div class="header-tools">
                <a class="account-link" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">Tài khoản</a>
                <a class="cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>">Giỏ hàng <?php echo nam_studio_cart_count(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
            </div>
        <?php endif; ?>
    </div>
    <?php if ( $nam_has_shop ) : ?>
        <div class="header-search">
            <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="container search-form">
                <label class="screen-reader-text" for="nam-product-search">Tìm sản phẩm</label>
                <input id="nam-product-search" name="s" type="search" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="Tìm áo, phụ kiện…">
                <input type="hidden" name="post_type" value="product">
                <button type="submit">Tìm kiếm</button>
            </form>
        </div>
    <?php endif; ?>
</header>
