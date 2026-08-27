<div class="slidein navigation-mobile" data-slidein-nav
     role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Menu di navigazione', LANG_TEXTDOMAIN); ?>">

    <?php if (\Waboot\inc\getLogo() !== '') : ?>
        <a class="logo--mobile" href="<?php echo home_url('/'); ?>">
            <?php \Waboot\inc\theLogo(false, 'header__logo'); ?>
        </a>
    <?php endif; ?>

    <button type="button" data-slidein-close aria-label="<?php esc_attr_e('Chiudi menu', LANG_TEXTDOMAIN); ?>">
        <i class="far fa-times" aria-hidden="true"></i>
    </button>

    <nav class="navigation-mobile__inner" aria-label="<?php esc_attr_e('Menu principale mobile', LANG_TEXTDOMAIN); ?>">

        <?php
        // Lo stesso menu ('main') è renderizzato anche nell'header desktop:
        // senza prefisso gli ID degli <li> sarebbero duplicati nel DOM (⚠️-3
        // dell'audit a11y). Prefissiamo gli ID solo per questa istanza mobile.
        $waboot_mobile_menu_item_id = static function ($id) {
            return 'mobile-' . $id;
        };
        add_filter('nav_menu_item_id', $waboot_mobile_menu_item_id);
        wp_nav_menu([
            'theme_location' => 'main',
            'menu_id'        => 'mobile-main-menu',
            'depth' => 0,
            'fallback_cb' => '__return_false',
            'container' => false,
            'menu_class' => apply_filters('waboot/navigation/main/class', 'navigation navbar-nav')
        ]);
        remove_filter('nav_menu_item_id', $waboot_mobile_menu_item_id);
        ?>

    </nav>

</div>
