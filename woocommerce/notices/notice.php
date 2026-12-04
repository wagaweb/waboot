<?php
/**
 * Show messages
 *
 * Override of woocommerce/templates/notices/notice.php (v10.4.0).
 *
 * Differences from the default: an icon and a hidden "Information:" label before each message, so
 * the notice type does not rely on the background colour alone.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $notices ) {
	return;
}

?>

<?php foreach ( $notices as $notice ) : ?>
	<div class="woocommerce-info"<?php echo wc_get_notice_data_attr( $notice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> role="status">
		<i class="fas fa-info-circle" aria-hidden="true"></i>
		<span class="screen-reader-text"><?php esc_html_e( 'Information:', LANG_TEXTDOMAIN ); ?></span>
		<?php echo wc_kses_notice( $notice['notice'] ); ?>
	</div>
<?php endforeach; ?>
