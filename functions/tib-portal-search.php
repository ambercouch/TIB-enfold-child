<?php
/** Associates Portal document-title search. No browser-controlled queries, types or templates. */
defined('ABSPATH') || exit;

function tib_portal_search_normalize($text) {
    return trim(preg_replace('/[\s\p{Z}]+/u', ' ', $text));
}

function tib_portal_search_title($title) {
    $title = html_entity_decode(wp_strip_all_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return tib_portal_search_normalize(preg_replace('/^\s*DEMO\s*[—–:-]\s*/iu', '', $title));
}

/** Complete words, except that the final word may be a prefix. Punctuation stays literal. */
function tib_portal_search_rank($title, $phrase) {
    $title = tib_portal_search_title($title);
    $phrase = tib_portal_search_normalize($phrase);
    if ($phrase === '') { return null; }
    $words = explode(' ', $phrase);
    foreach ($words as $index => $word) {
        $left = preg_match('/^[\p{L}\p{N}\p{M}]/u', $word) ? '(?<![\p{L}\p{N}\p{M}])' : '';
        $right = $index < count($words) - 1 && preg_match('/[\p{L}\p{N}\p{M}]$/u', $word) ? '(?![\p{L}\p{N}\p{M}])' : '';
        if (!preg_match('~' . $left . preg_quote($word, '~') . $right . '~iu', $title)) { return null; }
    }
    // Apply the same word boundaries to phrase matches, so "end" cannot match "weekend".
    $parts = array();
    foreach ($words as $index => $word) {
        $right = $index < count($words) - 1 && preg_match('/[\p{L}\p{N}\p{M}]$/u', $word) ? '(?![\p{L}\p{N}\p{M}])' : '';
        $parts[] = preg_quote($word, '~') . $right;
    }
    $phrase_pattern = implode(' ', $parts);
    if (preg_match('~^' . $phrase_pattern . '~iu', $title)) { return 1; }
    $left = preg_match('/^[\p{L}\p{N}\p{M}]/u', $words[0]) ? '(?<![\p{L}\p{N}\p{M}])' : '';
    return preg_match('~' . $left . $phrase_pattern . '~iu', $title) ? 2 : 3;
}

/** Pure selection/ranking also permits isolated fixtures without creating WordPress records. */
function tib_portal_search_select($rows, $phrase, $resolve = 'tib_portal_resource_data') {
    $ranked = array();
    foreach ($rows as $row) {
        $rank = tib_portal_search_rank($row->post_title, $phrase);
        if ($rank !== null) { $ranked[] = array('row'=>$row, 'rank'=>$rank, 'title'=>mb_strtolower(tib_portal_search_title($row->post_title), 'UTF-8')); }
    }
    usort($ranked, function ($a, $b) {
        return ($a['rank'] <=> $b['rank']) ?: (strcmp($a['title'], $b['title']) ?: ((int) $a['row']->ID <=> (int) $b['row']->ID));
    });
    $results = array();
    foreach ($ranked as $item) {
        $resource = call_user_func($resolve, (int) $item['row']->ID);
        $url = tib_portal_resource_destination($resource);
        if ($url === '') { continue; }
        $results[] = array('title'=>html_entity_decode($resource['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'url'=>$url);
        if (count($results) === 4) { break; }
    }
    return $results;
}

function tib_portal_search_results($query) {
    if (!tib_portal_resource_allowed()) { return new WP_Error('tib_portal_search_forbidden', 'Search unavailable.', array('status'=>403)); }
    if (!is_string($query) || wp_check_invalid_utf8($query) !== $query || mb_strlen($query, 'UTF-8') > 120) {
        return new WP_Error('tib_portal_search_invalid', 'Invalid search.', array('status'=>400));
    }
    $phrase = tib_portal_search_normalize($query);
    if ($phrase === '') { return array(); }
    global $wpdb;
    $clauses = array(); $values = array('documents', 'publish');
    foreach (explode(' ', $phrase) as $word) {
        $clauses[] = 'LOWER(post_title) LIKE LOWER(%s)';
        $values[] = '%' . $wpdb->esc_like($word) . '%';
    }
    // No early LIMIT: destination-less candidates must not consume one of the four results.
    $sql = "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s AND " . implode(' AND ', $clauses);
    return tib_portal_search_select($wpdb->get_results($wpdb->prepare($sql, $values)), $phrase);
}

add_action('rest_api_init', function () {
    register_rest_route('tib-portal/v1', '/document-search', array(
        'methods'=>'GET',
        'permission_callback'=>function () {
            return tib_portal_resource_allowed() ? true : new WP_Error('tib_portal_search_forbidden', 'Search unavailable.', array('status'=>403));
        },
        'callback'=>function ($request) {
            if (array_diff(array_keys($request->get_params()), array('q'))) { return new WP_Error('tib_portal_search_invalid', 'Invalid search.', array('status'=>400)); }
            $results = tib_portal_search_results($request->get_param('q'));
            return is_wp_error($results) ? $results : new WP_REST_Response(array('results'=>$results));
        }
    ));
});
add_filter('rest_post_dispatch', function ($response, $server, $request) {
    if ($request->get_route() === '/tib-portal/v1/document-search') {
        $response->header('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
        $response->header('X-Robots-Tag', 'noindex');
        $response->header('CF-Edge-Cache', 'no-cache');
    }
    return $response;
}, 100, 3);

function tib_portal_search_markup() {
    if (!tib_portal_resource_allowed()) { return ''; }
    return '<section class="tib-portal-search" role="search" aria-label="Associates Portal documents" data-endpoint="' . esc_url(rest_url('tib-portal/v1/document-search')) . '" data-nonce="' . esc_attr(wp_create_nonce('wp_rest')) . '">'
        . '<p id="tib-portal-search-label" class="tib-portal-search__subtitle">Search the Associates Portal</p>'
        . '<p id="tib-portal-search-hint" class="tib-portal-search__hint">Search document titles across all portal categories.</p>'
        . '<div class="tib-portal-search__row"><span class="tib-portal-search__prompt">Search all documents</span>'
        . '<div id="tib-portal-search-field" class="tib-portal-search__field" hidden><input type="search" id="tib-portal-search-input" role="combobox" aria-labelledby="tib-portal-search-label" placeholder="Type a document title…" aria-autocomplete="list" aria-haspopup="listbox" aria-expanded="false" aria-controls="tib-portal-search-results" aria-describedby="tib-portal-search-hint tib-portal-search-status" autocomplete="off" maxlength="120"></div>'
        . '<button type="button" class="tib-portal-search__toggle" aria-label="Open document search" aria-expanded="false" aria-controls="tib-portal-search-field">'
        . '<svg class="tib-portal-search__open-icon" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg>'
        . '<svg class="tib-portal-search__close-icon" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>'
        . '<ul id="tib-portal-search-results" role="listbox" aria-label="Matching documents" hidden></ul>'
        . '<p id="tib-portal-search-status" class="tib-portal-search__status" role="status" aria-live="polite" aria-atomic="true"></p></section>';
}
add_filter('the_content', function ($content) {
    if (!is_page(8308) || (int) get_the_ID() !== 8308 || !tib_portal_resource_allowed()) { return $content; }
    // The first divider follows the homepage introduction; keep browsing/notices below it.
    return preg_replace_callback('~<hr\b[^>]*>~', function ($match) {
        return tib_portal_search_markup() . $match[0];
    }, $content, 1);
}, 20);
add_action('wp_enqueue_scripts', function () {
    if (is_page(8308) && tib_portal_resource_allowed()) {
        $path = get_stylesheet_directory() . '/assets/js/portal-search.js';
        wp_enqueue_script('tib-portal-search', get_stylesheet_directory_uri() . '/assets/js/portal-search.js', array(), (string) filemtime($path), true);
    }
});
