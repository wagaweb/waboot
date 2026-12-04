<div id="sidesearch-panel" class="slidein sidesearch" data-slidein-search
     role="dialog" aria-modal="true"
     aria-label="<?php esc_attr_e('Search the site', LANG_TEXTDOMAIN); ?>">

    <button type="button" data-slidein-close
            aria-label="<?php esc_attr_e('Close search', LANG_TEXTDOMAIN); ?>">
        <i class="fal fa-times" aria-hidden="true"></i>
    </button>

    <?php get_search_form(['input_attrs' => ['data-slidein-focus' => '']]); ?>

</div>
