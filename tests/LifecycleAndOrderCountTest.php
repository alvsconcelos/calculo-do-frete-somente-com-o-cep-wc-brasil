<?php
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class LifecycleAndOrderCountTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	private function stub_options( array &$options, array &$calls ) {
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( &$options ) {
				return array_key_exists( $name, $options ) ? $options[ $name ] : $default;
			}
		);
		Functions\when( 'add_option' )->alias(
			function ( $name, $value = '', $deprecated = '', $autoload = 'yes' ) use ( &$options, &$calls ) {
				$calls[] = array(
					'function' => 'add_option',
					'name'     => $name,
					'value'    => $value,
					'autoload' => $autoload,
				);
				if ( ! array_key_exists( $name, $options ) ) {
					$options[ $name ] = $value;
				}
				return true;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value, $autoload = null ) use ( &$options, &$calls ) {
				$calls[] = array(
					'function' => 'update_option',
					'name'     => $name,
					'value'    => $value,
					'autoload' => $autoload,
				);
				$options[ $name ] = $value;
				return true;
			}
		);
	}

	public function test_record_lifecycle_preserves_installed_at_and_always_refreshes_updated_at() {
		$options = array();
		$calls   = array();
		$this->stub_options( $options, $calls );

		WC_Br_Shipping_Only_With_Cep_Lifecycle::record_lifecycle( 1700000000 );

		$this->assertSame( 1700000000, $options['wcsowc_installed_at'] );
		$this->assertSame( 1700000000, $options['wcsowc_updated_at'] );
		$this->assertSame( '1.3.3', $options['wcsowc_version'] );
		$this->assertSame( false, $calls[0]['autoload'] );
		$this->assertSame( 'wcsowc_installed_at', $calls[0]['name'] );

		WC_Br_Shipping_Only_With_Cep_Lifecycle::record_lifecycle( 1700003600 );

		$this->assertSame( 1700000000, $options['wcsowc_installed_at'] );
		$this->assertSame( 1700003600, $options['wcsowc_updated_at'] );
		$this->assertSame( '1.3.3', $options['wcsowc_version'] );

		$add_calls = array_filter(
			$calls,
			function ( $call ) {
				return 'add_option' === $call['function'];
			}
		);
		$this->assertCount( 1, $add_calls );
	}

	public function test_maybe_upgrade_records_lifecycle_only_when_version_changes() {
		$options = array(
			'wcsowc_installed_at' => 1600000000,
			'wcsowc_updated_at'   => 1600000000,
			'wcsowc_version'      => '1.1.0',
		);
		$calls   = array();
		$this->stub_options( $options, $calls );

		WC_Br_Shipping_Only_With_Cep_Lifecycle::maybe_upgrade( 1700000000 );

		$this->assertSame( 1600000000, $options['wcsowc_installed_at'] );
		$this->assertSame( 1700000000, $options['wcsowc_updated_at'] );
		$this->assertSame( '1.3.3', $options['wcsowc_version'] );

		$options['wcsowc_updated_at'] = 1700000100;
		$calls                          = array();

		WC_Br_Shipping_Only_With_Cep_Lifecycle::maybe_upgrade( 1700003600 );

		$this->assertSame( 1700000100, $options['wcsowc_updated_at'] );
		$this->assertSame( array(), $calls );
	}

	public function test_activator_records_lifecycle_options() {
		$options = array();
		$calls   = array();
		$this->stub_options( $options, $calls );

		WC_Br_Shipping_Only_With_Cep_Activator::activate();

		$this->assertSame( 'wcsowc_installed_at', $calls[0]['name'] );
		$this->assertSame( false, $calls[0]['autoload'] );
		$this->assertArrayHasKey( 'wcsowc_installed_at', $options );
		$this->assertArrayHasKey( 'wcsowc_updated_at', $options );
		$this->assertSame( '1.3.3', $options['wcsowc_version'] );
		$this->assertGreaterThan( 0, $options['wcsowc_installed_at'] );
	}

	public function test_hpos_compatibility_declaration_is_safe_without_woocommerce() {
		WC_Br_Shipping_Only_With_Cep_Lifecycle::declare_hpos_compatibility();

		$this->assertFalse( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) );
	}

	public function test_maybe_upgrade_sets_missing_options_for_existing_install() {
		$options = array();
		$calls   = array();
		$this->stub_options( $options, $calls );

		WC_Br_Shipping_Only_With_Cep_Lifecycle::maybe_upgrade( 1700000000 );

		$this->assertSame( 1700000000, $options['wcsowc_installed_at'] );
		$this->assertSame( 1700000000, $options['wcsowc_updated_at'] );
		$this->assertSame( '1.3.3', $options['wcsowc_version'] );
	}

	public function test_order_count_uses_installed_at_and_caches_for_12_hours() {
		$installed_at = 1700000000;
		$transient    = 'wcsowc_paid_order_count_' . md5( 'installed_' . $installed_at );
		$options      = array( 'wcsowc_installed_at' => $installed_at );
		$captured     = array();
		$stored       = array();

		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( $options ) {
				return array_key_exists( $name, $options ) ? $options[ $name ] : $default;
			}
		);
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->alias(
			function ( $key, $value, $ttl ) use ( &$stored ) {
				$stored[ $key ] = array(
					'value' => $value,
					'ttl'   => $ttl,
				);
				return true;
			}
		);
		Functions\when( 'wc_get_orders' )->alias(
			function ( $args ) use ( &$captured ) {
				$captured = $args;
				return (object) array( 'total' => 7 );
			}
		);

		$count = WC_Br_Shipping_Only_With_Cep_Lifecycle::get_paid_orders_count();

		$this->assertSame( 7, $count );
		$this->assertSame( array( 'processing', 'completed' ), $captured['status'] );
		$this->assertSame( '>=' . $installed_at, $captured['date_created'] );
		$this->assertSame( 'ids', $captured['return'] );
		$this->assertSame( 1, $captured['limit'] );
		$this->assertTrue( $captured['paginate'] );
		$this->assertSame( 'none', $captured['orderby'] );
		$this->assertSame( 7, $stored[ $transient ]['value'] );
		$this->assertSame( 43200, $stored[ $transient ]['ttl'] );
	}

	public function test_order_count_reads_valid_cached_value_without_querying_orders() {
		$installed_at = 1700000000;
		$transient    = 'wcsowc_paid_order_count_' . md5( 'installed_' . $installed_at );

		Functions\when( 'get_option' )->justReturn( $installed_at );
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->alias(
			function ( $key ) use ( $transient ) {
				return $key === $transient ? '9' : false;
			}
		);
		Functions\when( 'wc_get_orders' )->alias(
			function () {
				throw new RuntimeException( 'The cached count should be returned without querying orders.' );
			}
		);

		$this->assertSame( 9, WC_Br_Shipping_Only_With_Cep_Lifecycle::get_paid_orders_count() );
	}

	public function test_order_count_falls_back_to_half_total_when_installed_at_is_missing() {
		$transient = 'wcsowc_paid_order_count_' . md5( 'total_half' );
		$captured  = array();
		$stored    = array();

		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->alias(
			function ( $key, $value, $ttl ) use ( &$stored ) {
				$stored[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'wc_get_orders' )->alias(
			function ( $args ) use ( &$captured ) {
				$captured = $args;
				return (object) array( 'total' => 9 );
			}
		);

		$count = WC_Br_Shipping_Only_With_Cep_Lifecycle::get_paid_orders_count();

		$this->assertSame( 4, $count );
		$this->assertArrayNotHasKey( 'date_created', $captured );
		$this->assertSame( array( 'processing', 'completed' ), $captured['status'] );
		$this->assertSame( 4, $stored[ $transient ] );
	}

	public function test_order_count_zero_is_cached_and_never_invented() {
		$stored = array();

		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->alias(
			function ( $key, $value, $ttl ) use ( &$stored ) {
				$stored[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'wc_get_orders' )->alias(
			function () {
				return (object) array( 'total' => 1 );
			}
		);

		$this->assertSame( 0, WC_Br_Shipping_Only_With_Cep_Lifecycle::get_paid_orders_count() );
		$this->assertSame( array( 0 ), array_values( $stored ) );
	}

	public function test_order_count_returns_zero_on_query_error_without_caching() {
		Functions\when( 'get_option' )->justReturn( 1700000000 );
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->alias(
			function () {
				throw new RuntimeException( 'Errors should not be cached.' );
			}
		);
		Functions\when( 'wc_get_orders' )->alias(
			function () {
				throw new RuntimeException( 'Database error.' );
			}
		);

		$this->assertSame( 0, WC_Br_Shipping_Only_With_Cep_Lifecycle::get_paid_orders_count() );
	}
}
