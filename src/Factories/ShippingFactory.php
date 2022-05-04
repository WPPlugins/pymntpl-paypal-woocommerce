<?php

namespace PaymentPlugins\WooCommerce\PPCP\Factories;

use PaymentPlugins\PayPalSDK\Shipping;

class ShippingFactory extends AbstractFactory {

	public function from_customer( $prefix = 'billing' ) {
		return ( new Shipping() )
			->setName( $this->factories->name->from_customer() )
			->setAddress( $this->factories->address->from_customer( $prefix ) )
			->setOptions( $this->factories->shippingOptions->from_cart() );
	}

	public function from_order( $prefix = 'billing', $include_shipping = false ) {
		return ( new Shipping() )
			->setName( $this->factories->name->from_order() )
			->setAddress( $this->factories->address->from_order( $prefix ) );
	}

}