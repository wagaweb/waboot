<?php
/**
 * Shop breadcrumb
 *
 * Override di woocommerce/templates/global/breadcrumb.php (v2.3.0).
 *
 * Differenze dal default:
 * - il percorso è una lista ordinata (nav > ol > li);
 * - la pagina corrente porta aria-current="page";
 * - il separatore arriva dal CSS (li + li::before in woocommerce/_global.scss), così non viene
 *   annunciato come "slash" fra un elemento e l'altro.
 *
 * $before, $after e $delimiter da 'woocommerce_breadcrumb_defaults' sono ignorati di proposito.
 *
 * @see     woocommerce_breadcrumb()
 * @package Waboot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( empty( $breadcrumb ) ) {
    return;
}

$lastIndex = count( $breadcrumb ) - 1;
?>
<nav class="woocommerce-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'woocommerce' ); ?>">
    <ol class="woocommerce-breadcrumb__list">
        <?php foreach ( $breadcrumb as $key => $crumb ) : ?>
            <?php $isCurrent = $key === $lastIndex; ?>
            <li class="woocommerce-breadcrumb__item">
                <?php if ( ! empty( $crumb[1] ) && ! $isCurrent ) : ?>
                    <a href="<?php echo esc_url( $crumb[1] ); ?>"><?php echo esc_html( $crumb[0] ); ?></a>
                <?php else : ?>
                    <span<?php echo $isCurrent ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $crumb[0] ); ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
