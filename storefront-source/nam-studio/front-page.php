<?php
get_header();

$nam_has_shop = function_exists( 'wc_get_products' );
$nam_products = array();
$nam_hero     = null;
$nam_terms    = nam_studio_catalog_terms();

if ( $nam_has_shop ) {
    $nam_query = array(
        'status'     => 'publish',
        'visibility' => 'catalog',
        'limit'      => 8,
        'orderby'    => 'date',
        'order'      => 'DESC',
    );
    $nam_products = wc_get_products( $nam_query + array( 'featured' => true ) );
    if ( ! $nam_products ) {
        $nam_products = wc_get_products( $nam_query );
    }
    foreach ( $nam_products as $nam_product ) {
        if ( $nam_product->get_image_id() ) {
            $nam_hero = $nam_product;
            break;
        }
    }
}
?>
<main id="main-content" class="site-main">
    <section class="container hero">
        <div class="hero-copy">
            <h1>Trang phục<br>mỗi ngày<span>.</span></h1>
            <p>Áo thun, áo khoác và phụ kiện dễ phối, dành cho tủ đồ hằng ngày.</p>
            <?php if ( $nam_has_shop ) : ?>
                <a class="studio-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Khám phá cửa hàng <span aria-hidden="true">↗</span></a>
            <?php endif; ?>
        </div>
        <?php if ( $nam_hero ) : ?>
            <a class="hero-image" href="<?php echo esc_url( $nam_hero->get_permalink() ); ?>">
                <?php echo wp_get_attachment_image( $nam_hero->get_image_id(), 'large', false, array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?>
                <span class="hero-caption"><?php echo esc_html( $nam_hero->get_name() ); ?> <span aria-hidden="true">↗</span></span>
            </a>
        <?php endif; ?>
    </section>
    <?php if ( $nam_terms ) : ?>
        <section class="container home-section" aria-labelledby="nam-collections">
            <h2 id="nam-collections">Mua theo danh mục</h2>
            <div class="category-grid">
                <?php foreach ( $nam_terms as $nam_item ) :
                    $nam_term = $nam_item['term'];
                    $nam_image_id = (int) get_term_meta( $nam_term->term_id, 'thumbnail_id', true );
                    ?>
                    <a class="category-card" href="<?php echo esc_url( $nam_item['url'] ); ?>">
                        <?php if ( $nam_image_id ) : ?>
                            <?php echo wp_get_attachment_image( $nam_image_id, 'woocommerce_thumbnail', false, array( 'alt' => '' ) ); ?>
                        <?php endif; ?>
                        <span class="category-name"><?php echo esc_html( $nam_term->name ); ?> <span aria-hidden="true">↗</span></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if ( $nam_products ) : ?>
        <section class="container home-section home-products woocommerce" aria-labelledby="nam-products">
            <div class="section-heading">
                <h2 id="nam-products">Sản phẩm nổi bật</h2>
                <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Xem tất cả <span aria-hidden="true">↗</span></a>
            </div>
            <?php
            wc_set_loop_prop( 'columns', 4 );
            woocommerce_product_loop_start();
            foreach ( $nam_products as $nam_product ) {
                $nam_post = get_post( $nam_product->get_id() );
                if ( ! $nam_post instanceof WP_Post ) {
                    continue;
                }
                $GLOBALS['post'] = $nam_post;
                setup_postdata( $nam_post );
                wc_get_template_part( 'content', 'product' );
            }
            woocommerce_product_loop_end();
            wp_reset_postdata();
            wc_reset_loop();
            ?>
        </section>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
