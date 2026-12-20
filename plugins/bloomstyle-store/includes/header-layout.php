<?php
/**
 * Black and white look: one-line header and "Help" links in the footer.
 *
 * On computers the logo, the main menu, the search box, the account icon and
 * the cart share one line. To keep the menu short, "Track your order",
 * "About Us" and "Contact Us" leave the header menu and show in the footer.
 * The phone header and the phone menu are not changed. The Astra settings
 * and the menu saved in WordPress are left as they are, so choosing another
 * colour scheme brings the old layout back.
 *
 * @package BloomStyle_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the one-line header is in use.
 *
 * @return bool
 */
function bloomstyle_one_line_header() {
	return ! is_admin() && 'mono' === bloomstyle_colour_scheme();
}

// One row only: see the note inside.
add_filter(
	'astra_get_option_header-desktop-items',
	function ( $items ) {
		if ( ! bloomstyle_one_line_header() || ! is_array( $items ) ) {
			return $items;
		}
		$all = array();
		foreach ( array( 'above', 'primary', 'below' ) as $row ) {
			if ( isset( $items[ $row ] ) && is_array( $items[ $row ] ) ) {
				foreach ( $items[ $row ] as $zone => $list ) {
					$all = array_merge( $all, (array) $list );
					$items[ $row ][ $zone ] = array();
				}
			}
		}
		// Logo on the left; menu, search, account and cart together on the right.
		$items['primary']['primary_left']  = array_values( array_intersect( array( 'logo' ), $all ) );
		$items['primary']['primary_right'] = array_values( array_intersect( array( 'menu-1', 'search', 'html-1', 'account', 'woo-cart' ), $all ) );
		return $items;
	}
);

/**
 * Whether a menu item is one of the pages that move to the footer.
 *
 * @param WP_Post $item Menu item.
 * @return bool
 */
function bloomstyle_is_footer_help_item( $item ) {
	if ( ! empty( $item->menu_item_parent ) ) {
		return false;
	}
	$url   = untrailingslashit( (string) $item->url );
	$track = function_exists( 'bloomstyle_tracking_page_url' ) ? untrailingslashit( (string) bloomstyle_tracking_page_url() ) : '';
	if ( '' !== $track && $url === $track ) {
		return true;
	}
	$slug  = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	$slug  = substr( $slug, strrpos( '/' . $slug, '/' ) );
	$title = strtolower( trim( wp_strip_all_tags( (string) $item->title ) ) );
	return in_array( $slug, array( 'track-your-order', 'track-order', 'about-us', 'about', 'contact-us', 'contact' ), true )
		|| in_array( $title, array( 'track your order', 'track order', 'about us', 'about', 'contact us', 'contact' ), true );
}

// Take those pages out of the header menu and the phone menu; they are in the footer.
add_filter(
	'wp_nav_menu_objects',
	function ( $items, $args ) {
		if ( ! bloomstyle_one_line_header() || empty( $args->theme_location ) || ! in_array( $args->theme_location, array( 'primary', 'mobile_menu' ), true ) ) {
			return $items;
		}
		return array_values( array_filter( $items, function ( $item ) {
			return ! bloomstyle_is_footer_help_item( $item );
		} ) );
	},
	10,
	2
);

/**
 * Links for the footer's "Help" list: the pages taken out of the header menu,
 * in the menu's order, without repeats.
 *
 * @return array Each an array of url and title.
 */
function bloomstyle_footer_help_links() {
	if ( ! bloomstyle_one_line_header() ) {
		return array();
	}
	$locations = get_nav_menu_locations();
	if ( empty( $locations['primary'] ) ) {
		return array();
	}
	$links = array();
	foreach ( (array) wp_get_nav_menu_items( $locations['primary'] ) as $item ) {
		if ( bloomstyle_is_footer_help_item( $item ) ) {
			$key = untrailingslashit( $item->url );
			if ( ! isset( $links[ $key ] ) ) {
				$links[ $key ] = array(
					'url'   => $item->url,
					'title' => wp_strip_all_tags( $item->title ),
				);
			}
		}
	}
	return array_values( $links );
}

/**
 * Discount for a product on sale, in whole per cent (the largest, for
 * products with options).
 *
 * @param WC_Product $product Product.
 * @return int 0 when there is none.
 */
function bloomstyle_sale_percent( $product ) {
	$best = 0;
	$list = $product->is_type( 'variable' ) ? array_map( 'wc_get_product', $product->get_visible_children() ) : array( $product );
	foreach ( array_filter( $list ) as $item ) {
		$regular = (float) $item->get_regular_price();
		$sale    = (float) $item->get_sale_price();
		if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
			$best = max( $best, (int) round( ( $regular - $sale ) / $regular * 100 ) );
		}
	}
	return $best;
}

// Sale labels show the discount, such as "-15%", instead of "Sale!".
add_filter(
	'gettext',
	function ( $translation, $text, $domain ) {
		if ( 'Sale!' !== $text || ! in_array( $domain, array( 'astra', 'woocommerce' ), true ) || ! bloomstyle_one_line_header() ) {
			return $translation;
		}
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return $translation;
		}
		$percent = bloomstyle_sale_percent( $product );
		/* translators: %d: discount in per cent. */
		return $percent ? sprintf( __( '-%d%%', 'bloomstyle-store' ), $percent ) : $translation;
	},
	10,
	3
);

// Phone menu: also close it by tapping outside it, by tapping one of its
// links, or with the Escape key, so it can never get stuck open.
add_action(
	'wp_footer',
	function () {
		if ( ! bloomstyle_one_line_header() ) {
			return;
		}
		?>
		<script>
		(function () {
			function toggle() {
				return document.querySelector('.ast-mobile-header-wrap .menu-toggle.toggled');
			}
			function close() {
				var t = toggle();
				if (t) {
					t.click();
				}
			}
			document.addEventListener('click', function (e) {
				if (!toggle()) {
					return;
				}
				var inMenu = e.target.closest('.ast-mobile-header-content');
				var onButton = e.target.closest('.ast-mobile-header-wrap .menu-toggle');
				if (onButton) {
					return;
				}
				if (!inMenu) {
					e.preventDefault();
					close();
					return;
				}
				var link = e.target.closest('a.menu-link');
				if (link && link.getAttribute('href') && link.getAttribute('href') !== '#') {
					setTimeout(close, 0);
				}
			}, true);
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') {
					close();
				}
			});
		})();
		</script>
		<?php
	},
	99
);
