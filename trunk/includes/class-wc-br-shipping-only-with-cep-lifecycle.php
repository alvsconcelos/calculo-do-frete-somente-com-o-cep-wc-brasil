<?php
/**
 * Lifecycle options, HPOS compatibility and paid orders count.
 *
 * @package WC_Br_Shipping_Only_With_Cep
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Records installation/update metadata and counts paid orders for the notice.
 */
class WC_Br_Shipping_Only_With_Cep_Lifecycle {

	const OPTION_INSTALLED_AT           = 'wcsowc_installed_at';
	const OPTION_UPDATED_AT             = 'wcsowc_updated_at';
	const OPTION_VERSION                = 'wcsowc_version';
	const ORDER_COUNT_TRANSIENT_PREFIX  = 'wcsowc_paid_order_count_';
	const ORDER_COUNT_CACHE_TTL         = 43200; // 12 hours.
	const PAID_ORDER_STATUSES           = array( 'processing', 'completed' );

	/**
	 * Record lifecycle options when the plugin is activated.
	 *
	 * @return void
	 */
	public static function activate() {
		static::record_lifecycle();
	}

	/**
	 * Record installation/update timestamps and the installed plugin version.
	 *
	 * The installation timestamp is preserved across reactivations and updates;
	 * the update timestamp is always refreshed when this method runs.
	 *
	 * @param int|null $timestamp Optional Unix timestamp (UTC) for tests or callers.
	 * @return void
	 */
	public static function record_lifecycle( $timestamp = null ) {
		$now = null === $timestamp ? time() : (int) $timestamp;

		if ( false === get_option( self::OPTION_INSTALLED_AT, false ) ) {
			add_option( self::OPTION_INSTALLED_AT, $now, '', false );
		}

		update_option( self::OPTION_UPDATED_AT, $now, false );
		update_option( self::OPTION_VERSION, static::get_plugin_version(), false );
	}

	/**
	 * Run the upgrade routine when the stored plugin version differs from the current version.
	 *
	 * @param int|null $timestamp Optional Unix timestamp (UTC) for tests or callers.
	 * @return void
	 */
	public static function maybe_upgrade( $timestamp = null ) {
		$stored_version = get_option( self::OPTION_VERSION, '' );

		if ( static::get_plugin_version() !== (string) $stored_version ) {
			static::record_lifecycle( $timestamp );
		}
	}

	/**
	 * Return the current plugin version.
	 *
	 * @return string
	 */
	private static function get_plugin_version() {
		return defined( 'WC_BR_SHIPPING_ONLY_WITH_CEP_VERSION' )
			? WC_BR_SHIPPING_ONLY_WITH_CEP_VERSION
			: '1.3.3';
	}

	/**
	 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
	 *
	 * @return void
	 */
	public static function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			$plugin_file = defined( 'WC_BR_SHIPPING_ONLY_WITH_CEP_PLUGIN_FILE' )
				? WC_BR_SHIPPING_ONLY_WITH_CEP_PLUGIN_FILE
				: dirname( __DIR__ ) . '/wc-br-shipping-only-with-cep.php';

			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $plugin_file, true );
		}
	}

	/**
	 * Count paid orders (processing and completed) created since installation.
	 *
	 * Uses WooCommerce's order query API, which works with both HPOS and legacy
	 * post-based order storage. If the installation timestamp is unavailable,
	 * falls back to half of the store's paid order total, rounded down.
	 *
	 * @return int
	 */
	public static function get_paid_orders_count() {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return 0;
		}

		$installed_at = absint( get_option( self::OPTION_INSTALLED_AT, 0 ) );
		$cache_mode   = $installed_at > 0 ? 'installed_' . $installed_at : 'total_half';
		$transient    = self::ORDER_COUNT_TRANSIENT_PREFIX . md5( $cache_mode );
		$cached       = get_transient( $transient );

		if ( false !== $cached ) {
			return max( 0, (int) $cached );
		}

		$args = array(
			'status'   => self::PAID_ORDER_STATUSES,
			'return'   => 'ids',
			'limit'    => 1,
			'paginate' => true,
			'orderby'  => 'none',
		);

		if ( $installed_at > 0 ) {
			$args['date_created'] = '>=' . $installed_at;
		}

		try {
			$result = wc_get_orders( $args );
		} catch ( \Throwable $exception ) {
			return 0;
		}

		$total = 0;
		if ( is_object( $result ) && isset( $result->total ) ) {
			$total = absint( $result->total );
		} elseif ( is_array( $result ) ) {
			$total = count( $result );
		}

		$count = $installed_at > 0 ? $total : (int) floor( $total / 2 );

		set_transient( $transient, $count, self::ORDER_COUNT_CACHE_TTL );

		return $count;
	}
}
