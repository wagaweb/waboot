<div id="sidesearch-panel" class="slidein sidesearch" data-slidein-search
     role="dialog" aria-modal="true"
     aria-label="<?php esc_attr_e('Cerca nel sito', LANG_TEXTDOMAIN); ?>">

    <button type="button" data-slidein-close
            aria-label="<?php esc_attr_e('Chiudi ricerca', LANG_TEXTDOMAIN); ?>">
        <i class="fal fa-times" aria-hidden="true"></i>
    </button>

    <form id="searchform" class="search__form" role="search"
          aria-label="<?php esc_attr_e('Ricerca nel sito', LANG_TEXTDOMAIN); ?>"
          action="<?php echo site_url(); ?>" method="get">
        <label for="s" class="sr-only"><?php esc_html_e('Cerca', LANG_TEXTDOMAIN); ?></label>
        <input id="s" name="s" type="search" data-slidein-focus
               placeholder="<?php esc_attr_e('Search &hellip;', LANG_TEXTDOMAIN); ?>"
               value="<?php echo esc_attr( get_search_query() ); ?>"
               autocomplete="off">
        <button class="btn" id="searchsubmit" type="submit" name="submit">
            <?php esc_html_e('Search', LANG_TEXTDOMAIN); ?>
        </button>
    </form>

</div>
