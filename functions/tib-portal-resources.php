<?php
/** Shared presentation for the staff portal's existing documents CPT. */
if (!defined('ABSPATH')) { exit; }

function tib_portal_resource_allowed() {
    return function_exists('tib_staff_can_access') && tib_staff_can_access();
}

function tib_portal_resource_url($value) {
    if (!is_string($value) || trim($value) === '') { return ''; }
    $value = trim($value);
    if (strpos($value, '/') === 0 && strpos($value, '//') !== 0) { $value = home_url($value); }
    $scheme = strtolower((string) wp_parse_url($value, PHP_URL_SCHEME));
    return in_array($scheme, array('http', 'https'), true) ? esc_url_raw($value, array('http', 'https')) : '';
}

/** Keep the field's delivery URL: never substitute a public original/preview URL. */
function tib_portal_resource_file($value, $attachment_id = 0) {
    $array = is_array($value) ? $value : array();
    $attachment_id = absint($array['ID'] ?? $array['id'] ?? $attachment_id);
    if (is_numeric($value)) { $attachment_id = absint($value); }
    $url = tib_portal_resource_url($array['url'] ?? (is_string($value) ? $value : ''));
    if (!$url && $attachment_id && is_numeric($value)) { $url = tib_portal_resource_url(wp_get_attachment_url($attachment_id)); }
    if (!$attachment_id && $url) { $attachment_id = attachment_url_to_postid($url); }
    $path = $attachment_id ? get_attached_file($attachment_id) : '';
    $filename = $path ? wp_basename($path) : wp_basename((string) wp_parse_url($url, PHP_URL_PATH));
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $mime = $attachment_id ? (string) get_post_mime_type($attachment_id) : (string) ($array['mime_type'] ?? '');
    $informative_mime = $mime !== '' && $mime !== 'application/octet-stream';
    $image = $informative_mime ? strpos($mime, 'image/') === 0 : in_array($extension, array('jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'bmp', 'tif', 'tiff'), true);
    $mime_formats = array('application/pdf'=>'PDF', 'application/msword'=>'DOC',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'DOCX',
        'image/jpeg'=>'JPEG', 'image/png'=>'PNG', 'image/gif'=>'GIF', 'image/webp'=>'WEBP', 'image/avif'=>'AVIF',
        'image/svg+xml'=>'SVG', 'image/tiff'=>'TIFF', 'image/bmp'=>'BMP', 'text/plain'=>'TXT', 'text/csv'=>'CSV',
        'application/rtf'=>'RTF', 'application/zip'=>'ZIP');
    $format = $mime_formats[$mime] ?? strtoupper($extension);
    if ($informative_mime && !isset($mime_formats[$mime])) {
        $extension_type = wp_check_filetype($filename);
        if (!empty($extension_type['type']) && $extension_type['type'] !== $mime) { $format = ''; }
    }
    $local_path = is_string($path) && strpos($path, '://') === false ? $path : '';
    $uploads = wp_upload_dir();
    // Only call a missing local upload missing; external/protected delivery may be offloaded.
    $normal_upload = $url && strpos($url, trailingslashit($uploads['baseurl'])) === 0;
    if (!$local_path && $normal_upload) {
        $relative = rawurldecode(substr((string) wp_parse_url($url, PHP_URL_PATH), strlen((string) wp_parse_url(trailingslashit($uploads['baseurl']), PHP_URL_PATH))));
        if (strpos($relative, '..') === false) { $local_path = trailingslashit($uploads['basedir']) . $relative; }
    }
    $missing = $normal_upload && $local_path && !is_file($local_path);
    $available = $url !== '' && !$missing;
    $same_origin = $url && strtolower((string) wp_parse_url($url, PHP_URL_HOST)) === strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST))
        && wp_parse_url($url, PHP_URL_PORT) === wp_parse_url(home_url(), PHP_URL_PORT)
        && wp_parse_url($url, PHP_URL_SCHEME) === wp_parse_url(home_url(), PHP_URL_SCHEME);
    $preview = $image && ($informative_mime ? in_array($mime, array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif', 'image/svg+xml'), true) : in_array($extension, array('jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'), true));
    return array('id'=>$attachment_id, 'url'=>$url, 'type'=>$image ? 'image' : 'document', 'format'=>$format,
        'filename'=>$filename, 'available'=>$available, 'missing'=>(bool) $missing, 'same_origin'=>(bool) $same_origin,
        'preview'=>$available && $preview, 'size'=>$local_path && is_file($local_path) ? size_format(filesize($local_path)) : '');
}

/** Inspect the extra-content field without running shortcodes or content filters in listings. */
function tib_portal_resource_has_content($content) {
    $content = preg_replace('/<!--.*?-->|<(script|style)\b[^>]*>.*?<\/\1>/is', '', (string) $content);
    if (preg_match('/<(img|iframe|video|audio|embed|object|source)\b[^>]*\b(src|data)\s*=\s*[\"\'][^\"\']+|<svg\b[^>]*>.*?<(path|circle|rect|use)\b/is', $content)) { return true; }
    if (preg_match_all('/' . get_shortcode_regex() . '/s', $content, $shortcodes, PREG_SET_ORDER)) {
        foreach ($shortcodes as $shortcode) { if (shortcode_exists($shortcode[2]) && $shortcode[1] !== '[' && $shortcode[6] !== ']') { return true; } }
    }
    $text = html_entity_decode(wp_strip_all_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]+/u', '', $text) !== '';
}

function tib_portal_resource_hostname($url) {
    return preg_replace('/^www\./i', '', strtolower((string) wp_parse_url($url, PHP_URL_HOST)));
}

function tib_portal_resource_data($id) {
    if (!tib_portal_resource_allowed() || get_post_type($id) !== 'documents') { return false; }
    $upload = get_field('document_upload', $id);
    $raw = get_post_meta($id, 'document_upload', true);
    $file = tib_portal_resource_file($upload, is_numeric($raw) ? $raw : 0);
    $website = tib_portal_resource_url(get_field('document_link', $id));
    $has_file = !empty($upload) || !empty($raw);
    $type = $has_file ? $file['type'] : ($website ? 'website' : 'document');
    $labels = array('document'=>'Document', 'website'=>'Website', 'image'=>'Image');
    $metadata = array();
    foreach (array('document_type', 'provision', 'audience') as $taxonomy) {
        // Avoid empty per-object relationship caches primed by denied visitor lookups.
        $terms = wp_get_object_terms($id, $taxonomy);
        if (!is_wp_error($terms) && $terms) { foreach ($terms as $term) { $metadata[] = $term->name; } }
    }
    return array('id'=>(int) $id, 'title'=>wp_strip_all_tags(get_the_title($id)), 'description'=>(string) get_field('short_description', $id),
        'type'=>$type, 'label'=>$labels[$type], 'file'=>$file, 'has_file'=>$has_file, 'website'=>$website,
        'has_content'=>tib_portal_resource_has_content(get_post_field('post_content', $id, 'raw')),
        'metadata'=>array_values(array_unique($metadata)), 'permalink'=>get_permalink($id));
}

/** Shared primary destination: extra content, then website, then the existing usable file URL. */
function tib_portal_resource_destination($resource) {
    if (!$resource) { return ''; }
    $candidates = !empty($resource['has_content']) ? array($resource['permalink']) : array(
        $resource['website'] ?? '', !empty($resource['has_file']) && !empty($resource['file']['available']) ? $resource['file']['url'] : ''
    );
    foreach ($candidates as $candidate) {
        $url = tib_portal_resource_url($candidate);
        if ($url !== '' && wp_parse_url($url, PHP_URL_HOST)) { return $url; }
    }
    return '';
}

function tib_portal_resource_icon($type) {
    // Enfold's already-loaded Entypo font: doc-text, export and picture glyphs.
    $icons = array('document'=>'&#xe84b;', 'website'=>'&#xe835;', 'image'=>'&#xe80e;');
    return '<span class="tib-resource-icon" data-av_icon="' . ($icons[$type] ?? $icons['document']) . '" data-av_iconfont="entypo-fontello" aria-hidden="true"></span>';
}

function tib_portal_resource_metadata($resource) {
    $items = array($resource['label']);
    if ($resource['has_file'] && $resource['file']['format']) { $items[] = $resource['file']['format']; }
    if ($resource['has_file'] && $resource['file']['size']) { $items[] = $resource['file']['size']; }
    $items = array_merge($items, $resource['metadata']);
    if ($resource['website']) { $items[] = tib_portal_resource_hostname($resource['website']); }
    echo '<ul class="tib-resource-meta" aria-label="Resource information">';
    foreach ($items as $item) { echo '<li>' . esc_html($item) . '</li>'; }
    echo '</ul>';
}

function tib_portal_resource_actions($resource, $more_info = true) {
    $file = $resource['file']; $image = $file['type'] === 'image';
    echo '<div class="c-document__footer tib-resource-actions">';
    if ($more_info && !empty($resource['has_content'])) { echo '<a class="tib-resource-more" href="' . esc_url($resource['permalink']) . '" aria-label="' . esc_attr('More information about ' . $resource['title']) . '">More info</a>'; }
    if ($resource['has_file'] && $file['available']) {
        $view = $image ? 'View image' : 'View document';
        echo '<a href="' . esc_url($file['url']) . '" aria-label="' . esc_attr($view . ': ' . $resource['title']) . '">' . esc_html('View') . '</a>';
        if ($file['same_origin']) {
            $download = $image ? 'Download image' : 'Download file';
            // Same-origin browser hint only; do not invent download URLs or proxy remote files.
            echo '<a href="' . esc_url($file['url']) . '" download="' . esc_attr(sanitize_file_name($file['filename'])) . '" aria-label="' . esc_attr($download . ': ' . $resource['title']) . '">' . esc_html('Download') . '</a>';
        }
    }
    if ($resource['website']) { echo '<a href="' . esc_url($resource['website']) . '" rel="external" aria-label="' . esc_attr('Visit website: ' . $resource['title']) . '">Visit website</a>'; }
    echo '</div>';
    if ($resource['has_file'] && !$file['available']) { echo '<p class="tib-resource-status">The file is currently unavailable.</p>'; }
    elseif ($resource['has_file'] && !$file['same_origin']) { echo '<p class="tib-resource-status">External file: opens at its source website. Download availability depends on that host.</p>'; }
    elseif (!$resource['has_file'] && !$resource['website']) { echo '<p class="tib-resource-status">No file or website is available for this resource yet.</p>'; }
}

function tib_portal_resource_card($id, $heading = 'h3', $single = false) {
    $resource = tib_portal_resource_data($id);
    if (!$resource) { return; }
    $heading = in_array($heading, array('h2', 'h3', 'h4'), true) ? $heading : 'h3';
    include get_stylesheet_directory() . '/views/inc/resource-card.php';
}

function tib_portal_resource_listing($id) {
    $map = array('session-document'=>array('staff/documents', 'Session documents'), 'resource'=>array('staff/staff-resorces', 'Associates Resources'),
        'policy'=>array('staff/policies', 'Policies'), 'contract'=>array('staff/contracts', 'Contracts'));
    if (!tib_portal_resource_allowed()) { return array('url'=>home_url('/staff/'), 'title'=>'Associates Portal'); }
    $types = wp_get_object_terms($id, 'document_type', array('fields'=>'slugs'));
    foreach ($map as $term=>$listing) {
        if (!is_wp_error($types) && in_array($term, $types, true)) {
            $page = get_page_by_path($listing[0]);
            if ($page) { return array('url'=>get_permalink($page), 'title'=>$listing[1]); }
        }
    }
    return array('url'=>home_url('/staff/'), 'title'=>'Associates Portal');
}

function tib_portal_resource_preview_script() {
    if (is_singular('documents')) {
        $path = get_stylesheet_directory() . '/assets/js/resource-preview.js';
        wp_enqueue_script('tib-resource-preview', get_stylesheet_directory_uri() . '/assets/js/resource-preview.js', array(), (string) filemtime($path), true);
    }
}
add_action('wp_enqueue_scripts', 'tib_portal_resource_preview_script');
