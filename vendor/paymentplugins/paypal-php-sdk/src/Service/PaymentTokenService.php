<?php

namespace PaymentPlugins\PayPalSDK\Service;

use PaymentPlugins\PayPalSDK\Token;

class PaymentTokenService extends BaseService {

	protected $path = 'v2/vault';

	/**
	 * @param array $params customer_id
	 * @param array $options
	 *
	 * @return mixed|object|void
	 */
	public function all( $params = [], $options = [] ) {
		return $this->get( $this->buildPath( '/payment-tokens' ), Token::class, $params, $options );
	}

}