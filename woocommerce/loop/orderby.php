<?php
/**
 * Show options for ordering
 *
 * Override di woocommerce/templates/loop/orderby.php (v9.7.0).
 *
 * Differenze dal default:
 * - stampa sempre un pulsante di invio. WooCommerce si affida all'auto-submit sul `change` della
 *   select (WCAG 3.2.2, e inerte senza JavaScript); l'auto-submit è neutralizzato in
 *   assets/src/js/frontend/catalogOrdering.js, quindi il pulsante è l'unico modo di applicare
 *   l'ordinamento;
 * - l'etichetta è sempre visibile, non un aria-label.
 *
 * @see     woocommerce_catalog_ordering()
 * @package Waboot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$id_suffix = wp_unique_id();
?>
<form class="woocommerce-ordering" method="get">
    <label for="woocommerce-orderby-<?php echo esc_attr( $id_suffix ); ?>">
        <?php echo esc_html__( 'Sort by', 'woocommerce' ); ?>
    </label>
    <select
        name="orderby"
        class="orderby"
        id="woocommerce-orderby-<?php echo esc_attr( $id_suffix ); ?>"
    >
        <?php foreach ( $catalog_orderby_options as $id => $name ) : ?>
            <option value="<?php echo esc_attr( $id ); ?>" <?php selected( $orderby, $id ); ?>><?php echo esc_html( $name ); ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="woocommerce-ordering__submit button">
        <?php esc_html_e( 'Applica', LANG_TEXTDOMAIN ); ?>
    </button>
    <input type="hidden" name="paged" value="1" />
    <?php wc_query_string_form_fields( null, array( 'orderby', 'submit', 'paged', 'product-page' ) ); ?>
</form>
