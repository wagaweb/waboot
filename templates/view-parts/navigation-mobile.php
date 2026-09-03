<div id="navigation-mobile-panel" class="slidein navigation-mobile" data-slidein-nav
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
        wp_nav_menu([
            'theme_location' => 'main',
            'menu_id'        => 'mobile-main-menu',
            'depth' => 0,
            'fallback_cb' => '__return_false',
            'container' => false,
            'menu_class' => apply_filters('waboot/navigation/main/class', 'navigation navbar-nav')
        ]);
        ?>

    </nav>

    <?php
    $wabootDrawerLinks = apply_filters('waboot/navigation/mobile/links', function_exists('wc_get_page_permalink') ? [
        [
            'url'   => wc_get_page_permalink('myaccount'),
            'label' => __('Il mio account', LANG_TEXTDOMAIN),
            'icon'  => 'fa-user',
        ],
        [
            'url'   => \Waboot\inc\getWishlistUrl(),
            'label' => __('Lista dei desideri', LANG_TEXTDOMAIN),
            'icon'  => 'fa-heart',
        ],
    ] : []);
    ?>

    <?php if (!empty($wabootDrawerLinks)) : ?>
        <ul class="navigation-mobile__links">
            <?php foreach ($wabootDrawerLinks as $link) : ?>
                <li>
                    <a href="<?php echo esc_url($link['url']); ?>">
                        <i class="fal <?php echo esc_attr($link['icon']); ?>" aria-hidden="true"></i>
                        <?php echo esc_html($link['label']); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

</div>
