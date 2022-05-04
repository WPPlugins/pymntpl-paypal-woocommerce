<?php

namespace PaymentPlugins\WooCommerce\PPCP\Rest\Routes;

class Cart extends AbstractCart {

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
		wc_maybe_define_constant( 'WOOCOMMERCE_CART', true );
		$this->calculate_totals();

		return $this->get_order_from_cart( $request );
	}

}