<?php if (!defined('ABSPATH')) { exit; } ?>
<?php if (!empty($grouped_posts) && tib_portal_resource_allowed()) : ?>
    <?php foreach ($grouped_posts as $subtax_term => $term_posts) : ?>
        <h2 class="l-provision-documents__title"><?php echo esc_html($subtax_term); ?></h2>
        <div class="l-resources">
            <?php foreach ($term_posts as $subtax2_term => $posts) : ?>
                <section class="c-resource">
                    <h3 class="resource__title"><?php echo esc_html($subtax2_term); ?> Resources</h3>
                    <div class="resource__document">
                        <?php foreach ($posts as $document) { tib_portal_resource_card($document->ID, 'h4'); } ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
