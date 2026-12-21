<?php
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class UninstallTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		unset( $GLOBALS['wpdb'] );
		parent::tearDown();
	}

	public function test_uninstall_cleans_options_user_meta_and_order_count_transients() {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'calculo-do-frete-somente-com-o-cep-wc-brasil/wc-br-shipping-only-with-cep.php' );
		}

		$deleted_options = array();
		Functions\when( 'delete_option' )->alias(
			function ( $name ) use ( &$deleted_options ) {
				$deleted_options[] = $name;
				return true;
			}
		);

		$deleted_meta = array();
		Functions\when( 'delete_metadata' )->alias(
			function ( $meta_type, $object_id, $meta_key, $meta_value, $delete_all ) use ( &$deleted_meta ) {
				$deleted_meta[] = compact( 'meta_type', 'object_id', 'meta_key', 'meta_value', 'delete_all' );
				return true;
			}
		);

		$GLOBALS['wpdb'] = new class {
			public $options = 'wp_options';
			public $prepared = array();
			public $queries = array();

			public function esc_like( $text ) {
				return $text;
			}

			public function prepare( $query, ...$args ) {
				$this->prepared = array( $query, $args );
				return $query;
			}

			public function query( $query ) {
				$this->queries[] = $query;
				return 1;
			}
		};

		require dirname( __DIR__ ) . '/trunk/uninstall.php';

		$this->assertSame(
			array( 'wcsowc_installed_at', 'wcsowc_updated_at', 'wcsowc_version', 'shippingonlywithcep_mask' ),
			$deleted_options
		);
		$this->assertCount( 1, $deleted_meta );
		$this->assertSame( 'user', $deleted_meta[0]['meta_type'] );
		$this->assertSame( 0, $deleted_meta[0]['object_id'] );
		$this->assertSame( 'wcsowc_donation_notice_dismissed', $deleted_meta[0]['meta_key'] );
		$this->assertTrue( $deleted_meta[0]['delete_all'] );

		$this->assertCount( 1, $GLOBALS['wpdb']->queries );
		$this->assertStringContainsString( 'DELETE FROM wp_options', $GLOBALS['wpdb']->queries[0] );
		$this->assertSame(
			array( '_transient_wcsowc_paid_order_count_%', '_transient_timeout_wcsowc_paid_order_count_%' ),
			$GLOBALS['wpdb']->prepared[1]
		);
	}
}
