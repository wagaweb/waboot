<?php

defined('ABSPATH') || exit;

$conditions = apply_filters('waboot/woocommerce/product/reassurance', [
    [
        'icon' => 'fal fa-shipping-timed',
        'label' => __('Consegna', LANG_TEXTDOMAIN),
        'text' => __('Spedizione gratuita sopra i 50 €', LANG_TEXTDOMAIN),
    ],
    [
        'icon' => 'fal fa-undo',
        'label' => __('Resi', LANG_TEXTDOMAIN),
        'text' => __('Resi gratuiti entro 30 giorni', LANG_TEXTDOMAIN),
    ],
]);

if(\count($conditions) === 0){
    return;
}
?>
<ul class="product-shipping-conditions">
    <?php foreach($conditions as $condition): ?>
        <li class="product-shipping-conditions__item">
            <i class="<?php echo esc_attr($condition['icon']); ?>" aria-hidden="true"></i>
            <span class="product-shipping-conditions__label"><?php echo esc_html($condition['label']); ?></span>
            <span class="product-shipping-conditions__text"><?php echo esc_html($condition['text']); ?></span>
        </li>
    <?php endforeach; ?>
</ul>
