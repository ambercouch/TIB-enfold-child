<?php
if (!defined('ABSPATH')) { exit; }
if (!tib_portal_resource_allowed()) { return; }
$notice_id = get_the_ID();
$notice_types = wp_get_object_terms($notice_id, 'notice_type', array('fields'=>'slugs'));
$is_pinned = !is_wp_error($notice_types) && in_array('pinned', $notice_types, true);
?>
<article id="post-<?php echo esc_attr($notice_id); ?>" <?php post_class('l-post-list__item--staff-notice tib-notice' . ($is_pinned ? ' tib-notice--pinned' : '')); ?>>
    <?php if ($is_pinned) : ?>
        <p class="tib-notice-pin"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="m8 3 8 0-1 7 4 4H5l4-4-1-7ZM12 14v7"/></svg>Pinned</p>
    <?php else : ?>
        <p class="tib-notice-date">Published <time datetime="<?php echo esc_attr(get_the_date('c', $notice_id)); ?>"><?php echo esc_html(get_the_date('', $notice_id)); ?></time></p>
    <?php endif; ?>
    <header class="entry-header c-staff-notice__header">
        <h4 class="entry-title c-staff-notice__heading"><a href="<?php echo esc_url(get_permalink($notice_id)); ?>" class="c-staff-notice__link" rel="bookmark"><?php echo esc_html(get_the_title($notice_id)); ?></a></h4>
    </header>
    <?php if (has_post_thumbnail($notice_id)) : ?>
        <a href="<?php echo esc_url(get_permalink($notice_id)); ?>" class="tib-notice-image" aria-label="<?php echo esc_attr('Read notice: ' . get_the_title($notice_id)); ?>"><?php echo get_the_post_thumbnail($notice_id, 'medium_large'); ?></a>
    <?php endif; ?>
    <div class="tib-notice-summary"><?php echo wpautop(esc_html(wp_strip_all_tags(get_the_excerpt($notice_id)))); ?></div>
    <a class="tib-notice-more" href="<?php echo esc_url(get_permalink($notice_id)); ?>" aria-label="<?php echo esc_attr('Read notice: ' . get_the_title($notice_id)); ?>">Read notice <span aria-hidden="true">&rarr;</span></a>
</article>
