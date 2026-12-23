<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Cdfrete_API_Client {

	private const API_URL = 'https://api.centraldofrete.com/';

	private string $token;
	private int    $timeout;

	public function __construct( string $token, int $timeout = 15 ) {
		$this->token   = $token;
		$this->timeout = $timeout;
	}

	/**
	 * Build request headers.
	 */
	private function headers(): array {
		return self::build_headers(
			$this->token,
			defined( 'CDFRETE_VERSION' ) ? (string) CDFRETE_VERSION : '',
			(string) get_bloginfo( 'version' ),
			defined( 'WC_VERSION' ) ? (string) WC_VERSION : ''
		);
	}

	/**
	 * The headers of every request, free of WordPress calls so they can be tested on their own.
	 *
	 * The service reads the three version headers under these exact names. A version that is
	 * empty or does not look like one is left out: the WordPress version is a global other code
	 * can overwrite, and a line break in a header value would break the request itself.
	 */
	public static function build_headers( string $token, string $plugin_version, string $wp_version, string $wc_version ): array {
		$headers = [
			'Authorization' => $token,
			'Content-Type'  => 'application/json',
			'source'        => 'WORDPRESS',
		];

		$versions = [
			'X-CDF-Plugin-Version' => $plugin_version,
			'X-CDF-WP-Version'     => $wp_version,
			'X-CDF-WC-Version'     => $wc_version,
		];

		foreach ( $versions as $name => $version ) {
			if ( preg_match( '/^[0-9][A-Za-z0-9.+_-]{0,31}\z/', $version ) ) {
				$headers[ $name ] = $version;
			}
		}

		return $headers;
	}

	/**
	 * Make a GET request with retry.
	 *
	 * @return array|WP_Error
	 */
	private function get( string $endpoint ) {
		$url  = self::API_URL . $endpoint;
		$args = [
			'headers' => $this->headers(),
			'timeout' => $this->timeout,
		];

		self::log( 'debug', sprintf( '[API] GET %s (timeout: %ds)', $endpoint, $this->timeout ) );

		$start    = microtime( true );
		$response = wp_remote_get( $url, $args );
		$elapsed  = round( ( microtime( true ) - $start ) * 1000, 2 );

		// Retry once on timeout/connection error.
		if ( is_wp_error( $response ) ) {
			self::log( 'warning', sprintf(
				'[API] GET %s falhou em %.2fms (%s), tentando novamente...',
				$endpoint,
				$elapsed,
				$response->get_error_message()
			) );

			$start    = microtime( true );
			$response = wp_remote_get( $url, $args );
			$elapsed  = round( ( microtime( true ) - $start ) * 1000, 2 );

			if ( is_wp_error( $response ) ) {
				self::log( 'error', sprintf(
					'[API] GET %s falhou novamente em %.2fms: %s',
					$endpoint,
					$elapsed,
					$response->get_error_message()
				) );
			}
		}

		if ( ! is_wp_error( $response ) ) {
			$code = wp_remote_retrieve_response_code( $response );
			self::log( 'debug', sprintf(
				'[API] GET %s respondeu HTTP %d em %.2fms',
				$endpoint,
				$code,
				$elapsed
			) );
		}

		return $response;
	}

	/**
	 * Make a POST request with retry.
	 *
	 * @return array|WP_Error
	 */
	private function post( string $endpoint, array $body ) {
		$url  = self::API_URL . $endpoint;
		$args = [
			'headers' => $this->headers(),
			'body'    => wp_json_encode( $body ),
			'timeout' => $this->timeout,
		];

		$response = wp_remote_post( $url, $args );

		if ( is_wp_error( $response ) ) {
			self::log( 'warning', sprintf( 'POST %s falhou, tentando novamente: %s', $endpoint, $response->get_error_message() ) );
			$response = wp_remote_post( $url, $args );
		}

		return $response;
	}

	/**
	 * Validate token by making a test request.
	 */
	public function validate_token(): bool {
		$response = $this->get( 'v1/quotation' );
		if ( is_wp_error( $response ) ) {
			return false;
		}
		return wp_remote_retrieve_response_code( $response ) === 200;
	}

	/**
	 * Fetch cargo types from the API.
	 *
	 * @return array|false
	 */
	public function get_cargo_types() {
		self::log( 'info', '[CARGO] Buscando tipos de carga da API' );

		$response = $this->get( 'v1/cargo-type' );

		if ( is_wp_error( $response ) ) {
			self::log( 'error', '[CARGO] Erro ao buscar tipos de carga: ' . $response->get_error_message() );
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$raw_body = wp_remote_retrieve_body( $response );

		self::log( 'debug', sprintf( '[CARGO] HTTP %d - Body: %s', $code, substr( $raw_body, 0, 500 ) ) );

		if ( $code !== 200 ) {
			self::log( 'error', sprintf( '[CARGO] API cargo-type retornou HTTP %d: %s', $code, self::excerpt( $raw_body ) ) );
			return false;
		}

		$body = json_decode( $raw_body, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			self::log( 'error', '[CARGO] Erro ao decodificar JSON: ' . json_last_error_msg() );
			return false;
		}

		if ( ! is_array( $body ) ) {
			self::log( 'error', '[CARGO] Resposta não é um array: ' . gettype( $body ) );
			return false;
		}

		// Handle different response structures.
		// Some APIs return { data: [...] } or { cargo_types: [...] }
		if ( isset( $body['data'] ) && is_array( $body['data'] ) ) {
			$body = $body['data'];
		} elseif ( isset( $body['cargo_types'] ) && is_array( $body['cargo_types'] ) ) {
			$body = $body['cargo_types'];
		}

		self::log( 'info', sprintf( '[CARGO] %d tipos de carga carregados', count( $body ) ) );

		return $body;
	}

	/**
	 * The body of a quotation request.
	 *
	 * Free of WordPress and of the HTTP call so it can be tested on its own, because the one
	 * rule that matters here is invisible from the outside: an empty origin has to be left out
	 * of the body entirely. The service reads `from` with a default of the pickup address
	 * registered in the account, and that default only applies when the key is absent - an
	 * empty string is a present value, and it fails the eight character rule on the way in.
	 *
	 * @param string     $from      Origin postcode, digits only, empty to let the account decide.
	 * @param string     $to        Destination postcode, digits only.
	 * @param array      $volumes   Volumes as the service expects them.
	 * @param array      $cargo_types Cargo type ids.
	 * @param float      $invoice   Invoice amount.
	 * @param array|null $recipient Recipient name and document, when the checkout has them.
	 */
	public static function build_quotation_payload( string $from, string $to, array $volumes, array $cargo_types, float $invoice, ?array $recipient = null ): array {
		$payload = [
			'cargo_types'    => array_values( array_unique( $cargo_types ) ),
			'volumes'        => $volumes,
			'invoice_amount' => $invoice,
			'to'             => $to,
		];

		if ( '' !== $from ) {
			$payload['from'] = $from;
		}

		if ( ! empty( $recipient ) && ! empty( $recipient['document'] ) ) {
			$payload['recipient'] = [
				'document' => $recipient['document'],
				'name'     => $recipient['name'] ?? '',
			];
		}

		return $payload;
	}

	/**
	 * Request a shipping quotation.
	 *
	 * @param string     $from        Origin ZIP code.
	 * @param string     $to          Destination ZIP code.
	 * @param array      $volumes     List of volume arrays.
	 * @param array      $cargo_types List of cargo type IDs.
	 * @param float      $invoice     Invoice amount.
	 * @param array|null $recipient   Optional recipient data (document, name).
	 *
	 * @return array|false Array of shipping options or false on failure.
	 */
	public function get_quotation( string $from, string $to, array $volumes, array $cargo_types, float $invoice, ?array $recipient = null ) {
		$payload = self::build_quotation_payload( $from, $to, $volumes, $cargo_types, $invoice, $recipient );

		$loggable = $payload;
		if ( isset( $loggable['recipient'] ) ) {
			// The recipient block carries the shopper's tax id and full name. Neither belongs in a log file.
			$loggable['recipient'] = '[redigido]';
		}

		self::log( 'info', 'Solicitando cotação: ' . wp_json_encode( $loggable ) );

		// Step 1: Create quotation.
		$response = $this->post( 'v1/quotation', $payload );

		if ( is_wp_error( $response ) ) {
			self::log( 'error', 'Erro ao criar cotação: ' . $response->get_error_message() );
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			self::log( 'error', sprintf( 'API quotation retornou HTTP %d: %s', $code, self::excerpt( wp_remote_retrieve_body( $response ) ) ) );
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['code'] ) ) {
			self::log( 'error', 'Resposta da cotação sem código: ' . self::excerpt( wp_remote_retrieve_body( $response ) ) );
			return false;
		}

		$quotation_code = $body['code'];

		// Step 2: Fetch quotation results.
		$results_response = $this->get( 'v1/quotation/' . $quotation_code );

		if ( is_wp_error( $results_response ) ) {
			self::log( 'error', 'Erro ao buscar resultados da cotação: ' . $results_response->get_error_message() );
			return false;
		}

		$results_code = wp_remote_retrieve_response_code( $results_response );
		if ( $results_code !== 200 ) {
			self::log( 'error', sprintf( 'API quotation/%s retornou HTTP %d', $quotation_code, $results_code ) );
			return false;
		}

		$results = json_decode( wp_remote_retrieve_body( $results_response ), true );

		if ( '' === $from ) {
			// The quotation echoes the sender it actually used. Remembering it is what lets the
			// settings screen name the postcode the store is quoting from.
			$resolved = preg_replace( '/\D/', '', (string) ( $results['sender']['address']['zipcode'] ?? '' ) );

			if ( '' !== $resolved ) {
				Cdfrete_Shipping_Method::record_resolved_origin( self::account_scope( $this->token ), $resolved );
			}
		}

		if ( empty( $results['prices'] ) || ! is_array( $results['prices'] ) ) {
			self::log( 'warning', 'Nenhum resultado de frete encontrado para a cotação ' . $quotation_code );
			return [];
		}

		// Attach quotation code to each result and capture all available fields.
		$services = [];
		foreach ( $results['prices'] as $price ) {
			// dispatch = "Balcão" means customer must go to carrier (no pickup).
			// dispatch = "Coleta" or other means carrier picks up.
			$dispatch       = $price['dispatch'] ?? '';
			$requires_drop  = ( mb_strtolower( $dispatch ) === 'balcão' );

			$services[] = [
				'id'               => $price['id'] ?? '',
				'price'            => (float) ( $price['price'] ?? 0 ),
				'shipping_carrier' => $price['shipping_carrier'] ?? '',
				'carrier_logo'     => $price['logo'] ?? '',
				'delivery_time'    => (int) ( $price['delivery_time'] ?? 0 ),
				'service_type'     => $price['service_type'] ?? '',
				'modal'            => $price['modal'] ?? '',
				'dispatch'         => $dispatch,
				'delivery'         => $price['delivery'] ?? '',
				'requires_drop'    => $requires_drop,
				'quotation_code'   => $quotation_code,
			];
		}

		self::log( 'info', sprintf( 'Cotação %s retornou %d opções de frete', $quotation_code, count( $services ) ) );

		return $services;
	}

	/**
	 * Log a message to WooCommerce logs.
	 */
	/**
	 * Bound a raw API response before it reaches a log file. Error-level lines are written
	 * whether or not debug mode is on, and a response body can be arbitrarily large.
	 */
	private static function excerpt( string $body, int $limit = 500 ): string {
		$body = trim( $body );

		return strlen( $body ) > $limit ? substr( $body, 0, $limit ) . '... [truncado]' : $body;
	}

	/**
	 * A quote is priced against the Central do Frete account behind the token, and when the
	 * store has no postcode the origin comes from that account too. Anything keyed per account
	 * uses this digest so the raw token never leaves the client.
	 */
	public static function account_scope( string $token ): string {
		return substr( hash( 'sha256', $token ), 0, 16 );
	}

	public static function log( string $level, string $message ): void {
		// Check if debug mode is enabled (except for errors which always log).
		if ( $level !== 'error' && $level !== 'warning' ) {
			if ( ! Cdfrete_Shipping_Method::debug_enabled() ) {
				return;
			}
		}

		try {
			$logger = wc_get_logger();
			if ( $logger ) {
				$logger->log( $level, $message, [ 'source' => 'central-do-frete' ] );
			}
		} catch ( \Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- logging must never break a quote.
			// Silently fail if logging is not available.
		}
	}
}
