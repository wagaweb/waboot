<?php

namespace Waboot\inc\woocommerce;

use function Waboot\inc\getProductSalePercentage;

if(!\function_exists('is_woocommerce')){
    return; //Do not load any of the following if WooCommerce is not enabled
}

// Catalog Template altering

add_action( 'woocommerce_before_shop_loop', function(){
    echo '<div class="woocommerce-results">';
},10);

add_action( 'woocommerce_before_shop_loop', function(){
    echo '</div>';
},90);

remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart');

//Il pulsante esce con l'attributo hidden e lo scopre catalogLoadMore.js, che nasconde la
//paginazione solo quando può davvero sostituirla: senza JavaScript il catalogo resta navigabile.
//Il pulsante non porta un URL: lo script legge il link "successivo" dalla paginazione, così
//continua a funzionare con qualsiasi ordinamento o filtro nella query string.
add_action( 'woocommerce_after_shop_loop', static function(): void {
    if((int) wc_get_loop_prop('total_pages') <= 1){
        return;
    }
    ?>
    <div class="catalog-loadmore" hidden>
        <button type="button" class="catalog-loadmore__button button">
            <?php esc_html_e('Load more products', LANG_TEXTDOMAIN); ?>
        </button>
        <p class="catalog-loadmore__status screen-reader-text" role="status"></p>
    </div>
    <?php
}, 11); //11: subito dopo woocommerce_pagination (10)

//L'id serve al pulsante "carica altri" per l'aria-controls
add_filter( 'woocommerce_product_loop_start', static function($html){
    if(strpos($html, 'id=') !== false){
        return $html;
    }
    return str_replace('<ul class="products', '<ul id="catalog-products" class="products', $html);
});

//WooCommerce stampa le frecce come solo "←"/"→": il glifo resta ma nascosto agli screen reader,
//il nome vero lo porta il testo accanto
add_filter( 'woocommerce_pagination_args', static function($args): array {
    $args['prev_text'] = '<span aria-hidden="true">&larr;</span><span class="screen-reader-text">'
        . esc_html__('Previous page', LANG_TEXTDOMAIN) . '</span>';
    $args['next_text'] = '<span aria-hidden="true">&rarr;</span><span class="screen-reader-text">'
        . esc_html__('Next page', LANG_TEXTDOMAIN) . '</span>';
    return $args;
});

//La traduzione it_IT di WooCommerce rende "Product Pagination" con "Imaginazione del prodotto"
//(refuso per "Impaginazione"): è il nome accessibile del <nav>. Toppa fino alla correzione a monte.
add_filter( 'gettext', static function($translated, $text, $domain): string {
    if($domain === 'woocommerce' && $text === 'Product Pagination'){
        return __('Product pagination', LANG_TEXTDOMAIN);
    }
    return $translated;
}, 10, 3);

//WooCommerce costruisce sizes dalla dimensione registrata ("300px"), non dal layout: il browser
//assume uno slot da 300px e la miniatura esce ingrandita. Questi valori rispecchiano i breakpoint
//di _catalog.scss: 2 colonne, 3 da $medium, 4 da $large, contenitore fino a $containerWidth.
add_filter( 'wp_get_attachment_image_attributes', function($attr, $attachment, $size){
    if($size !== 'woocommerce_thumbnail'){
        return $attr;
    }

    //La miniatura è decorativa: il nome del prodotto ce l'ha già il link che la avvolge, e
    //WooCommerce lo ripete nell'alt. Si svuota solo quando l'alt è quel ripiego automatico.
    if(!is_singular('product') && get_post_meta($attachment->ID, '_wp_attachment_image_alt', true) === ''){
        $attr['alt'] = '';
    }

    if(!is_shop() && !is_product_taxonomy()){
        return $attr; //Fuori dal catalogo lo slot è diverso: meglio lasciare il calcolo di WooCommerce
    }
    $attr['sizes'] = apply_filters(
        'waboot/woocommerce/loop/thumbnail_sizes',
        '(max-width: 767px) 50vw, (max-width: 991px) 33vw, (max-width: 1399px) 25vw, 340px'
    );
    return $attr;
}, 10, 3);

//Sostituisce woocommerce_show_product_loop_sale_flash() su hook e priorità identici, così il
//badge resta dentro il link della card
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);

//Restituisce stringa vuota quando non c'è sconto: chi chiama decide se ripiegare sull'etichetta
//generica di WooCommerce
function renderSaleBadge(\WC_Product $product): string
{
    if(!$product->is_on_sale()){
        return '';
    }

    $percentage = getProductSalePercentage($product);
    if($percentage <= 0){
        //Sconto non calcolabile (es. prezzo pieno a 0): meglio l'etichetta generica che "-0%"
        return '';
    }

    if($percentage <= 10){
        $sizeClass = 'small';
    }elseif($percentage <= 30){
        $sizeClass = 'medium';
    }else{
        $sizeClass = 'big';
    }

    return sprintf(
    //La cifra è decorativa: il testo esteso accanto è quello che leggono gli screen reader
        '<span class="onsale woocommerce-loop-product__sale %1$s"><span aria-hidden="true">-%2$d%%</span><span class="screen-reader-text">%3$s</span></span>',
        esc_attr($sizeClass),
        $percentage,
        /* translators: %d: discount percentage */
        esc_html(sprintf(__('%d%% off', LANG_TEXTDOMAIN), $percentage))
    );
}

add_action( 'woocommerce_before_shop_loop_item_title', function(){
    global $product;
    if(!$product instanceof \WC_Product){
        return;
    }
    $badge = renderSaleBadge($product);
    if($badge === '' && $product->is_on_sale()){
        echo '<span class="onsale">'.esc_html__('Sale!', 'woocommerce').'</span>';
        return;
    }
    echo $badge; //phpcs:ignore WordPress.Security.EscapeOutput — già preparato da renderSaleBadge()
}, 10);

//Sul singolo il markup lo stampa sale-flash.php: si filtra il contenuto invece di rimuovere e
//riaggiungere l'azione, così ogni punto che usa quel template eredita lo stesso badge
add_filter( 'woocommerce_sale_flash', function($html, $post, $product){
    if(!$product instanceof \WC_Product){
        return $html;
    }
    $badge = renderSaleBadge($product);

    return $badge !== '' ? $badge : $html;
}, 10, 3);

//Gira dentro l'<a> della card: il termine deve restare testo semplice, un <a> annidato è markup
//non valido e rompe la navigazione da tastiera
add_action( 'woocommerce_shop_loop_item_title', function(){
    global $product;
    if(!$product instanceof \WC_Product){
        return;
    }
    if(!apply_filters('waboot/woocommerce/loop/show_product_cat', true, $product)){
        return;
    }
    $terms = get_the_terms($product->get_id(), 'product_cat');
    if(!\is_array($terms) || \count($terms) === 0){
        return;
    }
    $terms = apply_filters('waboot/woocommerce/loop/product_cat_terms', $terms, $product);
    $term = reset($terms);
    if(!$term instanceof \WP_Term){
        return;
    }
    //Stesso tag e stessa classe del catalogo Vue (addons/packages/catalog CatalogItem.vue),
    //così un'unica regola CSS vale per entrambi i cataloghi
    echo '<p class="woocommerce-loop-product__category">'.esc_html($term->name).'</p>';
}, 9); //9: just before woocommerce_template_loop_product_title (10)


//Stessa avvertenza: tutta la card è un solo <a>, quindi qui dentro niente link
add_action( 'woocommerce_shop_loop_item_title', function(): void {
    global $product;
    if(!$product instanceof \WC_Product){
        return;
    }

    $count = (int) $product->get_rating_count();
    $showRating = $count > 0 && apply_filters('waboot/woocommerce/loop/show_rating', true, $product);
    $average = (float) $product->get_average_rating();

    $colors = [];
    if(\function_exists('Waboot\inc\woocommerce\filters\getSwatchTaxonomies')){
        foreach(\Waboot\inc\woocommerce\filters\getSwatchTaxonomies() as $taxonomy){
            foreach(wc_get_product_terms($product->get_id(), $taxonomy, ['fields' => 'all']) as $term){
                $colors[] = $term;
            }
        }
    }

    if(!$showRating && \count($colors) === 0){
        return;
    }

    $maxColors = (int) apply_filters('waboot/woocommerce/loop/max_swatches', 5, $product);
    $extraColors = max(0, \count($colors) - $maxColors);
    $shownColors = \array_slice($colors, 0, $maxColors);
    ?>
    <div class="woocommerce-loop-product__meta">
        <?php if($showRating): ?>
            <p class="woocommerce-loop-product__rating">
                <?php //La riga visibile è decorativa: la frase completa la legge lo screen reader ?>
                <i class="fas fa-star" aria-hidden="true"></i>
                <span aria-hidden="true"><?php echo esc_html(number_format_i18n($average, 1)); ?></span>
                <span class="woocommerce-loop-product__rating-count" aria-hidden="true">(<?php echo $count; ?>)</span>
                <span class="screen-reader-text">
                    <?php
                    /* translators: 1: average rating, 2: number of reviews */
                    printf(
                        esc_html(_n(
                            'Rated %1$s out of 5 based on %2$d review',
                            'Rated %1$s out of 5 based on %2$d reviews',
                            $count,
                            LANG_TEXTDOMAIN
                        )),
                        esc_html(number_format_i18n($average, 1)),
                        $count
                    );
                    ?>
                </span>
            </p>
        <?php endif; ?>

        <?php if(\count($colors) > 0): ?>
            <p class="woocommerce-loop-product__colors">
                <?php //I pallini sono decorativi: i nomi dei colori vanno detti, non dipinti (WCAG 1.4.1) ?>
                <span class="screen-reader-text">
                    <?php
                    /* translators: %s: comma separated list of colours */
                    printf(esc_html__('Colors: %s', LANG_TEXTDOMAIN), esc_html(implode(', ', wp_list_pluck($colors, 'name'))));
                    ?>
                </span>
                <?php foreach($shownColors as $term): ?>
                    <?php
                    $color = \function_exists('Waboot\inc\woocommerce\filters\getSwatchColor')
                        ? \Waboot\inc\woocommerce\filters\getSwatchColor($term)
                        : null;
                    ?>
                    <span class="woocommerce-loop-product__swatch<?php echo $color === null ? ' is-unknown' : ''; ?>"
                          <?php if($color !== null): ?>style="--swatch-color: <?php echo esc_attr($color); ?>"<?php endif; ?>
                          aria-hidden="true"></span>
                <?php endforeach; ?>
                <?php if($extraColors > 0): ?>
                    <span class="woocommerce-loop-product__swatch-more" aria-hidden="true">+<?php echo (int) $extraColors; ?></span>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
    <?php
}, 11); //11: subito dopo il titolo (10)

add_action( 'woocommerce_after_shop_loop_item_title', function(): void {
    global $product;
    if(!$product instanceof \WC_Product){
        return;
    }

    $sizes = [];
    foreach(getLoopSizeTaxonomies() as $taxonomy){
        foreach(wc_get_product_terms($product->get_id(), $taxonomy, ['fields' => 'all']) as $term){
            $sizes[] = $term;
        }
    }
    if(\count($sizes) === 0){
        return;
    }

    $maxSizes = (int) apply_filters('waboot/woocommerce/loop/max_sizes', 2, $product);
    $extraSizes = max(0, \count($sizes) - $maxSizes);
    $shownSizes = \array_slice($sizes, 0, $maxSizes);
    ?>
    <p class="woocommerce-loop-product__sizes">
        <span class="screen-reader-text">
            <?php
            /* translators: %s: comma separated list of sizes */
            printf(esc_html__('Available sizes: %s', LANG_TEXTDOMAIN), esc_html(implode(', ', wp_list_pluck($sizes, 'name'))));
            ?>
        </span>
        <?php foreach($shownSizes as $term): ?>
            <span class="woocommerce-loop-product__size" aria-hidden="true"><?php echo esc_html($term->name); ?></span>
        <?php endforeach; ?>
        <?php if($extraSizes > 0): ?>
            <span class="woocommerce-loop-product__size-more" aria-hidden="true">+<?php echo (int) $extraSizes; ?></span>
        <?php endif; ?>
    </p>
    <?php
}, 9); //9: prima del prezzo (10)

function getLoopSizeTaxonomies(): array
{
    $taxonomies = [];
    foreach(wc_get_attribute_taxonomies() as $attribute){
        if(!\in_array(strtolower($attribute->attribute_name), ['size', 'taglia', 'taglie'], true)){
            continue;
        }
        $taxonomies[] = wc_attribute_taxonomy_name($attribute->attribute_name);
    }

    return apply_filters('waboot/woocommerce/loop/size_taxonomies', $taxonomies);
}

//Il range resta per gli screen reader: WooCommerce marca gli importi visibili come aria-hidden ed
//espone l'intervallo completo in uno .screen-reader-text (wc_format_price_range()). Togliere il
//prezzo massimo dal testo visibile non deve toglierlo dal nome accessibile.
add_filter( 'woocommerce_variable_price_html', function($priceHtml, $product): string {
    if(!$product instanceof \WC_Product_Variable){
        return $priceHtml;
    }
    $prices = $product->get_variation_prices(true);
    if(empty($prices['price'])){
        return $priceHtml;
    }
    $minPrice = current($prices['price']);
    $maxPrice = end($prices['price']);
    if($minPrice === $maxPrice){
        return $priceHtml; //Tutte le varianti allo stesso prezzo: "da" sarebbe fuorviante
    }
    if(!apply_filters('waboot/woocommerce/variable_price/from_format', true, $product)){
        return $priceHtml;
    }
    /* translators: %1$s: opening tag 2: closing tag 3: lowest price among the product variations */
    $html = sprintf(
        __('%1$sfrom%2$s %3$s', LANG_TEXTDOMAIN),
        '<span class="price__from" aria-hidden="true">',
        '</span>',
        wc_price($minPrice, ['aria-hidden' => true])
    );
    $html .= '<span class="screen-reader-text">';
    $html .= sprintf(
    /* translators: 1: lowest price 2: highest price */
        __('Price range: from %1$s to %2$s', LANG_TEXTDOMAIN),
        wp_strip_all_tags(wc_price($minPrice)),
        wp_strip_all_tags(wc_price($maxPrice))
    );
    $html .= '</span>';
    return $html . $product->get_price_suffix();
}, 10, 2);

/**
 * Sales Percentage Label (blocks)
 */
//I blocchi non passano dagli hook del loop: costruiscono la card da sé e offrono questo filtro
//con i pezzi già pronti in $data
add_filter('woocommerce_blocks_product_grid_item_html', function ($html, $data, $product) {
    if (!$product instanceof \WC_Product) {
        return $html;
    }
    $badge = renderSaleBadge($product);
    if ($badge === '') {
        return $html;
    }

    return "<li class=\"wc-block-grid__product\">
            <a href=\"{$data->permalink}\" class=\"wc-block-grid__product-link\">
                {$data->image}
                {$data->title}
            </a>
            {$badge}
            {$data->price}
            {$data->rating}
            {$data->button}
        </li>";
}, 11, 3);
