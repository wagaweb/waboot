<?php
/**
 * Product quantity inputs
 *
 * Override di woocommerce/templates/global/quantity-input.php (v9.9.0).
 *
 * Differenze dal default:
 * - due pulsanti - e + attorno al campo, stampati hidden e scoperti da assets/src/js/frontend/quantity.js;
 * - via l'aria-label "Product quantity": il campo ha già una <label> per screen reader col nome
 *   del prodotto, e l'aria-label la sovrascriveva.
 *
 * @see     woocommerce_quantity_input()
 * @package Waboot
 */

defined('ABSPATH') || exit;

/* translators: %s: Quantity. */
$label = !empty($args['product_name']) ? sprintf(esc_html__('%s quantity', 'woocommerce'), wp_strip_all_tags($args['product_name'])) : esc_html__('Quantity', 'woocommerce');

?>
<div class="quantity<?php echo $readonly ? ' quantity--readonly' : ''; ?>">
    <?php do_action('woocommerce_before_quantity_input_field'); ?>

    <label class="screen-reader-text" for="<?php echo esc_attr($input_id); ?>"><?php echo esc_attr($label); ?></label>

    <?php if(!$readonly): ?>
        <button type="button" class="quantity__step quantity__step--down" data-quantity-step="-1"
                aria-controls="<?php echo esc_attr($input_id); ?>"
                aria-label="<?php esc_attr_e('Diminuisci la quantità', LANG_TEXTDOMAIN); ?>" hidden>
            <span aria-hidden="true">&minus;</span>
        </button>
    <?php endif; ?>

    <input
        type="<?php echo esc_attr($type); ?>"
        <?php echo $readonly ? 'readonly="readonly"' : ''; ?>
        id="<?php echo esc_attr($input_id); ?>"
        class="<?php echo esc_attr(join(' ', (array) $classes)); ?>"
        name="<?php echo esc_attr($input_name); ?>"
        value="<?php echo esc_attr($input_value); ?>"
        <?php if(\in_array($type, ['text', 'search', 'tel', 'url', 'email', 'password'], true)): ?>
            size="4"
        <?php endif; ?>
        min="<?php echo esc_attr($min_value); ?>"
        <?php if(0 < $max_value): ?>
            max="<?php echo esc_attr($max_value); ?>"
        <?php endif; ?>
        <?php if(!$readonly): ?>
            step="<?php echo esc_attr($step); ?>"
            placeholder="<?php echo esc_attr($placeholder); ?>"
            inputmode="<?php echo esc_attr($inputmode); ?>"
            autocomplete="<?php echo esc_attr($autocomplete ?? 'on'); ?>"
        <?php endif; ?>
    />

    <?php if(!$readonly): ?>
        <button type="button" class="quantity__step quantity__step--up" data-quantity-step="1"
                aria-controls="<?php echo esc_attr($input_id); ?>"
                aria-label="<?php esc_attr_e('Aumenta la quantità', LANG_TEXTDOMAIN); ?>" hidden>
            <span aria-hidden="true">&plus;</span>
        </button>
    <?php endif; ?>

    <?php do_action('woocommerce_after_quantity_input_field'); ?>
</div>
