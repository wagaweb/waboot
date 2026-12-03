<?php

namespace Waboot\inc\hooks;

use function Waboot\inc\core\AssetsManager;

/**
 * Loads assets
 */
function assets(): void
{
    $assets = [];
    $assets['main-js'] = [
        'uri' => defined('WP_DEBUG') && WP_DEBUG ? get_template_directory_uri() . '/assets/dist/js/main.pkg.js' : get_template_directory_uri() . '/assets/dist/js/main.min.js',
        'path' => defined('WP_DEBUG') && WP_DEBUG ? get_template_directory() . '/assets/dist/js/main.pkg.js' : get_template_directory() . '/assets/dist/js/main.min.js',
        'type' => 'js',
        'deps' => ['jquery', 'slickslider-js', 'venobox-js'],
        'i10n' => [
            'name'   => 'wabootI18n',
            'params' => [
                'openSubmenu' => __( 'open submenu', LANG_TEXTDOMAIN ),
                'backLevel'   => __( 'Back to previous level', LANG_TEXTDOMAIN ),
                'prevSlide'   => __( 'Previous slide', LANG_TEXTDOMAIN ),
                'nextSlide'   => __( 'Next slide', LANG_TEXTDOMAIN ),
                'slideOf'     => __( 'Slide %1$s of %2$s', LANG_TEXTDOMAIN ),
            ],
        ],
    ];
    // $assets['owlcarousel-js'] = [
    //     'uri' => get_template_directory_uri() . '/assets/vendor/owlcarousel/owl.carousel.min.js',
    //     'path' => get_template_directory() . '/assets/vendor/owlcarousel/owl.carousel.min.js',
    //     'type' => 'js',
    //     'deps' => ['jquery'],
    //     //'loading_strategy' => 'defer'
    // ];
    $assets['slickslider-js'] = [
        'uri' => get_template_directory_uri() . '/assets/vendor/slickslider/slick.min.js',
        'path' => get_template_directory() . '/assets/vendor/slickslider/slick.min.js',
        'type' => 'js',
        'deps' => ['jquery'],
        // 'loading_strategy' => 'defer'
    ];
    $assets['venobox-js'] = [
        'uri' => get_template_directory_uri() . '/assets/vendor/venobox/venobox.min.js',
        'path' => get_template_directory() . '/assets/vendor/venobox/venobox.min.js',
        'type' => 'js',
        'deps' => ['jquery'],
        //'loading_strategy' => 'defer'
    ];
    $assets['main-style'] = [
        'uri' => get_template_directory_uri() . '/assets/dist/css/main.min.css',
        'path' => get_template_directory() . '/assets/dist/css/main.min.css',
        'type' => 'css',
    ];
    // $assets['owlcarousel-css'] = [
    //     'uri' => get_template_directory_uri() . '/assets/vendor/owlcarousel/owl.carousel.min.css',
    //     'path' => get_template_directory() . '/assets/vendor/owlcarousel/owl.carousel.min.css',
    //     'type' => 'css'
    // ];
    $assets['slickslider-css'] = [
        'uri' => get_template_directory_uri() . '/assets/vendor/slickslider/slick.min.css',
        'path' => get_template_directory() . '/assets/vendor/slickslider/slick.min.css',
        'type' => 'css',
        'loading_strategy' => 'defer'
    ];
    $assets['slickslider-theme-css'] = [
        'uri' => get_template_directory_uri() . '/assets/vendor/slickslider/slick-theme.min.css',
        'path' => get_template_directory() . '/assets/vendor/slickslider/slick-theme.min.css',
        'type' => 'css',
        'loading_strategy' => 'defer'
    ];
    $assets['venobox-css'] = [
        'uri' => get_template_directory_uri() . '/assets/vendor/venobox/venobox.min.css',
        'path' => get_template_directory() . '/assets/vendor/venobox/venobox.min.css',
        'type' => 'css',
    ];

    AssetsManager()->addAssets($assets);
    try {
        AssetsManager()->enqueue();
    } catch (\Exception $e) {
        trigger_error($e->getMessage(), E_USER_WARNING);
    }
}
add_action('wp_enqueue_scripts', __NAMESPACE__ . '\\assets', 11);

/**
 * Loads Admin Assets
 */
function editorStyle()
{
    add_editor_style('assets/dist/css/gutenberg.min.css');
}
add_action('init', __NAMESPACE__ . '\\editorStyle');

/**
 * Preload dei font self-hosted.
 *
 * Il foglio di stile e' render-blocking: senza questo il browser scopre il @font-face solo dopo
 * aver scaricato e interpretato main.min.css, quindi la richiesta del font parte tardi e il testo
 * lampeggia a ogni primo caricamento.
 *
 * Solo il latin normale: il corsivo e i due latin-ext sono condizionati da unicode-range e sulla
 * gran parte delle pagine non servono — precaricarli sarebbe banda buttata.
 */
function preloadFonts(): void
{
    $fonts = apply_filters('waboot/assets/fonts/preload', [
        get_template_directory_uri() . '/assets/src/fonts/inter-latin.woff2',
    ]);

    foreach ($fonts as $font) {
        //crossorigin anche se il font e' sullo stesso dominio: i font si scaricano sempre in modalita'
        //CORS, e senza l'attributo il browser scarica due volte lo stesso file
        printf(
            '<link rel="preload" as="font" type="font/woff2" href="%s" crossorigin>' . "\n",
            esc_url($font)
        );
    }
}
add_action('waboot/head/meta', __NAMESPACE__ . '\\preloadFonts');
