<?php
/**
 * Result Count
 *
 * Override di woocommerce/templates/loop/result-count.php (v9.9.0).
 *
 * Differenze dal default:
 * - role="status" invece di role="alert": un conteggio non è un messaggio urgente e non deve
 *   interrompere lo screen reader;
 * - aggiunto data-total, letto da assets/src/js/frontend/catalogLoadMore.js per riscrivere la
 *   frase mentre i prodotti vengono accodati (il template gira solo per la prima pagina).
 *
 * Il resto è identico all'originale, per restare facile da confrontare.
 *
 * @see     woocommerce_result_count()
 * @package Waboot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<p class="woocommerce-result-count" role="status" aria-relevant="all" data-total="<?php echo (int) $total; ?>" <?php echo ( empty( $orderedby ) || 1 === intval( $total ) ) ? '' : 'data-is-sorted-by="true"'; ?>>
    <?php
    // phpcs:disable WordPress.Security
    if ( 1 === intval( $total ) ) {
        _e( 'Showing the single result', 'woocommerce' );
    } elseif ( $total <= $per_page || -1 === $per_page ) {
        $orderedby_placeholder = empty( $orderedby ) ? '%2$s' : '<span class="screen-reader-text">%2$s</span>';
        /* translators: 1: total results 2: sorted by */
        printf( _n( 'Showing all %1$d result', 'Showing all %1$d results', $total, 'woocommerce' ) . $orderedby_placeholder, $total, esc_html( $orderedby ) );
    } else {
        $first                 = ( $per_page * $current ) - $per_page + 1;
        $last                  = min( $total, $per_page * $current );
        $orderedby_placeholder = empty( $orderedby ) ? '%4$s' : '<span class="screen-reader-text">%4$s</span>';
        /* translators: 1: first result 2: last result 3: total results 4: sorted by */
        printf( _nx( 'Showing %1$d&ndash;%2$d of %3$d result', 'Showing %1$d&ndash;%2$d of %3$d results', $total, 'with first and last result', 'woocommerce' ) . $orderedby_placeholder, $first, $last, $total, esc_html( $orderedby ) );
    }
    // phpcs:enable WordPress.Security
    ?>
</p>
