<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Cdfrete_Cache {

	private const PREFIX = 'cdfrete_quote_';

	/**
	 * Cache version - increment this when data structure changes.
	 * This ensures old cached data without new fields (like carrier_logo) is invalidated.
	 * Also when the way a request field is computed changes, as with the unit conversion.
	 */
	private const VERSION = 4;

	private const RATES_VERSION_OPTION = 'cdfrete_rates_version';

	/**
	 * Generate a cache key from shipping parameters.
	 *
	 * The key has to separate everything the quotation request carries, because a hit answers
	 * without asking: a field that reaches the service but not the key is a field whose value
	 * is settled by whoever quoted first, and the log reports a HIT with nothing to say about
	 * it. Two fields had drifted out of it, which is a pattern rather than bad luck. The
	 * account behind the token went in this release, after two shipping zones with different
	 * tokens were found sharing prices. The invoice amount went in straight after: it has been
	 * in `Cdfrete_API_Client::build_quotation_payload()` from the start, and a store whose
	 * products carry no weight or dimensions gives every one of them the same default volume,
	 * so a R$ 5.000 product and a R$ 50 one differed in nothing the key held and read each
	 * other's freight. Whoever adds a field to that payload adds it here in the same change.
	 *
	 * `$account` is `Cdfrete_API_Client::account_scope()` for the token that will be quoted
	 * with. Prices depend on the account, and an empty `$from` means the origin is the pickup
	 * address of that account, so two shipping zones carrying different tokens must not read
	 * each other's entries. An empty `$from` cannot collide with a configured one either:
	 * `Cdfrete_Shipping_Method::classify_origin()` lets through eight digits or nothing at all.
	 */
	public static function build_key( string $account, string $from, string $to, array $volumes, array $cargo_types, float $invoice, ?array $recipient = null ): string {
		$data = wp_json_encode( [
			'v'           => self::VERSION,
			'account'     => $account,
			'from'        => $from,
			'to'          => $to,
			'volumes'     => $volumes,
			'cargo_types' => $cargo_types,
			'invoice'     => $invoice,
			'recipient'   => $recipient,
		] );
		return self::PREFIX . md5( $data );
	}

	/**
	 * Get cached quotation results.
	 *
	 * @return array|false
	 */
	public static function get( string $key ) {
		return get_transient( $key );
	}

	/**
	 * Store quotation results in cache.
	 */
	public static function set( string $key, array $data, int $ttl = HOUR_IN_SECONDS ): void {
		set_transient( $key, $data, $ttl );
	}

	/**
	 * Delete a specific cache entry.
	 */
	public static function delete( string $key ): void {
		delete_transient( $key );
	}

	/**
	 * Flush all quotation caches.
	 */
	public static function flush_all(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				'_transient_' . self::PREFIX . '%',
				'_transient_timeout_' . self::PREFIX . '%'
			)
		);
	}

	/**
	 * Drop the rates WooCommerce keeps in customer sessions, once per plugin version.
	 *
	 * `VERSION` does not reach them: see `Cdfrete_Shipping_Method::flush_shipping_rate_cache()`.
	 * Called on load because a plugin update does not fire the activation hook.
	 */
	public static function expire_session_rates_once( string $plugin_version ): void {
		if ( get_option( self::RATES_VERSION_OPTION ) === $plugin_version ) {
			return;
		}

		WC_Cache_Helper::get_transient_version( 'shipping', true );
		update_option( self::RATES_VERSION_OPTION, $plugin_version );
	}

	/**
	 * Get TTL in seconds from settings string.
	 */
	public static function ttl_from_setting( string $setting ): int {
		$map = [
			'15min' => 15 * MINUTE_IN_SECONDS,
			'30min' => 30 * MINUTE_IN_SECONDS,
			'1h'    => HOUR_IN_SECONDS,
			'2h'    => 2 * HOUR_IN_SECONDS,
		];
		return $map[ $setting ] ?? HOUR_IN_SECONDS;
	}
}
