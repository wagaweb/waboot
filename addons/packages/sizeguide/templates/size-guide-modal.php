<div id="sizes-guide" class="modal js-modal-sizes"
     role="dialog"
     aria-modal="true"
     aria-hidden="true"
     aria-label="<?php esc_attr_e('Guida alle taglie', LANG_TEXTDOMAIN); ?>"
     inert>
    <div class="modal__content">
        <button type="button" class="modal__close" aria-label="<?php esc_attr_e('Chiudi', LANG_TEXTDOMAIN); ?>">
            <span aria-hidden="true"></span>
            <span aria-hidden="true"></span>
        </button>
        <div class="sizes-modal">
            <?php echo apply_filters('the_content', $size->post_content); ?>
        </div>
    </div>
</div>
