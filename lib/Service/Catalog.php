<?php
namespace Theme\Service;

use Theme\Singleton;
use Theme\Taxonomy\Brand;

/** Native, read-only catalog for the site's existing non-purchasable products. */
class Catalog extends Singleton
{
    protected function __construct()
    {
        add_action('init', [$this, 'register'], 20);
        add_action('wp_enqueue_scripts', [$this, 'styles']);
        add_action('template_redirect', [$this, 'legacyBrandRedirect'], -10);
        add_filter('template_include', [$this, 'template'], 99);
        add_filter('pre_do_shortcode_tag', [$this, 'module'], 10, 4);
    }

    public static function enabled()
    {
        return !class_exists('WooCommerce');
    }

    public function register()
    {
        if (!self::enabled()) {
            return;
        }
        $permalinks = (array) get_option('woocommerce_permalinks', []);
        $shop = get_post((int) get_option('woocommerce_shop_page_id'));
        register_post_type('product', [
            'labels' => ['name' => __('Catalog', 'cabothouse'), 'singular_name' => __('Catalog item', 'cabothouse')],
            'public' => true,
            'show_in_rest' => true,
            'capability_type' => 'product',
            'map_meta_cap' => true,
            'has_archive' => $shop ? $shop->post_name : 'shop',
            'rewrite' => ['slug' => trim($permalinks['product_base'] ?? 'product', '/'), 'with_front' => false],
            'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
            'menu_icon' => 'dashicons-format-gallery',
        ]);
        foreach (['product_cat' => 'product-category', 'product_tag' => 'product-tag'] as $name => $base) {
            $key = $name === 'product_cat' ? 'category_base' : 'tag_base';
            register_taxonomy($name, 'product', [
                'capabilities' => ['manage_terms' => 'manage_product_terms', 'edit_terms' => 'edit_product_terms', 'delete_terms' => 'delete_product_terms', 'assign_terms' => 'assign_product_terms'],
                'label' => $name === 'product_cat' ? __('Catalog categories', 'cabothouse') : __('Catalog tags', 'cabothouse'),
                'public' => true, 'show_in_rest' => true, 'hierarchical' => $name === 'product_cat',
                'rewrite' => ['slug' => ($permalinks[$key] ?? '') ?: $base, 'with_front' => false, 'hierarchical' => true],
            ]);
        }
        register_taxonomy('product_visibility', 'product', ['public' => false, 'show_ui' => false]);
        foreach (['et_pb_shop', 'products', 'product_brand_thumbnails', 'woocommerce_cart', 'woocommerce_checkout', 'woocommerce_my_account',
                  'et_pb_wc_breadcrumb', 'et_pb_wc_cart_notice', 'et_pb_wc_images', 'et_pb_wc_title', 'et_pb_wc_rating', 'et_pb_wc_price',
                  'et_pb_wc_description', 'et_pb_wc_add_to_cart', 'et_pb_wc_meta', 'et_pb_wc_tabs', 'et_pb_wc_upsells', 'et_pb_wc_related_products'] as $tag) {
            if (!shortcode_exists($tag)) {
                add_shortcode($tag, function ($atts, $content = '', $tag = '') { return $this->render($tag, (array) $atts); });
            }
        }
    }

    public function legacyBrandRedirect()
    {
        if (!self::enabled() || is_preview() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            return;
        }
        $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
        if (in_array($path, ['brands', 'manufacturers', 'luxury-featured-brands'], true)) {
            wp_safe_redirect(home_url('/all-brands/'), 301, 'Cabot House catalog');
            exit;
        }
    }

    public function styles()
    {
        if (self::enabled()) {
            wp_enqueue_style('cabothouse-catalog', get_stylesheet_directory_uri() . '/catalog.css', [], \Theme\Theme::VERSION);
            // Match the original product layout; enqueue before the page header.
            if (is_singular('product') && function_exists('gravity_form_enqueue_scripts')) {
                gravity_form_enqueue_scripts(25, false);
            }
        }
    }

    public function template($template)
    {
        if (self::enabled() && (is_singular('product') || is_post_type_archive('product') || is_tax(['product_cat', 'product_tag', Brand::NAME]))) {
            return get_stylesheet_directory() . '/templates/catalog.php';
        }
        return $template;
    }

    public function module($return, $tag, $atts, $match)
    {
        if (self::enabled() && ($tag === 'et_pb_shop' || strpos($tag, 'et_pb_wc_') === 0)) {
            return $this->render($tag, (array) $atts);
        }
        return $return;
    }

    public static function description($id)
    {
        $content = get_post_field('post_content', $id);
        if (strpos($content, '[et_pb_wc_') !== false) {
            $content = get_post_meta($id, '_et_pb_old_content', true);
        }
        return apply_filters('the_content', $content);
    }

    public static function images($id)
    {
        $ids = array_filter(array_unique(array_merge([get_post_thumbnail_id($id)], explode(',', (string) get_post_meta($id, '_product_image_gallery', true)))));
        $html = '<div class="chx-catalog-images">';
        foreach ($ids as $image) {
            $html .= '<a href="' . esc_url(wp_get_attachment_url((int) $image)) . '">' . wp_get_attachment_image((int) $image, 'large') . '</a>';
        }
        return $html . '</div>';
    }

    public function grid($atts = [])
    {
        $args = ['post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => max(1, min(100, (int) ($atts['posts_number'] ?? $atts['limit'] ?? 12))),
                 'orderby' => in_array($atts['orderby'] ?? '', ['title', 'date', 'menu_order', 'ID'], true) ? $atts['orderby'] : 'date',
                 'order' => strtoupper($atts['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC'];
        $hidden = get_term_by('slug', 'exclude-from-catalog', 'product_visibility');
        if ($hidden) {
            $args['tax_query'][] = ['taxonomy' => 'product_visibility', 'terms' => [$hidden->term_id], 'operator' => 'NOT IN'];
        }
        if (!empty($atts['include_categories']) && $atts['include_categories'] !== 'all') {
            $args['tax_query'][] = ['taxonomy' => 'product_cat', 'terms' => array_map('absint', explode(',', $atts['include_categories']))];
        }
        if (!empty($atts['exclude'])) {
            $args['post__not_in'] = [(int) $atts['exclude']];
        }
        $query = new \WP_Query($args);
        $html = '<div class="chx-catalog-grid">';
        foreach ($query->posts as $item) {
            $html .= '<article><a href="' . esc_url(get_permalink($item)) . '">' . get_the_post_thumbnail($item, 'medium_large') . '<h2>' . esc_html(get_the_title($item)) . '</h2></a></article>';
        }
        return $html . '</div>';
    }

    public function brands($atts)
    {
        $show_empty = filter_var($atts['show_empty'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $terms = get_terms(['taxonomy' => Brand::NAME, 'hide_empty' => !$show_empty, 'number' => max(0, (int) ($atts['number'] ?? 0))]);
        if (is_wp_error($terms)) {
            return '';
        }
        $html = '<div class="chx-catalog-grid chx-brand-grid">';
        foreach ($terms as $term) {
            $post = ShadowTaxonomy::getByTaxonomy(Brand::NAME)->getPost($term->term_id);
            $published = $post && $post->post_status === 'publish';
            $url = $published ? get_permalink($post) : get_term_link($term);
            if (is_wp_error($url)) { continue; }
            $image = $published ? get_post_thumbnail_id($post) : get_term_meta($term->term_id, 'thumbnail_id', true);
            $html .= '<article><a href="' . esc_url($url) . '">' . ($image ? wp_get_attachment_image((int) $image, 'medium') : '') . '<h2>' . esc_html($term->name) . '</h2></a></article>';
        }
        return $html . '</div>';
    }

    public function render($tag, $atts)
    {
        if ($tag === 'et_pb_shop' || $tag === 'products') { return $this->grid($atts); }
        if ($tag === 'product_brand_thumbnails') { return $this->brands($atts); }
        if (in_array($tag, ['woocommerce_cart', 'woocommerce_checkout', 'woocommerce_my_account'], true)) {
            return '<p>' . esc_html__('For online purchases, please visit our online store. For furniture and design assistance, contact a Cabot House designer.', 'cabothouse') . '</p><p><a href="https://shop.cabothousefurniture.com/">' . esc_html__('Visit our online store', 'cabothouse') . '</a> · <a href="' . esc_url(home_url('/contactus/')) . '">' . esc_html__('Contact us', 'cabothouse') . '</a></p>';
        }
        $id = get_the_ID();
        switch ($tag) {
            case 'et_pb_wc_title': return '<h1>' . esc_html(get_the_title($id)) . '</h1>';
            case 'et_pb_wc_images': return self::images($id);
            case 'et_pb_wc_description': return wpautop(get_the_excerpt($id));
            case 'et_pb_wc_tabs': return self::description($id);
            case 'et_pb_wc_breadcrumb': return '<p><a href="' . esc_url(get_post_type_archive_link('product')) . '">' . esc_html__('Catalog', 'cabothouse') . '</a></p>';
            case 'et_pb_wc_meta': return get_the_term_list($id, 'product_cat', '', ', ');
            case 'et_pb_wc_related_products': return $this->grid(['posts_number' => 3, 'exclude' => $id]);
        }
        // No price, cart, ratings or upsell UI: existing catalog items have no price.
        return '';
    }
}
