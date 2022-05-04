<?php


namespace PaymentPlugins\WooCommerce\PPCP\Utilities;


class NumberUtil {

	/**
	 * @param $val
	 * @param int $precision
	 *
	 * @return string
	 */
	public static function round( $val, $precision = 2 ) {
		return wc_format_decimal( $val, $precision );
	}
}