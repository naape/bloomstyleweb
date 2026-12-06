<?php
/**
 * Product page: under the description, show every other item in the same
 * category, newest first, instead of WooCommerce's few random "Related
 * products". Sold-out items follow the shop's usual rules.
 *
 * @package BloomStyleStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The product's own categories, leaving out a parent when the product is also
 * in one of its sub-categories, so a batik saree shows batik sarees, not every saree.
 *
 * @param int $product_id Product ID.
 * @return WP_Term[]
 */
function bloomstyle_product_own_categories( $product_id ) {
	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return array();
	}
	$parents = wp_list_pluck( $terms, 'parent' );
	return array_values(
		array_filter(
			$terms,
			function ( $term ) use ( $parents ) {
				return ! in_array( $term->term_id, array_map( 'intval', $parents ), true );
			}
		)
	);
}

add_filter(
	'woocommerce_related_products',
	function ( $ids, $product_id ) {
		$cats = bloomstyle_product_own_categories( $product_id );
		if ( ! $cats ) {
			return $ids;
		}
		$query = array(
			'status'     => 'publish',
			'visibility' => 'catalog',
			'category'   => wp_list_pluck( $cats, 'slug' ),
			'exclude'    => array( $product_id ),
			'limit'      => 200,
			'orderby'    => 'date',
			'order'      => 'DESC',
			'return'     => 'ids',
		);
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$query['stock_status'] = 'instock';
		}
		return wc_get_products( $query );
	},
	5, // Before the sold-out filter in category-stock.php.
	2
);

// Keep the category's order (newest first) rather than shuffling.
add_filter( 'woocommerce_product_related_posts_shuffle', '__return_false' );

add_filter(
	'woocommerce_output_related_products_args',
	function ( $args ) {
		$args['posts_per_page'] = 200;
		$args['orderby']        = 'date';
		$args['order']          = 'desc';
		return $args;
	},
	30 // After Astra, which sets one row.
);

// "More Batik Sarees" instead of "Related products".
add_filter(
	'woocommerce_product_related_products_heading',
	function ( $heading ) {
		$cats = is_product() ? bloomstyle_product_own_categories( get_the_ID() ) : array();
		/* translators: %s: category name. */
		return 1 === count( $cats ) ? sprintf( __( 'More %s', 'bloomstyle-store' ), $cats[0]->name ) : $heading;
	}
);
