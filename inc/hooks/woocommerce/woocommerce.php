<?php

namespace Waboot\inc\woocommerce;

use function Waboot\inc\core\Waboot;

if(!\function_exists('is_woocommerce')){
    return; //Do not load any of the following if WooCommerce is not enabled
}

/*
 * Alter the default, insecure login error message
 */
add_filter('login_errors', static function($message) {
    // The message is native of WordPress, @see: wp-includes/pluggable.php line 625
    return __( '<strong>Error:</strong> Invalid username, email address or incorrect password.' );
},99);

/**
 * Setup the wrapper
 */
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
add_action('woocommerce_before_main_content', __NAMESPACE__."\\wrapper_start", 10);
add_action('woocommerce_after_main_content', __NAMESPACE__."\\wrapper_end", 10);

/**
 * Set WooCommerce wrapper start tags
 * @hooked 'woocommerce_before_main_content'
 */
function wrapper_start() {
    \get_template_part("templates/wrapper","start");
}

/**
 * Set WooCommerce wrapper end tags
 * @hooked 'woocommerce_after_main_content'
 */
function wrapper_end() {
    \get_template_part("templates/wrapper","end");
}

// Remove WooCommerce default styles
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

// Remove WooCommerce Gutenberg Style
add_action( 'init', function() {
    wp_deregister_style( 'wc-block-style' );
}, 100 );

// Remove WooCommerce Bundle Products Style
add_action( 'wp_enqueue_scripts', function() {
    wp_deregister_style( 'wc-bundle-css' );
    wp_deregister_style( 'wc-bundle-style' );
    //wp_dequeue_style( 'wc-bundle-style' );
}, 101 );

/*
 * Breadcrumb sopra il titolo invece che dentro il contenuto.
 *
 * 'waboot/layout/title' scatta su ogni pagina del sito, quindi il callback esce subito fuori
 * dalle pagine WooCommerce: altrove non c'era breadcrumb prima e non deve comparirne uno ora.
 */
remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
add_action('waboot/layout/title', static function(){
    if(!\is_woocommerce()){
        return;
    }
    \woocommerce_breadcrumb();
}, 5);

//Page titles altering for WooCommerce:
add_action('waboot/layout/title', function(){
    if(is_shop()){
        Waboot()->renderView('templates/view-parts/main-title.php',[
            'title' => woocommerce_page_title(false),
            'classes' => ''
        ]);
    }
});
add_filter('waboot/main/title/display_flag', function($can_display_title,$post,$currentPageType){
    if(is_product() || is_shop()){
        return false;
    }
    return $can_display_title;
},5,3);
add_filter( 'woocommerce_show_page_title', function(){
    return false;
});

/**
 * Handle 'custom_tax_query' query var in wc_get_products
 * @param array $query - Args for WP_Query.
 * @param array $queryVars - Query vars from WC_Product_Query.
 * @return array modified $query
 */
add_filter('woocommerce_product_data_store_cpt_get_products_query', function($query, $queryVars){
    if(!empty($queryVars['custom_tax_query'])) {
        if(!\is_array($queryVars['custom_tax_query'])){
            return $query;
        }
        foreach ($queryVars['custom_tax_query'] as $taxQuery) {
            $query['tax_query'][] = $taxQuery;
        }
    }
    return $query;
}, 10, 2);

/**
 * Handle 'custom_meta_query' query var in wc_get_products
 * @param array $query - Args for WP_Query.
 * @param array $queryVars - Query vars from WC_Product_Query.
 * @return array modified $query
 */
add_filter('woocommerce_product_data_store_cpt_get_products_query', function($query, $queryVars){
    if(!empty($queryVars['custom_meta_query'])) {
        if(!\is_array($queryVars['custom_meta_query'])){
            return $query;
        }
        foreach ($queryVars['custom_meta_query'] as $metaQuery) {
            $query['meta_query'][] = $metaQuery;
        }
    }
    return $query;
}, 10, 2);
