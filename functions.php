<?php

define('LANG_TEXTDOMAIN', 'waboot');

try{
    require_once get_template_directory().'/vendor/autoload.php';
    require_once get_template_directory().'/inc/bootstrap.php';

    \Waboot\inc\initWaboot();

    /*
     * Additional files
     */
    $additionalDeps = [
        'inc/multilanguage-functions.php',
        'inc/order_stats/functions.php',
        'inc/order_stats/hooks.php',
        'inc/feeds/functions.php',
        'inc/feeds/hooks.php',
        'inc/woocommerce-helpers.php',
        'inc/hooks/gravityform/hooks.php',
        'inc/hooks/woocommerce/woocommerce.php',
        'inc/hooks/woocommerce/addresses.php',
        'inc/hooks/woocommerce/woocommerce-endpoints.php',
        'inc/hooks/woocommerce/woocommerce-listing.php',
        'inc/hooks/woocommerce/woocommerce-filters.php',
        'inc/hooks/woocommerce/woocommerce-product.php',
        'inc/hooks/woocommerce/woocommerce-cart.php',
        'inc/hooks/woocommerce/woocommerce-checkout.php',
        'inc/hooks/woocommerce/woocommerce-search.php',
        'inc/hooks/woocommerce/woocommerce-wishlist.php',
        'inc/hooks/woocommerce/woocommerce-order.php',
        'inc/hooks/woocommerce/woocommerce-coupon.php',
        'inc/cli.php',
    ];
    \Waboot\inc\core\safeRequireFiles($additionalDeps);

    /*
     * Addons
     * Do not keep enabled 'invoicing' if step-checkout.php is enabled in 'checkout' addon bootstrap.php
     */
    add_filter('waboot/addons/disabled', function(){
        return [
            'invoicing'
        ];
    });
    \Waboot\inc\loadAddons();
}catch (\Throwable $e){
    echo $e->getMessage();
}