<?php

namespace Waboot\addons\packages\attributes;

/**
 * Attributi di variazione come radio (con campione di colore dove l'attributo è un colore).
 *
 * La select di WooCommerce resta nel DOM come portatrice del valore — add-to-cart-variation.js
 * interroga proprio quella — ma nascosta, perché i radio la rappresentano già.
 */

add_filter('woocommerce_dropdown_variation_attribute_options_html', function ($html, $args) {
    $product = $args['product'] ?? null;
    $attribute = $args['attribute'] ?? '';
    $options = $args['options'] ?? [];

    if(!$product instanceof \WC_Product || $attribute === ''){
        return $html;
    }

    if(empty($options)){
        $variationAttributes = $product->get_variation_attributes();
        $options = $variationAttributes[$attribute] ?? [];
    }
    if(empty($options)){
        return $html;
    }

    $choices = [];
    if(taxonomy_exists($attribute)){
        foreach(wc_get_product_terms($product->get_id(), $attribute, ['fields' => 'all']) as $term){
            if(\in_array($term->slug, $options, true)){
                $choices[$term->slug] = [
                    'label' => apply_filters('woocommerce_variation_option_name', $term->name, $term, $attribute, $product),
                    'term' => $term,
                ];
            }
        }
    }else{
        foreach($options as $option){
            $choices[$option] = [
                'label' => apply_filters('woocommerce_variation_option_name', $option, null, $attribute, $product),
                'term' => null,
            ];
        }
    }

    if(\count($choices) === 0){
        return $html;
    }

    $selectId = sanitize_title($attribute);
    $groupId = 'waboot-choices-'.$selectId;
    $selected = isset($_REQUEST['attribute_'.sanitize_title($attribute)])
        ? wc_clean(wp_unslash($_REQUEST['attribute_'.sanitize_title($attribute)]))
        : $product->get_variation_default_attribute($attribute);

    $isSwatch = \function_exists('Waboot\inc\woocommerce\filters\getSwatchTaxonomies')
        && \in_array($attribute, \Waboot\inc\woocommerce\filters\getSwatchTaxonomies(), true);

    ob_start();
    ?>
    <div class="variation-choices<?php echo $isSwatch ? ' variation-choices--swatch' : ''; ?>"
         id="<?php echo esc_attr($groupId); ?>"
         data-select="<?php echo esc_attr($selectId); ?>"
         role="radiogroup"
         aria-label="<?php echo esc_attr(wc_attribute_label($attribute, $product)); ?>">
        <?php foreach($choices as $slug => $choice): ?>
            <?php
            $color = null;
            if($isSwatch && $choice['term'] instanceof \WP_Term && \function_exists('Waboot\inc\woocommerce\filters\getSwatchColor')){
                $color = \Waboot\inc\woocommerce\filters\getSwatchColor($choice['term']);
            }
            ?>
            <label class="variation-choice">
                <input
                    type="radio"
                    class="variation-choice__input"
                    name="<?php echo esc_attr($groupId); ?>"
                    value="<?php echo esc_attr($slug); ?>"
                    <?php checked($selected, $slug); ?>
                >
                <?php if($color !== null): ?>
                    <span class="variation-choice__swatch" style="--swatch-color: <?php echo esc_attr($color); ?>" aria-hidden="true"></span>
                <?php endif; ?>
                <span class="variation-choice__label"><?php echo esc_html($choice['label']); ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <?php
    //La select resta: è lei che WooCommerce legge e riscrive quando calcola le combinazioni
    return ob_get_clean().'<div class="variation-choices__source">'.$html.'</div>';
}, 10, 2);
