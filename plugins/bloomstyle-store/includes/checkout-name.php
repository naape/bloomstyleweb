<?php
/**
 * Shorter checkout: one Name box instead of first and last name, an optional
 * email address and a required mobile number.
 *
 * WooCommerce still keeps a first and last name on every order, which card
 * payment and the emails use, so the name is split at its last space when the
 * order is placed: "Kamal Perera" becomes Kamal and Perera.
 *
 * @package BloomStyleStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Split a full name at its last space.
 *
 * @param string $name Name as typed.
 * @return string[] First name(s) and last name; the last name is '' for a single word.
 */
function bloomstyle_split_name( $name ) {
	$name = trim( preg_replace( '/\s+/u', ' ', (string) $name ) );
	$cut  = strrpos( $name, ' ' );
	if ( false === $cut ) {
		return array( $name, '' );
	}
	return array( substr( $name, 0, $cut ), substr( $name, $cut + 1 ) );
}

// One Name box, for the billing and delivery address, at checkout and in My Account.
add_filter(
	'woocommerce_default_address_fields',
	function ( $fields ) {
		if ( isset( $fields['first_name'] ) ) {
			$fields['first_name']['label']        = __( 'Name', 'bloomstyle-store' );
			$fields['first_name']['class']        = array( 'form-row-wide' );
			$fields['first_name']['autocomplete'] = 'name';
		}
		unset( $fields['last_name'] );
		// WooCommerce's address script relabels this box from here when the country loads.
		if ( isset( $fields['phone'] ) ) {
			$fields['phone']['label'] = __( 'Mobile number', 'bloomstyle-store' );
		}
		return $fields;
	},
	20
);

// Email optional, mobile number required.
add_filter(
	'pre_option_woocommerce_checkout_phone_field',
	function () {
		return 'required';
	}
);

add_filter(
	'woocommerce_billing_fields',
	function ( $fields ) {
		if ( isset( $fields['billing_email'] ) ) {
			$fields['billing_email']['required']    = false;
			$fields['billing_email']['description'] = __( 'For your order receipt and delivery updates.', 'bloomstyle-store' );
		}
		if ( isset( $fields['billing_phone'] ) ) {
			$fields['billing_phone']['required'] = true;
		}
		return $fields;
	},
	20
);

/**
 * The full name stored for a customer, for the Name box.
 *
 * @param WC_Customer|null $customer Customer.
 * @param string           $type     billing or shipping.
 * @return string
 */
function bloomstyle_customer_full_name( $customer, $type ) {
	if ( ! $customer instanceof WC_Customer ) {
		return '';
	}
	return trim( $customer->{"get_{$type}_first_name"}() . ' ' . $customer->{"get_{$type}_last_name"}() );
}

// Show the whole stored name in the Name box, so a returning customer's last name is kept.
add_filter(
	'woocommerce_checkout_get_value',
	function ( $value, $input ) {
		if ( null !== $value || ! in_array( $input, array( 'billing_first_name', 'shipping_first_name' ), true ) ) {
			return $value;
		}
		$customer = is_user_logged_in() ? new WC_Customer( get_current_user_id() ) : ( WC()->customer ? WC()->customer : null );
		$name     = bloomstyle_customer_full_name( $customer, strtok( $input, '_' ) );
		return '' === $name ? null : $name;
	},
	10,
	2
);

add_filter(
	'woocommerce_my_account_edit_address_field_value',
	function ( $value, $key, $type ) {
		if ( $type . '_first_name' !== $key ) {
			return $value;
		}
		$name = bloomstyle_customer_full_name( new WC_Customer( get_current_user_id() ), $type );
		return '' === $name ? $value : $name;
	},
	10,
	3
);

// Split the name when the order is placed.
add_filter(
	'woocommerce_checkout_posted_data',
	function ( $data ) {
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			if ( isset( $data[ $type . '_first_name' ] ) ) {
				list( $data[ $type . '_first_name' ], $data[ $type . '_last_name' ] ) = bloomstyle_split_name( $data[ $type . '_first_name' ] );
			}
		}
		return $data;
	},
	5
);

// And when a customer edits an address in My Account.
add_action(
	'woocommerce_after_save_address_validation',
	function ( $user_id, $type, $address = array(), $customer = null ) {
		if ( ! $customer instanceof WC_Customer || ! in_array( $type, array( 'billing', 'shipping' ), true ) ) {
			return;
		}
		list( $first, $last ) = bloomstyle_split_name( $customer->{"get_{$type}_first_name"}() );
		$customer->{"set_{$type}_first_name"}( $first );
		$customer->{"set_{$type}_last_name"}( $last );
	},
	10,
	4
);

// Card payment (PayHere) needs an email address and a first and last name, and
// Koko needs an email address, so ask for them only when paying that way.
add_action(
	'woocommerce_after_checkout_validation',
	function ( $data, $errors ) {
		$method = isset( $data['payment_method'] ) ? $data['payment_method'] : '';
		if ( ! in_array( $method, array( 'payhere', 'darazbnpl' ), true ) ) {
			return;
		}
		if ( empty( $data['billing_email'] ) ) {
			$errors->add( 'billing_email_required', __( 'Please enter your email address to pay online. The payment page sends your receipt there.', 'bloomstyle-store' ) );
		}
		if ( 'payhere' === $method && ! empty( $data['billing_first_name'] ) && empty( $data['billing_last_name'] ) ) {
			$errors->add( 'billing_name_full', __( 'Please enter your full name, first and last, to pay by card.', 'bloomstyle-store' ) );
		}
	},
	10,
	2
);

// No "I have read and agree to the terms and conditions" tick box at checkout.
// The terms page stays linked in the footer.
add_filter( 'woocommerce_checkout_show_terms', '__return_false' );
