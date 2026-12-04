<?php
/**
 * Show messages
 *
 * Override of woocommerce/templates/notices/success.php (v8.6.0).
 *
 * Differences from the default: an icon and a hidden "Success:" label before each message, so
 * the notice type does not rely on the background colour alone.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $notices ) {
	return;
}

?>

<?php foreach ( $notices as $notice ) : ?>
	<div class="woocommerce-message"<?php echo wc_get_notice_data_attr( $notice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> role="alert">
		<i class="fas fa-check-circle" aria-hidden="true"></i>
		<span class="screen-reader-text"><?php esc_html_e( 'Success:', LANG_TEXTDOMAIN ); ?></span>
		<?php echo wc_kses_notice( $notice['notice'] ); ?>
	</div>
<?php endforeach; ?>
