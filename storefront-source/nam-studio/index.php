<?php get_header(); ?>
<main id="main-content" class="site-main container page-shell">
    <?php if ( have_posts() ) : ?>
        <?php while ( have_posts() ) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <h1 class="page-title">
                    <?php if ( is_singular() ) : ?>
                        <?php the_title(); ?>
                    <?php else : ?>
                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                    <?php endif; ?>
                </h1>
                <div class="entry-content">
                    <?php the_content(); ?>
                    <?php wp_link_pages(); ?>
                </div>
            </article>
        <?php endwhile; ?>
        <?php the_posts_navigation(); ?>
    <?php else : ?>
        <h1 class="page-title">Không tìm thấy nội dung</h1>
        <p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Về trang chủ</a></p>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
