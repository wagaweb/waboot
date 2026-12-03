<?php

namespace Waboot\inc\woocommerce;

use function Waboot\inc\getProductSalePercentage;

if(!\function_exists('is_woocommerce')){
    return; //Do not load any of the following if WooCommerce is not enabled
}

// Single Product Template altering:

add_action('woocommerce_before_single_product_summary',function(){
    echo '<div class="product__main">';
},1);

add_action('woocommerce_before_single_product_summary',function(){
    echo '<div class="product__summary">';
},25);

//Le immagini della galleria uscivano con alt="" (vuoto, non assente): per uno screen reader sono
//decorative. Ripiego sul nome del prodotto più la posizione; se l'alt in libreria c'è, vince quello.
add_filter('wp_get_attachment_image_attributes', function($attr, $attachment): array {
    if(!is_singular('product') || !empty($attr['alt'])){
        return $attr;
    }

    $product = wc_get_product(get_the_ID());
    if(!$product instanceof \WC_Product){
        return $attr;
    }

    $images = array_merge([$product->get_image_id()], $product->get_gallery_image_ids());
    $images = array_values(array_filter(array_map('intval', $images)));
    $position = array_search((int) $attachment->ID, $images, true);
    if($position === false){
        return $attr;
    }

    $attr['alt'] = \count($images) > 1
        /* translators: 1: product name, 2: image position, 3: number of images */
        ? sprintf(__('%1$s — image %2$d of %3$d', LANG_TEXTDOMAIN), $product->get_name(), $position + 1, \count($images))
        : $product->get_name();

    return $attr;
}, 10, 2);

//WooCommerce correla per categoria o per tag: un prodotto unico nella sua categoria e senza tag
//non ha correlati. Solo in quel caso si risale alla categoria padre. Se anche lì non esce niente,
//la sezione resta assente.
add_filter('woocommerce_related_products', static function(array $relatedIds, int $productId, array $args): array {
    if(\count($relatedIds) > 0){
        return $relatedIds;
    }

    $terms = wp_get_post_terms($productId, 'product_cat');
    if(!\is_array($terms) || \count($terms) === 0){
        return $relatedIds;
    }

    $parentIds = [];
    foreach($terms as $term){
        if($term instanceof \WP_Term && $term->parent > 0){
            $parentIds[] = $term->parent;
        }
    }
    if(\count($parentIds) === 0){
        return $relatedIds;
    }

    $siblings = wc_get_products([
        'status' => 'publish',
        'limit' => (int) ($args['limit'] ?? 4),
        'exclude' => array_merge([$productId], (array) ($args['excluded_ids'] ?? [])),
        'return' => 'ids',
        'orderby' => 'rand',
        'category' => wp_list_pluck(get_terms([
            'taxonomy' => 'product_cat',
            'include' => array_unique($parentIds),
            'hide_empty' => false,
        ]), 'slug'),
    ]);

    return \is_array($siblings) ? $siblings : $relatedIds;
}, 10, 3);

add_action('woocommerce_after_single_product_summary',function(){
    echo '</div><!-- closed product__main -->';
},1);

add_action('woocommerce_after_single_product_summary',function(){
    echo '</div><!-- closed product__summary -->';
},13);

remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );

add_action( 'woocommerce_single_product_summary', function(){
    global $post;
    echo get_the_term_list( $post->ID, 'product_cat', '<p class="woocommerce-single-product__cat">', ' - ', '</p>' );
}, 3 );


//Change location on Product Description and Short Description
//remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
//add_action( 'woocommerce_after_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
//remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
//add_action( 'woocommerce_single_product_summary', 'the_content', 20 );


//È un <button> e non un link: apre una finestra nella stessa pagina. modal.js gli dà
//aria-haspopup/aria-expanded e gestisce focus ed Esc.
add_action('woocommerce_after_add_to_cart_form', function(): void {
    if(!\function_exists('Waboot\addons\packages\sizeguide\getProductSizeGuide')){
        return;
    }
    if(\Waboot\addons\packages\sizeguide\getProductSizeGuide(get_the_ID()) === null){
        return;
    }
    ?>
    <button type="button" class="sizeguide__toggle">
        <i class="fal fa-ruler" aria-hidden="true"></i>
        <span class="sizeguide__toggle-label"><?php esc_html_e('Size Guide', LANG_TEXTDOMAIN); ?></span>
    </button>
    <?php
}, 40);

// Shows templates after the add to cart form
add_action('woocommerce_after_add_to_cart_form', function(){
    require_once get_stylesheet_directory().'/templates/view-parts/woocommerce/shipping-conditions.php';
    require_once get_stylesheet_directory().'/templates/view-parts/woocommerce/product-share.php';
},50);


// Removes some product data tabs
add_filter( 'woocommerce_product_tabs', function( $tabs ) {
    unset( $tabs['additional_information'] );  	// Remove the additional information tab
    return $tabs;
}, 98 );


// Removes the "Clear" button for product variations
//Stringa vuota e non null: il valore finisce in wp_kses_post() dentro variable.php di WooCommerce,
//e da PHP 8.1 passare null a preg_replace() è deprecato
add_filter('woocommerce_reset_variations_link', static function (): string {
    return '';
});


// Hide Apple Pay on Product page
add_filter('wc_stripe_hide_payment_request_on_product_page', '__return_true');


