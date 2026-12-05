<?php
/**
 * A small WhatsApp button on every product, so a customer can ask about that
 * item. The chat opens with the item's name and link already typed. Uses the
 * WhatsApp number in Bloom Style > Settings; no number, no button.
 *
 * @package BloomStyleStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * WhatsApp chat link that asks about a product.
 *
 * @param WC_Product $product Product.
 * @return string Link, or '' when no WhatsApp number is set.
 */
function bloomstyle_whatsapp_ask_url( $product ) {
	$number = bloomstyle_setting( 'whatsapp_number' );
	if ( '' === $number || ! $product instanceof WC_Product ) {
		return '';
	}
	/* translators: 1: product name, 2: product link. */
	$text = sprintf( __( 'Hi Bloom Style, I would like to know more about this item: %1$s %2$s', 'bloomstyle-store' ), wp_strip_all_tags( $product->get_name() ), $product->get_permalink() );
	return 'https://wa.me/' . rawurlencode( $number ) . '?text=' . rawurlencode( $text );
}

// Product cards: a round icon on the photo's corner, so the card stays the same size.
add_action(
	'woocommerce_after_shop_loop_item',
	function () {
		global $product;
		$url = bloomstyle_whatsapp_ask_url( $product );
		if ( '' === $url ) {
			return;
		}
		/* translators: %s: product name. */
		$label = sprintf( __( 'Ask about %s on WhatsApp', 'bloomstyle-store' ), wp_strip_all_tags( $product->get_name() ) );
		echo '<a class="bs-wa-ask bs-wa-ask--card" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr__( 'Ask on WhatsApp', 'bloomstyle-store' ) . '">' . bloomstyle_icon( 'whatsapp' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	7 // After the photo link closes, before Astra closes the photo box.
);

/**
 * Product page button, printed once.
 */
function bloomstyle_whatsapp_ask_button() {
	static $done = false;
	global $product;
	$url = bloomstyle_whatsapp_ask_url( $product );
	if ( $done || '' === $url ) {
		return;
	}
	$done = true;
	echo '<p class="bs-wa-ask-row"><a class="bs-wa-ask bs-wa-ask--page" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . bloomstyle_icon( 'whatsapp' ) . '<span>' . esc_html__( 'Ask about this item on WhatsApp', 'bloomstyle-store' ) . '</span></a></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

// Product page: right under Add to cart. A sold-out item has no Add to cart,
// so it gets the button lower down instead.
add_action( 'woocommerce_after_add_to_cart_form', 'bloomstyle_whatsapp_ask_button', 5 );
add_action( 'woocommerce_single_product_summary', 'bloomstyle_whatsapp_ask_button', 35 );
