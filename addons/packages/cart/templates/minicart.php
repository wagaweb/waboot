<div class="minicart" id="minicart-panel" data-minicart
     role="dialog" aria-modal="true"
     aria-label="<?php esc_attr_e('Carrello', LANG_TEXTDOMAIN); ?>"
     aria-hidden="true" inert>

    <button type="button" class="minicart__close" data-minicart-close
            aria-label="<?php esc_attr_e('Chiudi carrello', LANG_TEXTDOMAIN); ?>">
        <i class="fal fa-times" aria-hidden="true"></i>
    </button>

    <?php the_widget('WC_Widget_Cart'); ?>

</div>
