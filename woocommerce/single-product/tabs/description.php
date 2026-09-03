<?php
/**
 * Description tab
 *
 * Override di woocommerce/templates/single-product/tabs/description.php (v2.0.0).
 *
 * Unica differenza dal default: il titolo è reso come testo per soli screen reader. Nascosto e non
 * rimosso (il filtro woocommerce_product_description_heading lo toglierebbe del tutto): serve a chi
 * naviga per intestazioni come punto d'ingresso alla descrizione.
 *
 * @see     woocommerce_product_description_tab()
 * @package Waboot
 */

defined('ABSPATH') || exit;

global $post;

$heading = apply_filters('woocommerce_product_description_heading', __('Description', 'woocommerce'));

?>

<?php if($heading): ?>
    <h2 class="screen-reader-text"><?php echo esc_html($heading); ?></h2>
<?php endif; ?>

<?php the_content(); ?>
