<?php

use PHPUnit\Framework\TestCase;

/**
 * The service reads kg and cm, and a product is stored in whatever unit the shop is set to.
 * Product measures are converted; the default measures of the method settings are already
 * typed in kg and cm and must reach the request as they are.
 */
class VolumesTest extends TestCase {

	private const DEFAULTS = [
		'default_height' => '2',
		'default_width'  => '11',
		'default_length' => '16',
		'default_weight' => '0,3',
	];

	protected function tearDown(): void {
		unset( $GLOBALS['cdfrete_test_options'] );
	}

	private function store_units( string $weight, string $dimension ): void {
		$GLOBALS['cdfrete_test_options'] = [
			'woocommerce_weight_unit'    => $weight,
			'woocommerce_dimension_unit' => $dimension,
		];
	}

	/** A product as WooCommerce hands it over: measures are strings, empty when unfilled. */
	private function product( string $height, string $width, string $length, string $weight ): object {
		return new class( $height, $width, $length, $weight ) {
			private $measures;

			public function __construct( string ...$measures ) {
				$this->measures = $measures;
			}

			public function get_height() {
				return $this->measures[0];
			}

			public function get_width() {
				return $this->measures[1];
			}

			public function get_length() {
				return $this->measures[2];
			}

			public function get_weight() {
				return $this->measures[3];
			}
		};
	}

	private function assertVolume( array $expected, array $volume ): void {
		$this->assertSame( [ 'quantity', 'width', 'height', 'length', 'weight' ], array_keys( $volume ) );
		$this->assertSame( $expected['quantity'], $volume['quantity'] );

		foreach ( [ 'width', 'height', 'length', 'weight' ] as $field ) {
			$this->assertIsFloat( $volume[ $field ], $field );
			$this->assertEqualsWithDelta( $expected[ $field ], $volume[ $field ], 0.0001, $field );
		}
	}

	/**
	 * @dataProvider weight_units
	 */
	public function test_the_product_weight_reaches_the_request_in_kg( string $unit, string $stored, float $kg ): void {
		$this->store_units( $unit, 'cm' );

		$volume = Cdfrete_Volumes::from_product( $this->product( '2', '3', '4', $stored ), 1, self::DEFAULTS );

		$this->assertVolume( [ 'quantity' => 1, 'width' => 3.0, 'height' => 2.0, 'length' => 4.0, 'weight' => $kg ], $volume );
	}

	public function weight_units(): array {
		return [
			'kg'  => [ 'kg', '0.5', 0.5 ],
			'g'   => [ 'g', '500', 0.5 ],
			'lbs' => [ 'lbs', '10', 4.53592 ],
			'oz'  => [ 'oz', '16', 0.453592 ],
		];
	}

	/**
	 * @dataProvider dimension_units
	 */
	public function test_the_product_dimensions_reach_the_request_in_cm( string $unit, array $stored, array $cm ): void {
		$this->store_units( 'kg', $unit );

		$volume = Cdfrete_Volumes::from_product( $this->product( $stored[0], $stored[1], $stored[2], '1' ), 1, self::DEFAULTS );

		$this->assertVolume( [ 'quantity' => 1, 'height' => $cm[0], 'width' => $cm[1], 'length' => $cm[2], 'weight' => 1.0 ], $volume );
	}

	public function dimension_units(): array {
		return [
			'cm' => [ 'cm', [ '10', '20', '30' ], [ 10.0, 20.0, 30.0 ] ],
			'mm' => [ 'mm', [ '100', '200', '305' ], [ 10.0, 20.0, 30.5 ] ],
			'm'  => [ 'm', [ '0.1', '0.2', '1.5' ], [ 10.0, 20.0, 150.0 ] ],
			'in' => [ 'in', [ '1', '10', '12' ], [ 2.54, 25.4, 30.48 ] ],
			'yd' => [ 'yd', [ '1', '2', '0.5' ], [ 91.44, 182.88, 45.72 ] ],
		];
	}

	public function test_a_product_without_measures_takes_the_defaults_unconverted(): void {
		$this->store_units( 'g', 'mm' );

		$volume = Cdfrete_Volumes::from_product( $this->product( '', '', '', '' ), 3, self::DEFAULTS );

		$this->assertVolume( [ 'quantity' => 3, 'width' => 11.0, 'height' => 2.0, 'length' => 16.0, 'weight' => 0.3 ], $volume );
	}

	public function test_each_measure_falls_back_on_its_own(): void {
		$this->store_units( 'g', 'mm' );

		$volume = Cdfrete_Volumes::from_product( $this->product( '', '200', '0', '500' ), 1, self::DEFAULTS );

		$this->assertVolume( [ 'quantity' => 1, 'width' => 20.0, 'height' => 2.0, 'length' => 16.0, 'weight' => 0.5 ], $volume );
	}

	/**
	 * A default the merchant cleared is stored as an empty string. The cart already read it as
	 * the built-in default, through `get_option()`; the product page sent zero.
	 */
	public function test_a_default_left_empty_or_never_saved_is_the_built_in_one(): void {
		$volume = Cdfrete_Volumes::from_product( $this->product( '', '', '', '' ), 1, [ 'default_height' => '' ] );

		$this->assertVolume( [ 'quantity' => 1, 'width' => 11.0, 'height' => 2.0, 'length' => 16.0, 'weight' => 0.3 ], $volume );
	}
}
