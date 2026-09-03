<div class="header__inner">

    <div class="header__logo">

        <a href="<?php echo home_url('/'); ?>">
            <?php if (\Waboot\inc\getLogo() !== '') : ?>
                <?php \Waboot\inc\theLogo(false, 'header__logo'); ?>
            <?php else : ?>
                <?php echo get_bloginfo('name'); ?>
            <?php endif; ?>
        </a>

    </div>

    <button type="button" class="header__toggle header__link--nav slidein-nav__toggle" aria-label="<?php esc_attr_e('Menu di navigazione', LANG_TEXTDOMAIN); ?>" aria-haspopup="dialog" aria-expanded="false" aria-controls="navigation-mobile-panel">
        <span aria-hidden="true"><span class="icon-bar"></span><span class="icon-bar"></span><span class="icon-bar"></span></span>
    </button>

    <nav class="header__navigation" aria-label="<?php esc_attr_e('Menu principale', LANG_TEXTDOMAIN); ?>">
        <?php wp_nav_menu([
            'theme_location' => 'main',
            'depth' => 0,
            'fallback_cb' => '__return_false',
            'container' => false,
            'menu_class' => apply_filters('waboot/navigation/main/class', 'navigation navbar-nav')
        ]); ?>
    </nav>

    <div class="header__icons shop__icons">

        <?php if(is_checkout()) : ?>

            <a href="<?php echo wc_get_page_permalink( 'cart' ); ?>" aria-label="<?php esc_attr_e('Torna al carrello', LANG_TEXTDOMAIN); ?>">
                <i class="fal fa-chevron-left" aria-hidden="true"></i>
                <span><?php esc_html_e('Torna al carrello', LANG_TEXTDOMAIN); ?></span>
            </a>

        <?php else : ?>

            <button type="button" class="header__link--search slidein-search__toggle"
                    aria-label="<?php esc_attr_e('Cerca', LANG_TEXTDOMAIN); ?>"
                    aria-haspopup="dialog" aria-expanded="false"
                    aria-controls="sidesearch-panel">
                <i class="fal fa-search" aria-hidden="true"></i>
            </button>
            <a class="header__link--account" href="<?php echo esc_url( wc_get_page_permalink('myaccount') ); ?>" aria-label="<?php esc_attr_e('Il mio account', LANG_TEXTDOMAIN); ?>">
                <i class="fal fa-user" aria-hidden="true"></i>
            </a>
            <a class="header__link--wishlist" href="<?php echo esc_url( \Waboot\inc\getWishlistUrl() ); ?>" aria-label="<?php esc_attr_e('Lista dei desideri', LANG_TEXTDOMAIN); ?>">
                <i class="fal fa-heart" aria-hidden="true"></i>
            </a>

            <?php if(!is_cart() && !is_checkout()) : ?>
                <button type="button" class="minicart-toggle" id="minicart-toggle"
                        aria-label="<?php esc_attr_e('Carrello', LANG_TEXTDOMAIN); ?>"
                        aria-haspopup="dialog" aria-expanded="false"
                        aria-controls="minicart-panel">
                    <span class="minicart__counter" data-cart-items aria-live="polite" aria-atomic="true"></span>
                    <i class="fal fa-shopping-bag" aria-hidden="true"></i>
                </button>
            <?php endif; ?>

        <?php endif; ?>

    </div>

</div>