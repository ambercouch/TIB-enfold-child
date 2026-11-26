<?php if (!defined('ABSPATH') || !isset($resource) || !tib_portal_resource_allowed()) { return; } ?>
<article id="postID<?php echo esc_attr($resource['id']); ?>" class="c-document tib-resource-card">
    <header class="tib-resource-heading">
        <span class="tib-resource-symbol"><?php echo tib_portal_resource_icon($resource['type']); ?></span>
        <<?php echo $heading; ?> class="c-document__title"><?php echo esc_html($resource['title']); ?></<?php echo $heading; ?>>
    </header>
    <?php tib_portal_resource_metadata($resource); ?>
    <?php if ($resource['description'] !== '') : ?>
        <div class="c-document__body"><?php echo wp_kses_post(wpautop($resource['description'])); ?></div>
    <?php endif; ?>
    <?php if ($single && $resource['file']['type'] === 'image' && $resource['has_file']) : ?>
        <?php if ($resource['file']['preview']) : ?>
            <figure class="tib-resource-preview">
                <img src="<?php echo esc_url($resource['file']['url']); ?>" alt="<?php echo esc_attr($resource['title']); ?>" decoding="async">
                <figcaption hidden>Preview unavailable. Use View to open the original.</figcaption>
            </figure>
        <?php else : ?><p class="tib-resource-status">An image preview is unavailable.</p><?php endif; ?>
    <?php endif; ?>
    <div class="tib-resource-card-bottom"><?php tib_portal_resource_actions($resource, !$single); ?></div>
</article>
