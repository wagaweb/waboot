<?php

defined('ABSPATH') || exit;

$conditions = apply_filters('waboot/woocommerce/product/reassurance', [
    [
        'icon' => 'fal fa-shipping-timed',
        'label' => __('Delivery', LANG_TEXTDOMAIN),
        'text' => __('Free shipping over €50', LANG_TEXTDOMAIN),
    ],
    [
        'icon' => 'fal fa-undo',
        'label' => __('Returns', LANG_TEXTDOMAIN),
        'text' => __('Free returns within 30 days', LANG_TEXTDOMAIN),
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
