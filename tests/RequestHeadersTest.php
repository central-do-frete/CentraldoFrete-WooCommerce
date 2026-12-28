<?php

use PHPUnit\Framework\TestCase;

/**
 * Every request names the plugin, WordPress and WooCommerce versions, so the service can tell
 * how many stores run which release. The service reads these exact header names.
 */
class RequestHeadersTest extends TestCase {

	private const VERSION_HEADERS = [ 'X-CDF-Plugin-Version', 'X-CDF-WP-Version', 'X-CDF-WC-Version' ];

	public function test_the_three_versions_are_sent_under_the_names_the_service_reads(): void {
		$headers = Cdfrete_API_Client::build_headers( 'token', '3.3.0', '6.8.2', '10.1.0' );

		$this->assertSame( '3.3.0', $headers['X-CDF-Plugin-Version'] );
		$this->assertSame( '6.8.2', $headers['X-CDF-WP-Version'] );
		$this->assertSame( '10.1.0', $headers['X-CDF-WC-Version'] );
	}

	public function test_the_headers_the_service_already_relied_on_are_unchanged(): void {
		$headers = Cdfrete_API_Client::build_headers( 'token', '3.3.0', '6.8.2', '10.1.0' );

		$this->assertSame( 'token', $headers['Authorization'] );
		$this->assertSame( 'application/json', $headers['Content-Type'] );
		$this->assertSame( 'WORDPRESS', $headers['source'] );
	}

	public function test_a_version_that_is_not_known_is_left_out_rather_than_sent_empty(): void {
		$headers = Cdfrete_API_Client::build_headers( 'token', '', '', '' );

		foreach ( self::VERSION_HEADERS as $name ) {
			$this->assertArrayNotHasKey( $name, $headers );
		}
		$this->assertSame( 'token', $headers['Authorization'] );
	}

	public function test_a_release_candidate_suffix_is_kept(): void {
		$headers = Cdfrete_API_Client::build_headers( 'token', '3.3.0', '6.9-RC1-59000', '10.0.0-beta.1+build' );

		$this->assertSame( '6.9-RC1-59000', $headers['X-CDF-WP-Version'] );
		$this->assertSame( '10.0.0-beta.1+build', $headers['X-CDF-WC-Version'] );
	}

	/**
	 * `$wp_version` is a global any code in the store can overwrite, and a header value with a
	 * line break in it would break the request the quote travels on.
	 */
	public function test_a_malformed_version_is_left_out(): void {
		foreach ( [ "6.8\r\nX-Injected: 1", "6.8\n", '6.8 (hidden)', 'hidden', '-', '...', str_repeat( '9', 33 ) ] as $value ) {
			$headers = Cdfrete_API_Client::build_headers( 'token', '3.3.0', $value, '10.1.0' );

			$this->assertArrayNotHasKey( 'X-CDF-WP-Version', $headers, var_export( $value, true ) );
			$this->assertSame( '10.1.0', $headers['X-CDF-WC-Version'] );
		}
	}

	/**
	 * The constants are defined in a process of their own so they do not leak into other tests.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_each_header_is_read_from_the_version_it_names(): void {
		define( 'CDFRETE_VERSION', '1.1.1' );
		define( 'WC_VERSION', '3.3.3' );
		$GLOBALS['wp_version'] = '2.2.2';

		$method = new ReflectionMethod( Cdfrete_API_Client::class, 'headers' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		$headers = $method->invoke( new Cdfrete_API_Client( 'token' ) );

		$this->assertSame( '1.1.1', $headers['X-CDF-Plugin-Version'] );
		$this->assertSame( '2.2.2', $headers['X-CDF-WP-Version'] );
		$this->assertSame( '3.3.3', $headers['X-CDF-WC-Version'] );
	}
}
