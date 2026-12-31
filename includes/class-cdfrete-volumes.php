<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the volumes of a quotation request, for the cart and for the product page alike.
 *
 * The service reads cm and kg, while product measures are stored in the units of the shop.
 */
class Cdfrete_Volumes {

	/** In the units the service reads: cm and kg. */
	private const BUILT_IN_DEFAULTS = [
		'height' => '2',
		'width'  => '11',
		'length' => '16',
		'weight' => '0.3',
	];

	/**
	 * @param WC_Product $product  Product or variation.
	 * @param int        $quantity Units of it.
	 * @param array      $settings Method settings holding the `default_*` measures.
	 */
	public static function from_product( $product, int $quantity, array $settings ): array {
		return [
			'quantity' => $quantity,
			'width'    => self::dimension( 'width', $product->get_width(), $settings ),
			'height'   => self::dimension( 'height', $product->get_height(), $settings ),
			'length'   => self::dimension( 'length', $product->get_length(), $settings ),
			'weight'   => self::weight( $product->get_weight(), $settings ),
		];
	}

	/**
	 * @param string $measure  Which side: width, height or length.
	 * @param mixed  $stored   What the product holds, empty when unfilled.
	 * @param array  $settings Method settings.
	 */
	private static function dimension( string $measure, $stored, array $settings ): float {
		$value = (float) $stored;

		return $value ? (float) wc_get_dimension( $value, 'cm' ) : self::default_measure( $measure, $settings );
	}

	private static function weight( $stored, array $settings ): float {
		$value = (float) $stored;

		return $value ? (float) wc_get_weight( $value, 'kg' ) : self::default_measure( 'weight', $settings );
	}

	/**
	 * The merchant types the defaults in cm and kg, so they are never converted.
	 */
	private static function default_measure( string $measure, array $settings ): float {
		$value = (string) ( $settings[ 'default_' . $measure ] ?? '' );

		if ( '' === $value ) {
			$value = self::BUILT_IN_DEFAULTS[ $measure ];
		}

		return (float) str_replace( ',', '.', $value );
	}
}
