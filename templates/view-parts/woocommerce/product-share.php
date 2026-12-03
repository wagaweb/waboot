<?php
define('WEBSITE_NAME', '');

global $post;
$post_id = $post->ID;
$permalink = get_permalink($post_id);
$image = wp_get_attachment_image_src(get_post_thumbnail_id($post_id), 'original');
$title = get_the_title($post_id);
$summary = get_the_excerpt($post_id);

?>
<section class="product-share">

    <span><?php esc_html_e('Share', LANG_TEXTDOMAIN) ?>:</span>

    <?php $fb_url = 'http://www.facebook.com/share.php?u=' . urlencode($permalink) . '&title=' . urlencode($title); ?>
    <a href="<?php echo $fb_url; ?>" class="icon__share icon__share--facebook" target="_blank" rel="noopener"><span class="screen-reader-text"><?php printf(esc_html__('Share on %s', LANG_TEXTDOMAIN), 'Facebook'); ?></span><i class="fab fa-facebook-f" aria-hidden="true"></i></a>

    <?php
    /*
     * L'icona X è un SVG e non una classe Font Awesome: il tema ha la versione 5, anteriore al
     * cambio di nome — fa-twitter disegna ancora l'uccellino e fa-x-twitter non esiste.
     */
    $tw_url = 'https://x.com/intent/post?text=' . urlencode($title) . '&url=' . urlencode($permalink);
    ?>
    <a href="<?php echo $tw_url; ?>" class="icon__share icon__share--twitter" target="_blank" rel="noopener"><span class="screen-reader-text"><?php printf(esc_html__('Share on %s', LANG_TEXTDOMAIN), 'X'); ?></span><svg class="icon__share-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg></a>

    <?php if(!empty($image)) : ?>
    <?php $pt_url = 'http://pinterest.com/pin/create/button/?url=' . urlencode($permalink) . '&description=' . urlencode($title) . '&media=' . urlencode($image[0]); ?>
    <a data-pin-do="buttonPin" data-pin-config="above" href="<?php echo $pt_url; ?>"
       class="icon__share icon__share--pinterest" target="_blank" rel="noopener">
        <span class="screen-reader-text"><?php printf(esc_html__('Share on %s', LANG_TEXTDOMAIN), 'Pinterest'); ?></span><i class="fab fa-pinterest-p" aria-hidden="true"></i></a>
    <?php endif; ?>

    <?php $tg_url = 'https://telegram.me/share/url?url=' . urlencode($permalink) . '&text=' . urlencode($title); ?>
    <a href="<?php echo $tg_url; ?>" class="icon__share icon__share--telegram" target="_blank" rel="noopener">
        <span class="screen-reader-text"><?php printf(esc_html__('Share on %s', LANG_TEXTDOMAIN), 'Telegram'); ?></span><i class="fab fa-telegram" aria-hidden="true"></i></a>

    <a href="whatsapp://send?text=<?php echo urlencode(__('Check out this item:', LANG_TEXTDOMAIN) . $permalink); ?>"
       data-action="share/whatsapp/share" class="icon__share icon__share--whatsapp"><span class="screen-reader-text"><?php printf(esc_html__('Share on %s', LANG_TEXTDOMAIN), 'WhatsApp'); ?></span><i class="fab fa-whatsapp" aria-hidden="true"></i></a>

    <!--<a href="javascript:if(window.print)window.print()"
       class="icon__share--nopopup icon__share--print"><span
                style="display: none">Stampa</span><i class="fa fa-print" aria-hidden="true"></i></a>-->

    <a href="mailto:?subject=<?php
       /* translators: 1: site name 2: product title */
       echo rawurlencode(sprintf(__('Check out this item on %1$s: %2$s', LANG_TEXTDOMAIN), WEBSITE_NAME, $title));
       ?>&body=<?php echo rawurlencode($title . ' | ' . $permalink); ?>"
       class="icon__share--nopopup icon__share--email" target="_blank" rel="noopener"><span class="screen-reader-text"><?php esc_html_e('Share via email', LANG_TEXTDOMAIN); ?></span><i class="far fa-envelope" aria-hidden="true"></i></a>

</section>
