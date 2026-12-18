<?php
/**
 * Hide the stock line ("1 in stock") for chosen categories.
 *
 * Adds a "Hide stock availability" tick box to each product category. On the
 * page of an in-stock product in a ticked category, or in a sub-category of
 * one, the stock line under the price is left out. "Out of stock" still shows,
 * so shoppers know when an item has gone.
 *
 * @package BloomStyleStore
 */

defined( 'ABSPATH' ) || exit;

const BLOOMSTYLE_HIDE_STOCK_TEXT_META = 'bs_hide_stock_text';

/**
 * Ticked categories, with all their sub-categories.
 *
 * @return int[]
 */
function bloomstyle_stock_text_hidden_categories() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	// Read directly: WooCommerce rewrites category queries to sort them, which drops a meta_key condition.
	global $wpdb;
	$ticked = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT tm.term_id FROM {$wpdb->termmeta} tm INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id AND tt.taxonomy = 'product_cat' WHERE tm.meta_key = %s AND tm.meta_value = 'yes'",
			BLOOMSTYLE_HIDE_STOCK_TEXT_META
		)
	);
	$ids = array();
	foreach ( $ticked as $id ) {
		$children = get_term_children( (int) $id, 'product_cat' );
		$ids      = array_merge( $ids, array( (int) $id ), is_wp_error( $children ) ? array() : array_map( 'intval', $children ) );
	}
	$ids = array_values( array_unique( $ids ) );
	return $ids;
}

add_filter(
	'woocommerce_get_stock_html',
	function ( $html, $product ) {
		if ( '' === $html || ! $product instanceof WC_Product || ! $product->is_in_stock() ) {
			return $html;
		}
		$hidden = bloomstyle_stock_text_hidden_categories();
		if ( ! $hidden ) {
			return $html;
		}
		// A variation takes its categories from its main product.
		$id   = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$cats = wc_get_product_cat_ids( $id );
		return array_intersect( array_map( 'intval', $cats ), $hidden ) ? '' : $html;
	},
	20, // After Astra, which rebuilds the line as "Availability: …" on product pages.
	2
);

/* ---------- Admin: the tick box on each category ---------- */

add_action(
	'product_cat_add_form_fields',
	function () {
		echo '<div class="form-field"><label><input type="checkbox" name="bs_hide_stock_text" value="yes"> ' . esc_html__( 'Hide stock availability', 'bloomstyle-store' ) . '</label>';
		echo '<input type="hidden" name="bs_hide_stock_text_present" value="1">';
		echo '<p>' . esc_html__( 'Product pages in this category and its sub-categories do not show how many are in stock. "Out of stock" still shows.', 'bloomstyle-store' ) . '</p></div>';
	},
	20
);

add_action(
	'product_cat_edit_form_fields',
	function ( $term ) {
		$on = 'yes' === get_term_meta( $term->term_id, BLOOMSTYLE_HIDE_STOCK_TEXT_META, true );
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Stock availability', 'bloomstyle-store' ) . '</th><td>';
		echo '<label><input type="checkbox" name="bs_hide_stock_text" value="yes"' . checked( $on, true, false ) . '> ' . esc_html__( 'Hide stock availability', 'bloomstyle-store' ) . '</label>';
		echo '<input type="hidden" name="bs_hide_stock_text_present" value="1">';
		echo '<p class="description">' . esc_html__( 'Product pages in this category and its sub-categories do not show how many are in stock. "Out of stock" still shows.', 'bloomstyle-store' ) . '</p></td></tr>';
	},
	20
);

/**
 * Save the tick box. WordPress checks the category form's own nonce first.
 *
 * @param int $term_id Category ID.
 */
function bloomstyle_save_hide_stock_text( $term_id ) {
	// Quick Edit does not include the box, so leave the value alone there.
	if ( ! isset( $_POST['bs_hide_stock_text_present'] ) || ! current_user_can( 'manage_product_terms' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	if ( isset( $_POST['bs_hide_stock_text'] ) && 'yes' === $_POST['bs_hide_stock_text'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_term_meta( $term_id, BLOOMSTYLE_HIDE_STOCK_TEXT_META, 'yes' );
	} else {
		delete_term_meta( $term_id, BLOOMSTYLE_HIDE_STOCK_TEXT_META );
	}
}
add_action( 'created_product_cat', 'bloomstyle_save_hide_stock_text' );
add_action( 'edited_product_cat', 'bloomstyle_save_hide_stock_text' );
