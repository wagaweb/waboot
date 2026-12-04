<?php
/**
 * Show error messages
 *
 * Override of woocommerce/templates/notices/error.php (v8.6.0).
 *
 * Differences from the default:
 * - an icon and a hidden "Error:" label before each message, so the notice type does not rely on
 *   the background colour alone;
 * - class and role="alert" on a wrapping <div>: on the <ul> the role removed the list semantics
 *   and left the <li> without a list.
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
<div class="woocommerce-error" role="alert">
	<ul>
		<?php foreach ( $notices as $notice ) : ?>
			<li<?php echo wc_get_notice_data_attr( $notice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<i class="fas fa-exclamation-circle" aria-hidden="true"></i>
				<span class="screen-reader-text"><?php esc_html_e( 'Error:', LANG_TEXTDOMAIN ); ?></span>
				<?php echo wc_kses_notice( $notice['notice'] ); ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
