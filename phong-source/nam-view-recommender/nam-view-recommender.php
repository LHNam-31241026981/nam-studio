<?php
/**
 * Plugin Name: NAM View Recommender
 * Description: Gợi ý sản phẩm WooCommerce dựa trên lịch sử xem.
 * Version: 1.1.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: Trần Hữu Tuấn Bằng
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/history.php';
require_once __DIR__ . '/ranking.php';
require_once __DIR__ . '/phong-events.php';

register_activation_hook(__FILE__, function () {
    nvr_install_history();
    nvr_install_interactions();
});

add_action('wp_enqueue_scripts', function () {
    if (! function_exists('is_product') || ! is_product()) {
        return;
    }
    $id = get_queried_object_id();
    if (! nvr_product($id)) {
        return;
    }
    wp_enqueue_script('nam-view-recommender', plugins_url('product.js', __FILE__), [], '1.1.0', true);
    wp_enqueue_style('nam-view-recommender', plugins_url('product.css', __FILE__), [], '1.1.0');
    wp_localize_script('nam-view-recommender', 'namViewRecommender', [
        'url' => admin_url('admin-ajax.php', 'relative'),
        'id' => $id,
        'token' => nvr_product_token($id),
    ]);
});

add_action('woocommerce_after_single_product_summary', function () {
    echo '<div id="nam-view-recommendations" hidden></div>';
}, 25);

function nvr_product_token($id) {
    return hash_hmac('sha256', 'nvr-view:' . $id, wp_salt('auth'));
}

function nvr_render_recommendations(array $ids) {
    if (! $ids) {
        return '';
    }
    ob_start();
    ?>
    <section class="nvr-recommendations related products" aria-labelledby="nvr-title">
        <h2 id="nvr-title">Sản phẩm gợi ý</h2>
        <ul class="products columns-4">
            <?php foreach ($ids as $index => $id) :
                $product = wc_get_product($id);
                if (! $product) {
                    continue;
                }
                ?>
                <li class="product nvr-card" data-nvr-product="<?php echo esc_attr($id); ?>" data-nvr-position="<?php echo esc_attr($index + 1); ?>">
                    <a class="woocommerce-LoopProduct-link woocommerce-loop-product__link nvr-card-link" href="<?php echo esc_url($product->get_permalink()); ?>">
                        <?php echo wp_kses_post($product->get_image('woocommerce_thumbnail')); ?>
                        <h3 class="woocommerce-loop-product__title"><?php echo esc_html($product->get_name()); ?></h3>
                        <span class="price"><?php echo wp_kses_post($product->get_price_html()); ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php
    return ob_get_clean();
}

function nvr_view_request() {
    nocache_headers();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_send_json_error(null, 405);
    }
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
        wp_send_json_error(null, 403);
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $site = wp_parse_url(home_url('/'));
    $site_origin = $site['scheme'] . '://' . $site['host'] . (isset($site['port']) ? ':' . $site['port'] : '');
    if ($origin !== '' && $origin !== $site_origin) {
        wp_send_json_error(null, 403);
    }
    $raw_id = isset($_POST['product_id']) && is_string($_POST['product_id']) ? wp_unslash($_POST['product_id']) : '';
    $id = filter_var($raw_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $token = isset($_POST['token']) && is_string($_POST['token']) ? wp_unslash($_POST['token']) : '';
    if (! $id || ! hash_equals(nvr_product_token($id), $token)) {
        wp_send_json_error(null, 403);
    }
    if (! function_exists('wc_get_product') || ! nvr_product($id)) {
        wp_send_json_error(null, 404);
    }

    $session = nvr_session();
    $user = get_current_user_id();
    $now = time();
    $limit = max(1, min(12, (int) apply_filters('nvr_recommendation_limit', 4)));
    $result = nvr_recommend($id, $user, $session, $now, $limit);
    $recorded = nvr_record_view($id, $user, $session, $now);
    if ($recorded === false) {
        do_action('nvr_history_write_failed', $id);
    }

    wp_send_json_success([
        'ids' => $result['items'],
        'mode' => $result['mode'],
        'html' => nvr_render_recommendations($result['items']),
        'interaction_token' => nvr_issue_interaction_token($id, $result['items'], $result['mode'], $user, $session, $now),
    ]);
}

add_action('wp_ajax_nvr_view', 'nvr_view_request');
add_action('wp_ajax_nopriv_nvr_view', 'nvr_view_request');
