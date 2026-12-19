<?php
/**
 * Falling snow for the festive season.
 *
 * Switched on and off under Bloom Style > Settings > Falling snow, with an
 * optional last day after which it stops by itself. It is drawn behind clicks
 * (nothing on the page is blocked), skipped on the cart and checkout, and not
 * shown to visitors whose device asks for less motion.
 *
 * @package BloomStyleStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the snow shows today.
 *
 * @return bool
 */
function bloomstyle_snow_active() {
	// The black and white look keeps the page plain: no snow.
	if ( ! bloomstyle_setting( 'snow_on' ) || 'mono' === bloomstyle_colour_scheme() ) {
		return false;
	}
	$until = (string) bloomstyle_setting( 'snow_until' );
	// Dates are compared as YYYY-MM-DD in the shop's own time zone.
	return '' === $until || wp_date( 'Y-m-d' ) <= $until;
}

/**
 * A stored "last day" value, checked.
 *
 * @param mixed $value Raw value.
 * @return string YYYY-MM-DD or ''.
 */
function bloomstyle_clean_snow_until( $value ) {
	$value = trim( (string) $value );
	$date  = DateTime::createFromFormat( '!Y-m-d', $value );
	return $date && $date->format( 'Y-m-d' ) === $value ? $value : '';
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! bloomstyle_snow_active() || ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) ) {
			return;
		}
		wp_enqueue_script( 'bloomstyle-snow', BLOOMSTYLE_STORE_URL . 'assets/snow.js', array(), BLOOMSTYLE_STORE_VERSION, true );
	}
);
