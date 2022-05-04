<?php


namespace php;


use PaymentPlugins\PayPalSDK\Utils;

class UtilTest extends BaseTest {

	public function testDeepMerge(){
		$args = array(
			'headers' => array(
				'Authorization' => 'Basic 34tgfgfdfs',
				'Content-Type' => 'application/json'
			)
		);
		$defaults = array(
			'headers' => array(
				'Authorization' => 'Bearer hdgfdgfdgdfgd',
				'Content-Type' => 'application/xml',
				'X-WP-NONCE' => 'gs345345'
			)
		);
		$args = Utils::deepMerge($args, $defaults);
		return $this->assertIsArray($args);
	}

}