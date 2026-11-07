<?php
/** Native catalog routes, used only while WooCommerce is inactive. */
get_header();
?>
<div id="main-content">
<?php
$catalog_header = '';
if (is_tax()) {
    ob_start();
    \Theme\Front::getInstance()->categoryHeader();
    $catalog_header = ob_get_clean();
    echo $catalog_header;
}
?>
<main class="container chx-catalog-page">
<?php if (is_singular('product')) : while (have_posts()) : the_post(); ?>
    <nav aria-label="Breadcrumb"><a href="<?php echo esc_url(get_post_type_archive_link('product')); ?>"><?php esc_html_e('Catalog', 'cabothouse'); ?></a></nav>
    <article class="chx-catalog-item">
        <?php echo \Theme\Service\Catalog::images(get_the_ID()); ?>
        <div><h1><?php the_title(); ?></h1>
            <?php echo \Theme\Service\Catalog::description(get_the_ID()); ?>
            <?php echo get_the_term_list(get_the_ID(), 'product_cat', '<p>', ', ', '</p>'); ?>
            <div class="chx-catalog-inquiry">
                <?php if (shortcode_exists('gravityform')) : ?>
                    <?php echo do_shortcode('[gravityform id="25" title="true"]'); ?>
                <?php else : ?>
                    <p><a href="<?php echo esc_url(home_url('/contactus/')); ?>"><?php esc_html_e('Ask a designer about this piece', 'cabothouse'); ?></a></p>
                <?php endif; ?>
            </div>
        </div>
    </article>
<?php endwhile; else : ?>
    <?php if (!trim($catalog_header)) : ?><h1><?php echo esc_html(is_tax() ? single_term_title('', false) : __('Catalog', 'cabothouse')); ?></h1>
    <?php if (is_tax()) { echo apply_filters('the_content', get_queried_object()->description); } endif; ?>
    <?php if (is_tax('product_brand')) :
        $manufacturer = \Theme\Service\ShadowTaxonomy::getByTaxonomy('product_brand')->getPost(get_queried_object_id());
        if ($manufacturer && $manufacturer->post_status === 'publish') : ?>
            <p><a href="<?php echo esc_url(get_permalink($manufacturer)); ?>"><?php esc_html_e('Explore this manufacturer', 'cabothouse'); ?></a></p>
        <?php endif;
    endif; ?>
    <?php if (!have_posts()) : ?>
        <p><a href="<?php echo esc_url(home_url('/all-brands/')); ?>"><?php esc_html_e('Explore our brands', 'cabothouse'); ?></a> · <a href="<?php echo esc_url(home_url('/contactus/')); ?>"><?php esc_html_e('Ask a designer for more options', 'cabothouse'); ?></a></p>
    <?php endif; ?>
    <div class="chx-catalog-grid">
        <?php while (have_posts()) : the_post(); ?>
            <article><a href="<?php the_permalink(); ?>"><?php the_post_thumbnail('medium_large'); ?><h2><?php the_title(); ?></h2></a></article>
        <?php endwhile; ?>
    </div>
    <?php the_posts_pagination(); ?>
<?php endif; ?>
</main></div>
<?php get_footer(); ?>
