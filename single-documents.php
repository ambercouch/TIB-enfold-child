<?php
if (!defined('ABSPATH')) { exit; }
if (!tib_portal_resource_allowed()) { nocache_headers(); wp_die('Not found.', '', array('response'=>404)); }
get_header();
?>
<div class="container_wrap container_wrap_first main_color">
    <div class="container">
        <main class="content av-content-full alpha units tib-resource-page">
            <?php while (have_posts()) : the_post();
                $resource = tib_portal_resource_data(get_the_ID());
                if (!$resource) { continue; }
                $listing = tib_portal_resource_listing(get_the_ID());
            ?>
            <?php
                $extra_content = apply_filters('the_content', get_the_content());
                $has_extra_content = tib_portal_resource_has_content($extra_content);
            ?>
            <header class="tib-resource-page-heading">
                <h1 id="resource-title"><?php echo esc_html($resource['title']); ?></h1>
                <nav aria-label="Resource navigation"><a class="tib-resource-back" href="<?php echo esc_url($listing['url']); ?>">&larr; Back to <?php echo esc_html($listing['title']); ?></a></nav>
            </header>
            <div class="tib-resource-layout<?php echo $has_extra_content ? ' tib-resource-layout--with-content' : ''; ?>">
                <?php if ($has_extra_content) : ?>
                    <div class="tib-resource-content"><?php echo $extra_content; ?></div>
                <?php endif; ?>
                <?php tib_portal_resource_card(get_the_ID(), 'h2', true); ?>
            </div>
            <?php endwhile; ?>
        </main>
    </div>
</div>
<?php get_footer(); ?>
