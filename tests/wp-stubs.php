<?php
/**
 * The plugin only runs inside WordPress, and the tests deliberately do not load it. The few
 * WordPress functions the units under test reach for are stubbed here, with the same contract
 * WordPress gives them, so a test failure means the plugin is wrong and not the harness.
 */

if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
	define( 'HOUR_IN_SECONDS', 3600 );
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( $show = '' ) {
		return 'version' === $show ? ( $GLOBALS['wp_version'] ?? '' ) : '';
	}
}

/**
 * With no translation loaded WordPress hands the string straight back, which is the contract
 * the shopper-facing copy is read under here: the tests assert what the messages say, in the
 * language they are written in.
 */
if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}

/**
 * `Cdfrete_Shipping_Method` extends a WooCommerce class, so the file cannot be loaded without
 * one. This stub exists only to make the file loadable: the tests call static helpers that
 * touch nothing on the parent, and nothing here is meant to imitate WooCommerce behaviour.
 */
if ( ! class_exists( 'WC_Shipping_Method' ) ) {
	class WC_Shipping_Method {
		public $id                   = '';
		public $instance_id          = 0;
		public $method_title         = '';
		public $method_description   = '';
		public $supports             = [];
		public $title                = '';
		public $enabled              = 'yes';
		public $instance_form_fields = [];

		public function init_settings() {}

		public function get_option( $key, $empty_value = null ) {
			return $empty_value;
		}

		public function get_admin_options_html() {
			return '';
		}
	}
}

/**
 * The unit conversions copy WooCommerce's `wc-formatting-functions.php`, factors included, so
 * the volume tests read the numbers a store would send. Only the store unit option is faked:
 * a test sets it in `$GLOBALS['cdfrete_test_options']`.
 */
if ( ! function_exists( 'get_option' ) ) {
	function get_option( $option, $default_value = false ) {
		return $GLOBALS['cdfrete_test_options'][ $option ] ?? $default_value;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( $option, $value, $autoload = null ) {
		$GLOBALS['cdfrete_test_options'][ $option ] = $value;
		return true;
	}
}

if ( ! class_exists( 'WC_Cache_Helper' ) ) {
	class WC_Cache_Helper {
		public static function get_transient_version( $group, $refresh = false ) {
			if ( $refresh ) {
				$GLOBALS['cdfrete_test_transient_refreshes'][] = $group;
			}
			return (string) count( $GLOBALS['cdfrete_test_transient_refreshes'] ?? [] );
		}
	}
}

if ( ! function_exists( 'wc_get_weight' ) ) {
	function wc_get_weight( $weight, $to_unit, $from_unit = '' ) {
		$weight    = (float) $weight;
		$from_unit = $from_unit ?: get_option( 'woocommerce_weight_unit' );
		$to_kg     = [ 'g' => 0.001, 'lbs' => 0.453592, 'oz' => 0.0283495 ];

		// The plugin only ever converts to kg, so that is the only target imitated.
		if ( $from_unit !== $to_unit ) {
			$weight *= $to_kg[ $from_unit ] ?? 1;
		}

		return ( $weight < 0 ) ? 0 : $weight;
	}
}

if ( ! function_exists( 'wc_get_dimension' ) ) {
	function wc_get_dimension( $dimension, $to_unit, $from_unit = '' ) {
		$from_unit = $from_unit ?: get_option( 'woocommerce_dimension_unit' );
		$to_cm     = [ 'in' => 2.54, 'm' => 100, 'mm' => 0.1, 'yd' => 91.44 ];

		// The plugin only ever converts to cm, so that is the only target imitated.
		if ( $from_unit !== $to_unit ) {
			$dimension *= $to_cm[ $from_unit ] ?? 1;
		}

		return ( $dimension < 0 ) ? 0 : $dimension;
	}
}
