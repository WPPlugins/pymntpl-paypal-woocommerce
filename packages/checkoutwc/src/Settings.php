<?php

namespace PaymentPlugins\PPCP\CheckoutWC;

class Settings {

	public function __construct() {
		$this->initialize();
	}

	private function initialize() {
		add_filter( 'wc_ppcp_get_payment_section_options', [ $this, 'get_payment_sections' ] );
	}

	public function get_payment_sections( $options ) {
		if ( ! isset( $options['express_checkout'] ) ) {
			return $options + [ 'express_checkout' => __( 'Express Checkout', 'pymntpl-paypal-woocommerce' ) ];
		}

		return $options;
	}

}