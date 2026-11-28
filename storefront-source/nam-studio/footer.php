<footer class="site-footer">
    <div class="container footer-inner">
        <a class="wordmark" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="NAM Studio, trang chủ">
            <span>NAM<span class="wordmark-dot">.</span></span><small>STUDIO</small>
        </a>
        <p>Website thử nghiệm học phần • Dữ liệu sản phẩm mẫu</p>
        <?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
            <nav aria-label="Điều hướng cuối trang">
                <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Cửa hàng</a>
                <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">Tài khoản</a>
            </nav>
        <?php endif; ?>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
