<?php

defined('ABSPATH') || exit;

const NVR_INTERACTION_TTL_SECONDS = 1800;
const NVR_INTERACTION_MAX_ITEMS = 12;

function nvr_interactions_table() {
    global $wpdb;

    return $wpdb->prefix . 'nvr_recommendation_events';
}

function nvr_install_interactions() {
    global $wpdb;

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = nvr_interactions_table();
    $collation = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        batch_id char(32) NOT NULL,
        source_product_id bigint(20) unsigned NOT NULL,
        recommended_product_id bigint(20) unsigned NOT NULL,
        position smallint(5) unsigned NOT NULL,
        mode varchar(16) NOT NULL,
        event_type varchar(16) NOT NULL,
        user_id bigint(20) unsigned DEFAULT NULL,
        session_id char(64) NOT NULL,
        occurred_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY batch_item_event (batch_id,position,event_type),
        KEY event_time (event_type,occurred_at),
        KEY source_time (source_product_id,occurred_at)
    ) $collation;");
}

function nvr_interaction_session_hash($session) {
    return hash_hmac('sha256', 'nvr-interaction-session:' . $session, wp_salt('auth'));
}

function nvr_interaction_cookie_session() {
    $cookie = $_COOKIE['nvr_view_session'] ?? '';
    if (!is_string($cookie) || !preg_match('/\A([0-9a-f]{32})\.([0-9a-f]{64})\z/', $cookie, $parts)) {
        return '';
    }

    $signature = hash_hmac('sha256', $parts[1], wp_salt('auth'));
    return hash_equals($signature, $parts[2]) ? $parts[1] : '';
}

function nvr_issue_interaction_token($source_id, array $ids, $mode, $user_id, $session, $now) {
    $source_id = (int) $source_id;
    $ids = array_values(array_map('intval', $ids));
    if ($source_id < 1 || !$ids || count($ids) > NVR_INTERACTION_MAX_ITEMS ||
        min($ids) < 1 || count(array_unique($ids)) !== count($ids) ||
        in_array($source_id, $ids, true) ||
        !in_array($mode, ['fallback', 'personalized', 'mixed'], true) ||
        !is_string($session) || !preg_match('/\A[0-9a-f]{32}\z/', $session)) {
        return '';
    }

    $claims = [
        'batch' => bin2hex(random_bytes(16)),
        'source' => $source_id,
        'ids' => $ids,
        'mode' => $mode,
        'user' => (int) $user_id,
        'session' => nvr_interaction_session_hash($session),
        'expires' => (int) $now + NVR_INTERACTION_TTL_SECONDS,
    ];
    $encoded = rtrim(strtr(base64_encode(wp_json_encode($claims)), '+/', '-_'), '=');
    $signature = hash_hmac('sha256', 'nvr-interaction-token:' . $encoded, wp_salt('auth'));

    return $encoded . '.' . $signature;
}

function nvr_verify_interaction_token($token, $user_id, $session, $now) {
    if ($session === '' || strlen($token) > 2048 ||
        !preg_match('/\A([A-Za-z0-9_-]+)\.([0-9a-f]{64})\z/', $token, $parts)) {
        return null;
    }

    $signature = hash_hmac('sha256', 'nvr-interaction-token:' . $parts[1], wp_salt('auth'));
    if (!hash_equals($signature, $parts[2])) {
        return null;
    }

    $decoded = base64_decode(strtr($parts[1], '-_', '+/'), true);
    $claims = $decoded === false ? null : json_decode($decoded, true);
    if (!is_array($claims) || ($claims['expires'] ?? 0) <= $now ||
        ($claims['user'] ?? null) !== $user_id ||
        !hash_equals(nvr_interaction_session_hash($session), $claims['session'] ?? '')) {
        return null;
    }

    return $claims;
}

function nvr_store_interaction(array $claims, $event_type, $position, $product_id, $now) {
    global $wpdb;

    $table = nvr_interactions_table();
    $previous = $wpdb->suppress_errors(true);
    try {
        $inserted = $wpdb->insert($table, [
            'batch_id' => $claims['batch'],
            'source_product_id' => $claims['source'],
            'recommended_product_id' => $product_id,
            'position' => $position,
            'mode' => $claims['mode'],
            'event_type' => $event_type,
            'user_id' => $claims['user'] ?: null,
            'session_id' => $claims['session'],
            'occurred_at' => gmdate('Y-m-d H:i:s', $now),
        ], ['%s', '%d', '%d', '%d', '%s', '%s', '%d', '%s', '%s']);
        if ($inserted === 1) {
            return true;
        }

        // A simultaneous or retried request may already have recorded this event.
        $id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE batch_id = %s AND position = %d AND event_type = %s",
            $claims['batch'], $position, $event_type
        ));
        return $id !== null;
    } finally {
        $wpdb->suppress_errors($previous);
    }
}

function nvr_interaction_request() {
    nocache_headers();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_send_json_error(null, 405);
    }

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $site = wp_parse_url(home_url('/'));
    $site_origin = $site['scheme'] . '://' . $site['host'] . (isset($site['port']) ? ':' . $site['port'] : '');
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site' ||
        ($origin !== '' && $origin !== $site_origin)) {
        wp_send_json_error(null, 403);
    }

    $token = isset($_POST['token']) && is_string($_POST['token']) ? wp_unslash($_POST['token']) : '';
    $event_type = isset($_POST['event_type']) && is_string($_POST['event_type']) ? wp_unslash($_POST['event_type']) : '';
    $raw_position = isset($_POST['position']) && is_string($_POST['position']) ? wp_unslash($_POST['position']) : '';
    $raw_product = isset($_POST['product_id']) && is_string($_POST['product_id']) ? wp_unslash($_POST['product_id']) : '';
    $position = filter_var($raw_position, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => NVR_INTERACTION_MAX_ITEMS],
    ]);
    $product_id = filter_var($raw_product, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$position || !$product_id || !in_array($event_type, ['impression', 'click'], true)) {
        wp_send_json_error(null, 400);
    }

    $session = nvr_interaction_cookie_session();
    $user_id = (int) get_current_user_id();
    $now = time();
    $claims = nvr_verify_interaction_token($token, $user_id, $session, $now);
    if (!$claims || ($claims['ids'][$position - 1] ?? null) !== $product_id) {
        wp_send_json_error(null, 403);
    }

    // Clicking a genuine rendered card also demonstrates that it was visible.
    if ($event_type === 'click' && !nvr_store_interaction($claims, 'impression', $position, $product_id, $now)) {
        wp_send_json_error(null, 503);
    }
    if (!nvr_store_interaction($claims, $event_type, $position, $product_id, $now)) {
        wp_send_json_error(null, 503);
    }

    wp_send_json_success(['recorded' => true]);
}

add_action('wp_ajax_nvr_interaction', 'nvr_interaction_request');
add_action('wp_ajax_nopriv_nvr_interaction', 'nvr_interaction_request');
