<?php

use PHPUnit\Framework\TestCase;

/**
 * WooCommerce keeps computed rates in the customer session until its `shipping` transient
 * version changes, so a plugin update has to change it once for open carts to be quoted again.
 */
class SessionRatesTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['cdfrete_test_options']             = [];
		$GLOBALS['cdfrete_test_transient_refreshes'] = [];
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cdfrete_test_options'], $GLOBALS['cdfrete_test_transient_refreshes'] );
	}

	public function test_the_first_load_expires_the_session_rates(): void {
		Cdfrete_Cache::expire_session_rates_once( '3.3.0' );

		$this->assertSame( [ 'shipping' ], $GLOBALS['cdfrete_test_transient_refreshes'] );
	}

	public function test_later_loads_of_the_same_version_leave_them_alone(): void {
		Cdfrete_Cache::expire_session_rates_once( '3.3.0' );
		Cdfrete_Cache::expire_session_rates_once( '3.3.0' );

		$this->assertSame( [ 'shipping' ], $GLOBALS['cdfrete_test_transient_refreshes'] );
	}

	public function test_a_new_version_expires_them_once_more(): void {
		Cdfrete_Cache::expire_session_rates_once( '3.3.0' );
		Cdfrete_Cache::expire_session_rates_once( '3.4.0' );
		Cdfrete_Cache::expire_session_rates_once( '3.4.0' );

		$this->assertSame( [ 'shipping', 'shipping' ], $GLOBALS['cdfrete_test_transient_refreshes'] );
	}
}
