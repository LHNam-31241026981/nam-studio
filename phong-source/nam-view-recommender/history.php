<?php

defined('ABSPATH') || exit;

const NVR_HISTORY_DAYS = 30;
const NVR_DUPLICATE_SECONDS = 30;

function nvr_history_table() {
    global $wpdb;
    return $wpdb->prefix . 'nvr_product_views';
}

function nvr_install_history() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = nvr_history_table();
    $collation = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        product_id bigint(20) unsigned NOT NULL,
        user_id bigint(20) unsigned DEFAULT NULL,
        session_id varchar(64) NOT NULL,
        viewed_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY session_product_time (session_id,product_id,viewed_at),
        KEY user_time (user_id,viewed_at),
        KEY product_time_session (product_id,viewed_at,session_id),
        KEY session_time_product (session_id,viewed_at,product_id)
    ) $collation;");
}

function nvr_session() {
    $name = 'nvr_view_session';
    $cookie = isset($_COOKIE[$name]) && is_string($_COOKIE[$name]) ? $_COOKIE[$name] : '';
    $parts = explode('.', $cookie, 2);
    $id = $parts[0];
    if (! preg_match('/\A[0-9a-f]{32}\z/', $id) ||
        ! hash_equals(hash_hmac('sha256', $id, wp_salt('auth')), $parts[1] ?? '')) {
        $id = bin2hex(random_bytes(16));
    }

    setcookie($name, $id . '.' . hash_hmac('sha256', $id, wp_salt('auth')), [
        'expires' => time() + 30 * MINUTE_IN_SECONDS,
        'path' => COOKIEPATH ?: '/',
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    return $id;
}

function nvr_record_view($product, $user, $session, $now) {
    global $wpdb;
    $table = nvr_history_table();
    // NULLIF keeps anonymous views distinct from WordPress account IDs.
    // The inclusive lower bound leaves exactly 30 seconds admissible.
    return $wpdb->query($wpdb->prepare(
        "INSERT INTO $table (product_id, user_id, session_id, viewed_at)
         SELECT %d, NULLIF(%d, 0), %s, %s
         WHERE NOT EXISTS (
            SELECT 1 FROM $table WHERE session_id = %s AND product_id = %d AND viewed_at >= %s
         )",
        $product, $user, $session, gmdate('Y-m-d H:i:s', $now),
        $session, $product, gmdate('Y-m-d H:i:s', $now - NVR_DUPLICATE_SECONDS + 1)
    ));
}

function nvr_history_bounds($now) {
    return [gmdate('Y-m-d H:i:s', $now - NVR_HISTORY_DAYS * DAY_IN_SECONDS),
        gmdate('Y-m-d H:i:s', $now)];
}

function nvr_personal_history($user, $session, array $bounds) {
    global $wpdb;
    $table = nvr_history_table();
    if ($user) {
        $owner = $wpdb->prepare('(user_id = %d OR (user_id IS NULL AND session_id = %s))', $user, $session);
    } else {
        $owner = $wpdb->prepare('(user_id IS NULL AND session_id = %s)', $session);
    }
    $period = $wpdb->prepare('viewed_at >= %s AND viewed_at < %s', ...$bounds);
    $rows = $wpdb->get_results(
        "SELECT product_id, COUNT(*) AS views, MAX(viewed_at) AS latest
         FROM $table WHERE $period AND $owner GROUP BY product_id",
        OBJECT_K
    );
    return $wpdb->last_error ? null : $rows;
}

function nvr_co_views($source, array $bounds) {
    global $wpdb;
    $table = nvr_history_table();
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(DISTINCT session_id) FROM $table
         WHERE product_id = %d AND viewed_at >= %s AND viewed_at < %s",
        $source, ...$bounds
    ));
    if ($wpdb->last_error) {
        return null;
    }
    if (! $count) {
        return [];
    }
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT candidate.product_id, COUNT(DISTINCT candidate.session_id) AS sessions
         FROM $table AS candidate INNER JOIN $table AS source
           ON source.session_id = candidate.session_id
         WHERE source.product_id = %d AND source.viewed_at >= %s AND source.viewed_at < %s
           AND candidate.product_id <> %d AND candidate.viewed_at >= %s AND candidate.viewed_at < %s
         GROUP BY candidate.product_id",
        ...array_merge([$source], $bounds, [$source], $bounds)
    ), OBJECT_K);
    if ($wpdb->last_error) {
        return null;
    }
    return array_map(static function ($row) use ($count) {
        return (int) $row->sessions / (int) $count;
    }, $rows);
}
