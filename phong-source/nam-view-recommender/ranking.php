<?php

defined('ABSPATH') || exit;

const NVR_HALF_LIFE_DAYS = 7;

function nvr_product($id) {
    $product = wc_get_product($id);
    if (! $product || $product->is_type('variation') || $product->get_status() !== 'publish' ||
        ! in_array($product->get_catalog_visibility(), ['visible', 'catalog'], true) ||
        ! $product->is_in_stock() || get_post_field('post_password', $id) !== '') {
        return null;
    }
    return $product;
}

function nvr_taxonomy_ids($product) {
    return array_merge(
        array_map(static function ($id) { return 'category:' . $id; }, $product->get_category_ids()),
        array_map(static function ($id) { return 'tag:' . $id; }, $product->get_tag_ids())
    );
}

function nvr_catalog_page(array $args, $page) {
    return wc_get_products(array_merge([
        'status' => 'publish',
        'return' => 'ids',
        'orderby' => 'ID',
        'order' => 'ASC',
        'limit' => 100,
        'page' => $page,
    ], $args));
}

function nvr_catalog_matches($field, array $terms, array $exclude) {
    $getter = $field === 'product_category_id' ? 'get_category_ids' : 'get_tag_ids';
    $ids = [];
    for ($page = 1; ; ++$page) {
        $batch = nvr_catalog_page([$field => $terms, 'exclude' => $exclude], $page);
        foreach ($batch as $id) {
            $product = wc_get_product($id);
            if ($product && array_intersect($terms, $product->$getter())) {
                $ids[] = $id;
            }
        }
        if (count($batch) < 100) {
            return $ids;
        }
    }
}

function nvr_rank(array $products, array $history, array $co_views, array $source_terms, $now) {
    $maximum = 0;
    foreach ($products as $id => $product) {
        $maximum = max($maximum, (int) ($history[$id]->views ?? 0));
    }
    $rows = [];
    foreach ($products as $id => $product) {
        $last = isset($history[$id]) ? strtotime($history[$id]->latest . ' UTC') : 0;
        $terms = nvr_taxonomy_ids($product);
        $union = array_unique(array_merge($source_terms, $terms));
        $f = $maximum ? (int) ($history[$id]->views ?? 0) / $maximum : 0;
        $r = $last ? 2 ** (-max(0, $now - $last) / (NVR_HALF_LIFE_DAYS * DAY_IN_SECONDS)) : 0;
        $c = $co_views[$id] ?? 0;
        $s = $union ? count(array_intersect($source_terms, $terms)) / count($union) : 0;
        $score = 0.25 * $f + 0.25 * $r + 0.25 * $c + 0.25 * $s;
        $rows[] = compact('id', 'score', 'last', 'f', 'r', 'c', 's');
    }
    usort($rows, static function ($a, $b) {
        return ($b['score'] <=> $a['score']) ?: ($b['last'] <=> $a['last']) ?: ($a['id'] <=> $b['id']);
    });
    return $rows;
}

function nvr_fallback($source, array $ids, $limit) {
    $seen = array_fill_keys(array_merge([$source->get_id()], $ids), true);
    $collect = static function (array $candidates) use (&$ids, &$seen, $limit) {
        foreach ($candidates as $id) {
            if (count($ids) >= $limit) {
                break;
            }
            if (! isset($seen[$id])) {
                $seen[$id] = true;
                if (nvr_product($id)) {
                    $ids[] = $id;
                }
            }
        }
    };
    foreach (['product_category_id' => $source->get_category_ids(),
              'product_tag_id' => $source->get_tag_ids()] as $field => $terms) {
        if ($terms && count($ids) < $limit) {
            $collect(nvr_catalog_matches($field, $terms, array_keys($seen)));
        }
    }
    $manual = array_merge($source->get_upsell_ids(), $source->get_cross_sell_ids());
    sort($manual, SORT_NUMERIC);
    $collect($manual);
    $exclude = array_keys($seen);
    for ($page = 1; count($ids) < $limit; ++$page) {
        $batch = nvr_catalog_page(['exclude' => $exclude], $page);
        $collect($batch);
        if (count($batch) < 100) {
            break;
        }
    }
    return $ids;
}

function nvr_recommend($source_id, $user, $session, $now, $limit) {
    $source = nvr_product($source_id);
    if (! $source) {
        return ['items' => [], 'mode' => 'empty', 'scores' => []];
    }

    $bounds = nvr_history_bounds($now);
    $history = nvr_personal_history($user, $session, $bounds);
    $eligible_history = [];
    foreach (array_keys($history ?? []) as $id) {
        if ($id !== $source_id && ($product = nvr_product($id))) {
            $eligible_history[$id] = $product;
        }
    }
    $scores = [];
    if ($eligible_history && ($co = nvr_co_views($source_id, $bounds)) !== null) {
        $products = $eligible_history;
        $candidate_ids = array_keys($co);
        foreach (['product_category_id' => $source->get_category_ids(),
                  'product_tag_id' => $source->get_tag_ids()] as $field => $terms) {
            if ($terms) {
                $candidate_ids = array_merge($candidate_ids, nvr_catalog_matches($field, $terms, [$source_id]));
            }
        }
        foreach (array_unique($candidate_ids) as $id) {
            if ($id !== $source_id && ! isset($products[$id]) && ($product = nvr_product($id))) {
                $products[$id] = $product;
            }
        }
        $scores = nvr_rank($products, $history, $co, nvr_taxonomy_ids($source), $now);
    }
    $ids = array_column(array_slice($scores, 0, $limit), 'id');
    $count = count($ids);
    if ($count < $limit) {
        $ids = nvr_fallback($source, $ids, $limit);
    }
    $mode = $count ? ($count < count($ids) ? 'mixed' : 'personalized') : 'fallback';
    return ['items' => $ids, 'mode' => $ids ? $mode : 'empty', 'scores' => $scores];
}
