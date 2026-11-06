<?php
namespace Theme\Service;

use Theme\Singleton;
use Theme\Taxonomy\Brand;

class CollectionService extends Singleton
{
    public function __construct()
    {
        add_filter('et_pb_gallery_shortcode_output', [$this, 'addManufacturersToGalleryItems']);
    }

    public function addManufacturersToGalleryItems($content)
    {
        if (!is_string($content) || !taxonomy_exists(Brand::NAME)) {
            return $content;
        }
        $pattern = '~\bhref=([\'"])([^\'"]*/wp-content/uploads/[^\'"]+)\1~i';
        if (!preg_match_all($pattern, $content, $matches)) {
            return $content;
        }
        $base_path = trailingslashit(wp_parse_url(wp_get_upload_dir()['baseurl'], PHP_URL_PATH));
        $relative_path = static function ($url) use ($base_path) {
            $path = rawurldecode((string) wp_parse_url(html_entity_decode($url, ENT_QUOTES, 'UTF-8'), PHP_URL_PATH));
            $position = strpos($path, $base_path);
            return $position !== false ? substr($path, $position + strlen($base_path)) : null;
        };
        $paths = array_values(array_unique(array_filter(array_map($relative_path, $matches[2]))));
        if (!$paths) {
            return $content;
        }
        // Upload-relative metadata works on production, a local clone, and CDN URLs.
        // GUIDs are identifiers, and retain their original hostname after migration.
        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($paths), '%s'));
        $rows = $wpdb->get_results($wpdb->prepare("SELECT m.post_id,m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_type='attachment' AND m.meta_key='_wp_attached_file' AND m.meta_value IN ($placeholders) ORDER BY p.ID", $paths));
        $ids = [];
        foreach ($rows as $row) {
            $ids[$row->meta_value][] = (int) $row->post_id;
        }
        return preg_replace_callback($pattern, static function ($match) use ($relative_path, $ids) {
            $path = $relative_path($match[2]);
            if (!$path || empty($ids[$path])) {
                return $match[0];
            }
            $terms = [];
            foreach ($ids[$path] as $id) {
                $candidate = wp_get_post_terms($id, Brand::NAME);
                if (!is_wp_error($candidate) && $candidate) {
                    $terms = $candidate;
                    break;
                }
            }
            if (!$terms) { return $match[0]; }
            $term = $terms[0];
            $shadow = ShadowTaxonomy::getByTaxonomy(Brand::NAME);
            $manufacturer = $shadow->getPost($term->term_id);
            $url = $manufacturer && $manufacturer->post_status === 'publish' ? get_permalink($manufacturer) : get_term_link($term);
            if (is_wp_error($url)) {
                return $match[0];
            }
            return $match[0] . ' data-manufacturer="' . esc_attr(wp_json_encode(['name' => $term->name, 'url' => $url])) . '"';
        }, $content);
    }
}
