<?php

namespace Waboot\addons\packages\sizeguide;

use Waboot\inc\core\mvc\HTMLView;
use function Waboot\addons\getAddonDirectory;

/*
 *  Register CPT Size Guide
 */
add_action('init', function (): void {
    register_post_type('sizeguide', array(
        "label" => __('Size Guide', LANG_TEXTDOMAIN),
        "description" => __('Add new Size Guide', LANG_TEXTDOMAIN),
        'menu_icon' => 'dashicons-list-view',
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'capability_type' => 'post',
        'map_meta_cap' => true,
        'hierarchical' => false,
        'query_var' => true,
        'supports' => array('title', 'editor', 'revisions', 'thumbnail'),
        'show_in_rest' => true,
        'rest_base' => 'size-charts',
        'rest_controller_class' => 'WP_REST_Posts_Controller',
        'labels' => array(
            'name' => __('Size Guide', LANG_TEXTDOMAIN),
            'singular_name' => __('Size Guide', LANG_TEXTDOMAIN),
            'menu_name' => __('Size Guide', LANG_TEXTDOMAIN),
            'add_new' => __('Add Size Guide', LANG_TEXTDOMAIN),
            'add_new_item' => __('Add New Size Guide', LANG_TEXTDOMAIN),
            'edit' => __('Edit', LANG_TEXTDOMAIN),
            'edit_item' => __('Edit Size Guide', LANG_TEXTDOMAIN),
            'new_item' => __('New Size Guide', LANG_TEXTDOMAIN),
            'view' => __('View Size Guide', LANG_TEXTDOMAIN),
            'view_item' => __('View Size Guide', LANG_TEXTDOMAIN),
            'search_items' => __('Search Size Guides', LANG_TEXTDOMAIN),
            'not_found' => __('No Size Guide Found', LANG_TEXTDOMAIN),
            'not_found_in_trash' => __('No Size Guide Found in Trash', LANG_TEXTDOMAIN),
            'parent' => __('Parent Size Guide', LANG_TEXTDOMAIN),
        )
    ));

}, 10);

add_action('init', function(){
    add_filter( 'woocommerce_taxonomy_objects_product_cat', function(){
        return array( 'product', 'sizeguide' );
    });
    add_filter('woocommerce_taxonomy_args_product_cat', function($args){
        $args ['show_in_rest'] = true;
        return $args;
    });
}, 4);

function getProductSizeGuide(int $productId): ?\WP_Post
{
    $terms = wp_get_post_terms($productId, 'product_cat');
    if(!\is_array($terms) || !isset($terms[0]) || !$terms[0] instanceof \WP_Term){
        return null;
    }

    $guides = get_posts([
        'post_type' => 'sizeguide',
        'numberposts' => 1,
        'tax_query' => [
            [
                'taxonomy' => 'product_cat',
                'field' => 'slug',
                'terms' => $terms[0]->slug,
                'operator' => 'IN',
            ],
        ],
    ]);

    return $guides[0] ?? null;
}

add_action('template_redirect', function () {
    if (!is_singular('product')) {
        return;
    }
    add_action('waboot/layout/page-before', function(){
        $size = ($guide = getProductSizeGuide(get_the_ID())) !== null ? [$guide] : [];
        if(!empty($size)){
            $v = new HTMLView(getAddonDirectory('sizeguide').'/templates/size-guide-modal.php',false);
            $v->display([
                'size' => $size[0]
            ]);
        }
    },5);
});
