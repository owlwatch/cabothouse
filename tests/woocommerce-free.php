<?php
/** Run with WooCommerce inactive: wp eval-file tests/woocommerce-free.php */
$checks = [];
$check = static function ($ok, $message) use (&$checks) {
    if (!$ok) { throw new RuntimeException($message); }
    $checks[] = $message;
};
$check(!class_exists('WooCommerce'), 'WooCommerce is not loaded');
$check(post_type_exists('manufacturer') && post_type_exists('product'), 'Native manufacturer and catalog post types exist');
$check(taxonomy_exists('product_brand') && is_object_in_taxonomy('attachment', 'product_brand'), 'Brand taxonomy is registered for images');
$check(apply_filters('algolia_wc_should_display_instantsearch', false) === false, 'Legacy search filter is safe without is_shop()');
$check(get_post_type_object('product')->cap->edit_posts === 'edit_products', 'Catalog retains existing product editing capabilities');
$check(get_taxonomy('product_brand')->cap->manage_terms === 'manage_product_terms', 'Brands retain existing term management capabilities');
$shadow = \Theme\Service\ShadowTaxonomy::getByTaxonomy('product_brand');
$posts = [];
$terms = [];
$location_post = 0;
$location_term = 0;
$attachment = 0;
$duplicate = 0;
try {
    $id = wp_insert_post(['post_type' => 'manufacturer', 'post_status' => 'publish', 'post_title' => 'Codex 9553 brand fixture', 'post_name' => 'codex-9553-brand-fixture', 'post_content' => 'Fixture description'], true);
    $check(!is_wp_error($id), 'Manufacturer fixture created');
    $posts[] = $id;
    $term = $shadow->getTerm($id);
    $check($term instanceof WP_Term, 'Publishing a manufacturer creates its brand term');
    $terms[] = $term->term_id;
    wp_update_post(['ID' => $id, 'post_title' => 'Fixture & "Quoted" Brand', 'post_name' => 'codex-9553-renamed']);
    $updated = get_term($term->term_id, 'product_brand');
    $check(html_entity_decode($updated->name, ENT_QUOTES, 'UTF-8') === 'Fixture & "Quoted" Brand' && $updated->slug === 'codex-9553-renamed', 'Manufacturer updates retain the same term ID');
    wp_update_term($term->term_id, 'product_brand', ['name' => 'Term & "Quoted" Brand', 'slug' => 'codex-9553-term-edit', 'description' => 'Updated description']);
    $check(get_post_field('post_title', $id) === 'Term & "Quoted" Brand' && get_post_field('post_content', $id) === 'Updated description', 'Editing a brand updates its existing manufacturer');
    $attachment = wp_insert_attachment(['post_title' => 'Codex 9553 image fixture', 'post_status' => 'inherit', 'post_mime_type' => 'image/jpeg', 'guid' => 'https://old.example/wp-content/uploads/2026/11/codex-9553-fixture.jpg']);
    update_post_meta($attachment, '_wp_attached_file', '2026/11/codex-9553-fixture.jpg');
    wp_set_post_terms($attachment, [$term->term_id], 'product_brand');
    $duplicate = wp_insert_attachment(['post_title' => 'Unbranded duplicate fixture', 'post_status' => 'inherit', 'post_mime_type' => 'image/jpeg']);
    update_post_meta($duplicate, '_wp_attached_file', '2026/11/codex-9553-fixture.jpg');
    $check($duplicate !== $attachment, 'Duplicate upload-path fixture created');
    $service = \Theme\Service\CollectionService::getInstance();
    foreach ([home_url('/wp-content/uploads/2026/11/codex-9553-fixture.jpg'), 'https://cabothousefurniture.com/wp-content/uploads/2026/11/codex-9553-fixture.jpg', 'https://i0.wp.com/cabothousefurniture.com/wp-content/uploads/2026/11/codex-9553-fixture.jpg?ssl=1'] as $url) {
        $html = $service->addManufacturersToGalleryItems('<a href="' . esc_url($url) . '">Image</a>');
        preg_match('/data-manufacturer="([^"]*)"/', $html, $match);
        $data = isset($match[1]) ? json_decode(html_entity_decode($match[1], ENT_QUOTES, 'UTF-8'), true) : null;
        $check($data && html_entity_decode($data['name'], ENT_QUOTES, 'UTF-8') === 'Term & "Quoted" Brand' && $data['url'] === get_permalink($id), 'Gallery metadata resolves attachment paths and safely encodes names: ' . wp_parse_url($url, PHP_URL_HOST));
    }
    delete_post_meta($id, '__product_brand');
    $html = $service->addManufacturersToGalleryItems('<a href="' . esc_url(home_url('/wp-content/uploads/2026/11/codex-9553-fixture.jpg')) . '">Image</a>');
    preg_match('/data-manufacturer="([^"]*)"/', $html, $orphan_match);
    $orphan = json_decode(html_entity_decode($orphan_match[1] ?? '', ENT_QUOTES, 'UTF-8'), true);
    $check($orphan && $orphan['url'] === get_term_link(get_term($term->term_id, 'product_brand')), 'Orphan brand links use their existing brand URL');
    update_post_meta($id, '__product_brand', $term->term_id);
    wp_set_post_terms($attachment, [], 'product_brand');
    $html = '<a href="' . esc_url(home_url('/wp-content/uploads/2026/11/codex-9553-fixture.jpg')) . '">Image</a>';
    $check($service->addManufacturersToGalleryItems($html) === $html, 'Unbranded gallery images remain unchanged');
    $new = wp_insert_term('Codex 9553 term-created fixture', 'product_brand', ['slug' => 'codex-9553-new-term', 'description' => 'New term description']);
    $check(!is_wp_error($new), 'Brand fixture created');
    $terms[] = $new['term_id'];
    $mirror = $shadow->getPost($new['term_id']);
    $check($mirror && $mirror->post_content === 'New term description', 'New brand terms create a correctly populated manufacturer');
    $posts[] = $mirror->ID;
    wp_delete_term($new['term_id'], 'product_brand');
    $check(get_post_status($mirror->ID) === 'trash', 'Deleting a brand trashes its manufacturer reversibly');
    wp_trash_post($id);
    $check(!get_term($term->term_id, 'product_brand'), 'Trashing a manufacturer removes its shadow term without recursion');
    $location_post = wp_insert_post(['post_type' => 'location', 'post_status' => 'publish', 'post_title' => 'Codex 9553 location fixture', 'post_name' => 'codex-9553-location-fixture']);
    $location_shadow = \Theme\Service\ShadowTaxonomy::getByTaxonomy('location');
    $location = $location_shadow->getTerm($location_post);
    $check($location instanceof WP_Term, 'Shared location mirror still creates its term');
    $location_term = $location->term_id;
    wp_update_term($location_term, 'location', ['name' => 'Codex 9553 location edited']);
    $check(get_post_field('post_title', $location_post) === 'Codex 9553 location edited', 'Shared location mirror still synchronizes edits');
    wp_delete_term($location_term, 'location');
    $check(get_post_status($location_post) === 'trash', 'Shared location mirror deletion is reversible');
    $grid = do_shortcode('[et_pb_shop posts_number="3"]');
    foreach (['Boho Chair', 'Hackey Bar Cart', 'Everett Lounge Chair'] as $title) {
        $check(strpos($grid, $title) !== false, 'Legacy catalog grid retains ' . $title);
    }
    $brands = do_shortcode('[product_brand_thumbnails number="60" show_empty="true"]');
    $check(strpos($brands, 'chx-brand-grid') !== false && strpos($brands, '/manufacturers/') !== false, 'Stored brand thumbnails use native terms and manufacturer URLs');
    $check(strpos(\Theme\Service\Catalog::description(27161), 'W34.75') !== false, 'Boho Chair retains its original description behind the Divi Woo layout');
    foreach (['woocommerce_cart', 'woocommerce_checkout', 'woocommerce_my_account'] as $tag) {
        $check(strpos(do_shortcode('[' . $tag . ']'), 'https://shop.cabothousefurniture.com/') !== false, 'Legacy ' . $tag . ' page has a working online-store link');
    }
} finally {
    if ($location_post) { wp_delete_post($location_post, true); }
    if ($location_term && get_term($location_term, 'location')) { wp_delete_term($location_term, 'location'); }
    if ($duplicate) { wp_delete_attachment($duplicate, true); }
    if ($attachment) { wp_delete_attachment($attachment, true); }
    foreach ($posts as $id) { wp_delete_post($id, true); }
    foreach ($terms as $id) { if (get_term($id, 'product_brand')) { wp_delete_term($id, 'product_brand'); } }
}
echo wp_json_encode(['passed' => count($checks), 'checks' => $checks], JSON_PRETTY_PRINT);
