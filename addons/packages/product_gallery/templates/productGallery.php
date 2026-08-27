<?php
/** @var WC_Product $product */
global $product;
$images = array_merge([$product->get_image_id()], $product->get_gallery_image_ids());
$total  = count($images);
?>

<div class="woocommerce-product-gallery" role="region"
     aria-label="<?php esc_attr_e('Galleria immagini prodotto', LANG_TEXTDOMAIN); ?>">

    <div class="product-images">

        <?php if ($images): ?>

            <?php if ($total > 1): ?>

                <div class="product-images__main">
                    <div class="product-images__carousel">
                        <?php foreach ($images as $i => $image): ?>
                            <div class="product-images__item">
                                <a href="<?php echo esc_url(wp_get_attachment_image_src($image, 'full')[0]); ?>"
                                   class="venobox"
                                   rel="product-images__carousel"
                                   data-gall="product-images__carousel"
                                   aria-label="<?php echo esc_attr(sprintf(
                                       /* translators: %1$s: current image number, %2$s: total images */
                                       __('Ingrandisci immagine %1$s di %2$s', LANG_TEXTDOMAIN),
                                       $i + 1,
                                       $total
                                   )); ?>">
                                    <?php echo wp_get_attachment_image($image, 'large', false, ['class' => 'product-images__image']); ?>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="product-images__sidebar">
                    <div class="product-images__dots">
                        <?php foreach ($images as $i => $image): ?>
                            <button type="button"
                                    data-index="<?php echo $i; ?>"
                                    class="product-images__dot <?php echo $i === 0 ? 'active' : ''; ?>"
                                    aria-label="<?php echo esc_attr(sprintf(
                                        /* translators: %1$s: image number, %2$s: total */
                                        __('Immagine %1$s di %2$s', LANG_TEXTDOMAIN),
                                        $i + 1,
                                        $total
                                    )); ?>"
                                    aria-current="<?php echo $i === 0 ? 'true' : 'false'; ?>">
                                <img class="product-images__dot-image"
                                     src="<?php echo esc_url(wp_get_attachment_image_src($image, 'woocommerce_thumbnail')[0]); ?>"
                                     alt="">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php else: ?>

                <div class="product-images__main">
                    <?php foreach ($images as $image): ?>
                        <div class="product-images__item">
                            <a href="<?php echo esc_url(wp_get_attachment_image_src($image, 'full')[0]); ?>"
                               class="venobox"
                               rel="product-images__carousel"
                               data-gall="product-images__carousel"
                               aria-label="<?php esc_attr_e('Ingrandisci immagine', LANG_TEXTDOMAIN); ?>">
                                <?php echo wp_get_attachment_image($image, 'large', false, ['class' => 'product-images__image']); ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>
</div>

<?php do_action('woocommerce_single_product_after_closing'); ?>
