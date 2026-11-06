<?php
namespace Theme\Taxonomy;

use Theme\Singleton;

/** Keep the existing brand IDs and attachment relationships without WooCommerce. */
class Brand extends Singleton
{
    const NAME = 'product_brand';

    protected function __construct()
    {
        add_action('init', [$this, 'register'], 20);
    }

    public function register()
    {
        if (!taxonomy_exists(self::NAME)) {
            register_taxonomy(self::NAME, ['attachment', 'product'], [
                'labels' => ['name' => __('Brands', 'cabothouse'), 'singular_name' => __('Brand', 'cabothouse')],
                'public' => true,
                'hierarchical' => true,
                'show_ui' => true,
                'show_admin_column' => true,
                'show_in_rest' => true,
                'capabilities' => ['manage_terms' => 'manage_product_terms', 'edit_terms' => 'edit_product_terms', 'delete_terms' => 'delete_product_terms', 'assign_terms' => 'assign_product_terms'],
                'rewrite' => ['slug' => 'brand', 'with_front' => false, 'hierarchical' => true],
            ]);
        }
        register_taxonomy_for_object_type(self::NAME, 'attachment');
    }
}
