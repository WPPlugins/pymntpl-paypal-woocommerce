<?php

namespace PaymentPlugins\WooCommerce\PPCP\Rest\Routes;

use PaymentPlugins\PayPalSDK\PayPalClient;
use PaymentPlugins\WooCommerce\PPCP\Admin\Settings\AdvancedSettings;
use PaymentPlugins\WooCommerce\PPCP\Cache\CacheInterface;
use PaymentPlugins\WooCommerce\PPCP\Constants;
use PaymentPlugins\WooCommerce\PPCP\Factories\CoreFactories;
use PaymentPlugins\WooCommerce\PPCP\Logger;
use PaymentPlugins\WooCommerce\PPCP\Utils;

/**
 * Route that is called when the PayPal integration requests an order ID.
 */
class CartOrder extends AbstractCart {

	private $settings;

	public function __construct( AdvancedSettings $settings, ...$args ) {
		parent::__construct( ...$args );
		$this->settings = $settings;
	}

	public function get_path() {
		return 'cart/order';
	}

	public function get_routes() {
		return [
			[
				'methods'  => \WP_REST_Server::CREATABLE,
				'callback' => [ $this, 'handle_request' ],
				'args'     => [
					'payment_method' => [
						'required' => true
					]
				]
			]
		];
	}

	public function handle_post_request( \WP_REST_Request $request ) {
		wc_maybe_define_constant( 'WOOCOMMERCE_CHECKOUT', true );
		$this->update_customer_data( WC()->customer, $request );
		$this->populate_post_data( $request );
		$this->calculate_totals();
		$order = $this->get_order_from_cart( $request );
		try {
			if ( $this->is_checkout_initiated( $request ) && $this->is_checkout_validation_enabled() ) {
				$this->validate_checkout_fields( WC()->customer );
			}

			$result = $this->client->orders->create( $order );
			if ( is_wp_error( $result ) ) {
				throw new \Exception( $result->get_error_message() );
			}
			$this->cache->set( Constants::CAN_UPDATE_ORDER_DATA, true );
			$this->cache->set( Constants::PAYPAL_ORDER_ID, $result->id );

			return $result->id;
		} catch ( \Exception $e ) {
			$this->logger->error( sprintf( 'Error creating PayPal order. Msg:%s Params: %s', $e->getMessage(), print_r( $order->toArray(), true ) ) );
			throw new \Exception( $e->getMessage(), 400 );
		}
	}

	/**
	 * @param \WC_Customer     $customer
	 * @param \WP_REST_Request $request
	 */
	private function update_customer_data( $customer, $request ) {
		$customer->set_billing_email( isset( $request['billing_email'] ) ? $request['billing_email'] : null );
		$customer->set_billing_phone( isset( $request['billing_phone'] ) ? $request['billing_phone'] : null );
		$fields         = [ 'first_name', 'last_name', 'country', 'state', 'postcode', 'city', 'address_1', 'address_2' ];
		$billing_prefix = apply_filters( 'wc_ppcp_cart_order_billing_prefix', 'billing', $request );
		$props          = [];
		foreach ( $fields as $field ) {
			$key                     = "{$billing_prefix}_{$field}";
			$props["billing_$field"] = isset( $request[ $key ] ) ? wc_clean( wp_unslash( $request[ $key ] ) ) : null;
		}
		if ( wc_ship_to_billing_address_only() ) {
			$customer->set_props( $props );
		} else {
			$shipping_prefix = apply_filters( 'wc_ppcp_cart_order_shipping_prefix', isset( $request['ship_to_different_address'] ) ? 'shipping' : 'billing', $request );
			foreach ( $fields as $field ) {
				$key                      = "{$shipping_prefix}_{$field}";
				$props["shipping_$field"] = isset( $request[ $key ] ) ? wc_clean( wp_unslash( $request[ $key ] ) ) : null;
			}
			$customer->set_props( $props );
		}
	}

	/**
	 * @param \WC_Customer $customer
	 *
	 * @return void
	 */
	private function validate_checkout_fields( $customer ) {
		// validate billing fields
		$country = $customer->get_billing_country();
		if ( ! $country ) {
			$country = WC()->countries->get_base_country();
			if ( ! $country ) {
				throw new \Exception( 'Country is required' );
			}
		}
		$keys = [ 'billing_' ];
		if ( WC()->cart && WC()->cart->needs_shipping() ) {
			$keys[] = 'shipping_';
		}
		foreach ( $keys as $address_type ) {
			$fields         = WC()->countries->get_address_fields( $country, $address_type );
			$address_prefix = substr( $address_type, 0, strlen( $address_type ) - 1 );
			$address        = [
				'first_name' => $customer->{"get_{$address_prefix}_first_name"}(),
				'last_name'  => $customer->{"get_{$address_prefix}_last_name"}(),
				'country'    => $country,
				'state'      => $customer->{"get_{$address_prefix}_state"}(),
				'city'       => $customer->{"get_{$address_prefix}_city"}(),
				'postcode'   => $customer->{"get_{$address_prefix}_postcode"}(),
				'address_1'  => $customer->{"get_{$address_prefix}_address_1"}(),
				'address_2'  => $customer->{"get_{$address_prefix}_address_2"}()
			];
			if ( $address_prefix === 'billing' ) {
				$address['email'] = $customer->get_billing_email();
				$address['phone'] = $customer->get_billing_phone();
			}
			foreach ( $fields as $key => $field ) {
				// from billing_first_name => first_name
				$address_key = substr( $key, strlen( $address_type ) );
				$value       = isset( $address[ $address_key ] ) ? $address[ $address_key ] : null;
				if ( isset( $field['required'] ) && $field['required'] ) {
					if ( ! \is_string( $value ) || ! strlen( $value ) ) {
						$field_label = isset( $field['label'] ) ? $field['label'] : $key;

						throw new \Exception( sprintf( __( '%s is a required field.', 'woocommerce' ), esc_html( $field_label ) ) );
					}
				}
			}
		}
	}

	/**
	 * @param $request
	 *
	 * @since 1.0.28
	 * @return bool
	 */
	private function is_checkout_initiated( $request ) {
		return isset( $request['ppcp_payment_type'] ) && $request['ppcp_payment_type'] === 'checkout';
	}

	/**
	 * @since 1.0.28
	 * @return bool
	 */
	private function is_checkout_validation_enabled() {
		return \wc_string_to_bool( $this->settings->get_option( 'validate_checkout', 'no' ) );;
	}

}