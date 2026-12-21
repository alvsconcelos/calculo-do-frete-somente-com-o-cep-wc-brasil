<?php
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class DonationNoticeTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$property = new ReflectionProperty( WC_Br_Shipping_Only_With_Cep_Donation_Notice::class, 'pix_modal_rendered' );
		$property->setAccessible( true );
		$property->setValue( null, false );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	private function make_notice_state( array $overrides = array() ) {
		$now = time();

		return (object) array_merge(
			array(
				'is_admin'     => true,
				'ajax'         => false,
				'network'      => false,
				'caps'         => array( 'manage_woocommerce' ),
				'screen_id'    => 'dashboard',
				'screen_base'  => 'dashboard',
				'user_id'      => 42,
				'dismissed'    => false,
				'installed_at' => $now - ( 8 * 86400 ),
				'currency'     => 'BRL',
				'orders_total' => 7,
			),
			$overrides
		);
	}

	private function stub_notice_environment( $state ) {
		Functions\when( 'is_admin' )->alias(
			function () use ( $state ) {
				return $state->is_admin;
			}
		);
		Functions\when( 'wp_doing_ajax' )->alias(
			function () use ( $state ) {
				return $state->ajax;
			}
		);
		Functions\when( 'is_network_admin' )->alias(
			function () use ( $state ) {
				return $state->network;
			}
		);
		Functions\when( 'current_user_can' )->alias(
			function ( $capability ) use ( $state ) {
				return in_array( $capability, $state->caps, true );
			}
		);
		Functions\when( 'get_current_screen' )->alias(
			function () use ( $state ) {
				return (object) array(
					'id'   => $state->screen_id,
					'base' => $state->screen_base,
				);
			}
		);
		Functions\when( 'get_current_user_id' )->alias(
			function () use ( $state ) {
				return $state->user_id;
			}
		);
		Functions\when( 'get_user_meta' )->alias(
			function () use ( $state ) {
				return $state->dismissed ? '1' : '';
			}
		);
		Functions\when( 'apply_filters' )->alias(
			function ( $hook, $value = null ) {
				return $value;
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( $state ) {
				if ( 'woocommerce_currency' === $name ) {
					return $state->currency;
				}
				if ( 'wcsowc_installed_at' === $name ) {
					return null === $state->installed_at ? $default : $state->installed_at;
				}
				return $default;
			}
		);
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'wc_get_orders' )->alias(
			function () use ( $state ) {
				return (object) array( 'total' => $state->orders_total );
			}
		);
	}

	private function stub_notice_render_dependencies( $total_orders, $currency = 'BRL', array $options_override = array() ) {
		$options = array_merge(
			array(
				'wcsowc_installed_at'  => time() - ( 8 * 86400 ),
				'woocommerce_currency' => $currency,
			),
			$options_override
		);

		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( $options ) {
				return array_key_exists( $name, $options ) ? $options[ $name ] : $default;
			}
		);
		// A multi-currency switcher filter returning USD must never change the donation flow.
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'USD' );
		Functions\when( 'absint' )->alias(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'wc_get_orders' )->alias(
			function () use ( $total_orders ) {
				return (object) array( 'total' => $total_orders );
			}
		);
		Functions\when( '__' )->returnArg();
		Functions\when( '_n' )->alias(
			function ( $single, $plural, $number ) {
				return 1 === (int) $number ? $single : $plural;
			}
		);
		Functions\when( 'esc_html__' )->returnArg();
		Functions\when( 'esc_attr__' )->returnArg();
		Functions\when( 'esc_html_e' )->echoArg();
		Functions\when( 'esc_attr_e' )->echoArg();
		Functions\when( 'esc_html' )->returnArg();
		Functions\when( 'esc_attr' )->returnArg();
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'esc_textarea' )->returnArg();
		Functions\when( 'number_format_i18n' )->alias(
			function ( $number ) {
				return (string) $number;
			}
		);
		Functions\when( 'admin_url' )->alias(
			function ( $path = '' ) {
				return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
			}
		);
		Functions\when( 'wp_create_nonce' )->justReturn( 'nonce123' );
		Functions\when( 'plugins_url' )->alias(
			function ( $path = '', $plugin = '' ) {
				return 'https://example.test/wp-content/plugins/calculo-do-frete-somente-com-o-cep-wc-brasil/' . ltrim( $path, '/' );
			}
		);
	}

	public function test_allowed_admin_screens_are_only_dashboard_plugins_and_woo_settings() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );

		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() ); // Dashboard.

		$state->screen_id   = 'plugins';
		$state->screen_base = 'plugins';
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() );

		$state->screen_id   = 'woocommerce_page_wc-settings';
		$state->screen_base = 'woocommerce_page_wc-settings';
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() );

		$state->screen_id   = 'wc-settings';
		$state->screen_base = 'wc-settings';
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() );

		foreach ( array(
			array( 'plugin-install', 'plugin-install' ),
			array( 'plugin-editor', 'plugin-editor' ),
			array( 'edit-product', 'edit-product' ),
			array( 'toplevel_page_woocommerce', 'toplevel_page_woocommerce' ),
			array( 'woocommerce_page_wc-orders', 'woocommerce_page_wc-orders' ),
			array( 'edit-post', 'edit' ),
		) as $disallowed ) {
			$state->screen_id   = $disallowed[0];
			$state->screen_base = $disallowed[1];
			$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen(), implode( '/', $disallowed ) . ' must not show the banner.' );
		}
	}

	public function test_notice_conditions_require_admin_capability_allowed_screen_and_not_dismissed() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->caps = array( 'manage_options' );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->caps = array( 'edit_posts' );
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->caps        = array( 'manage_woocommerce' );
		$state->screen_id   = 'edit-post';
		$state->screen_base = 'edit';
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->screen_id   = 'dashboard';
		$state->screen_base = 'dashboard';
		$state->is_admin    = false;
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->is_admin = true;
		$state->network  = true;
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->network = false;
		$state->ajax    = true;
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->ajax      = false;
		$state->dismissed = true;
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );
	}

	public function test_banner_usage_requires_seven_days_or_at_least_one_paid_order() {
		$now = time();

		// Fresh install (< 7 days) with zero paid orders: no banner.
		$state = $this->make_notice_state( array( 'installed_at' => $now - 60, 'orders_total' => 0 ) );
		$this->stub_notice_environment( $state );
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );
		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$this->assertSame( '', ob_get_clean() );

		// Fresh install with 1 paid order: banner appears.
		$state->orders_total = 1;
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		// Install >= 7 days old with zero paid orders: banner appears.
		$state->installed_at = $now - ( 7 * 86400 );
		$state->orders_total = 0;
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::has_real_usage( $now ) );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		// Legacy installation without installed_at uses floor(total / 2) as usage.
		$legacy = $this->make_notice_state( array( 'installed_at' => null, 'orders_total' => 3 ) );
		$this->stub_notice_environment( $legacy );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$legacy->orders_total = 1; // floor(1 / 2) = 0 -> no usage.
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );
	}

	public function test_render_notice_contains_pix_details_and_exact_order_count() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 12 );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'notice notice-info is-dismissible wcsowc-donation-notice', $html );
		$this->assertStringContainsString( 'id="wcsowc-donation-notice"', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">free</strong>', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">12 orders</strong>', $html );
		$this->assertStringContainsString( 'I know this', $html );
		$this->assertStringContainsString( 'plugin has already helped your store — that’s', $html );
		$this->assertStringContainsString( 'along the way.', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">PIX</strong>', $html );
		$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee on', $html );
		$this->assertStringContainsString( 'Any amount helps. If now’s not a good time, no worries.', $html );
		$this->assertStringNotContainsString( 'more than', $html );
		$this->assertStringContainsString( 'data-nonce="nonce123"', $html );
		$this->assertStringContainsString( 'https://example.test/wp-admin/admin-ajax.php', $html );
		$this->assertStringContainsString( 'button-primary wcsowc-pix-open', $html );
		$this->assertStringContainsString( 'aria-controls="wcsowc-pix-modal"', $html );
		$this->assertStringContainsString( 'Send a PIX', $html );
		$this->assertStringContainsString( 'Don’t show again', $html );
		$this->assertStringNotContainsString( 'Prefere PicPay', $html );
		$this->assertStringNotContainsString( 'picpay', strtolower( $html ) );
		$this->assertStringNotContainsString( 'paypal', strtolower( $html ) );
		$this->assertStringNotContainsString( '<a ', $html );
		// The modal is printed once in the footer so it survives banner dismissal.
		$this->assertStringNotContainsString( 'id="wcsowc-pix-modal"', $html );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_modal();
		$modal_html = ob_get_clean();

		$this->assertStringContainsString( 'https://example.test/wp-content/plugins/calculo-do-frete-somente-com-o-cep-wc-brasil/assets/pix-qr.png', $modal_html );
		$this->assertStringContainsString( 'value="' . WC_Br_Shipping_Only_With_Cep_Donation_Notice::PIX_KEY . '"', $modal_html );
		$this->assertStringContainsString( WC_Br_Shipping_Only_With_Cep_Donation_Notice::PIX_EMV, $modal_html );
		$this->assertStringContainsString( 'id="wcsowc-pix-modal"', $modal_html );
		$this->assertStringContainsString( '<h2 id="wcsowc-pix-modal-title">Send a PIX</h2>', $modal_html );
		$this->assertStringContainsString( 'PIX key', $modal_html );
		$this->assertStringContainsString( 'Copy key', $modal_html );
		$this->assertStringContainsString( 'PIX copy-and-paste code', $modal_html );
		$this->assertStringContainsString( 'Copy PIX code', $modal_html );
		$this->assertStringContainsString( 'aria-label="Close"', $modal_html );
		$this->assertStringNotContainsString( 'picpay', strtolower( $modal_html ) );
		$this->assertStringNotContainsString( 'paypal', strtolower( $modal_html ) );
		$this->assertStringNotContainsString( '<a ', $modal_html );
	}

	public function test_render_notice_zero_orders_uses_neutral_copy_without_number() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0 );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( '<strong class="wcsowc-highlight">free</strong>', $html );
		$this->assertStringContainsString( 'This', $html );
		$this->assertStringContainsString( 'plugin is here for your store.', $html );
		$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee on', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">PIX</strong>', $html );
		$this->assertStringContainsString( 'No pressure — if now’s not a good time, no worries.', $html );
		$this->assertStringContainsString( 'Send a PIX', $html );
		$this->assertStringNotContainsString( 'already helped', $html );
		$this->assertStringNotContainsString( 'more than', $html );
		$this->assertStringNotContainsString( '0 order', $html );
		$this->assertStringNotContainsString( 'Any amount helps', $html );
		$this->assertStringNotContainsString( 'along the way', $html );
	}

	public function test_render_notice_uses_paypal_for_non_brl_currency_with_exact_order_count() {
		foreach ( array( 'USD', 'EUR' ) as $currency ) {
			$state = $this->make_notice_state( array( 'currency' => $currency ) );
			$this->stub_notice_environment( $state );
			$this->stub_notice_render_dependencies( 12, $currency );

			ob_start();
			WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
			$html = ob_get_clean();

			$this->assertStringContainsString( 'notice notice-info is-dismissible wcsowc-donation-notice', $html );
			$this->assertStringContainsString( 'wcsowc-donation-notice--paypal', $html );
			$this->assertStringContainsString( 'id="wcsowc-donation-notice"', $html );
			$this->assertStringContainsString( '<strong class="wcsowc-highlight">free</strong>', $html );
			$this->assertStringContainsString( '<strong class="wcsowc-highlight">12 orders</strong>', $html );
			$this->assertStringContainsString( 'I know this', $html );
			$this->assertStringContainsString( 'plugin has already helped your store — that’s', $html );
			$this->assertStringContainsString( 'along the way.', $html );
			$this->assertStringContainsString( '<strong class="wcsowc-highlight">PayPal</strong>', $html );
			$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee via', $html );
			$this->assertStringContainsString( 'Any amount helps. If now’s not a good time, no worries.', $html );
			$this->assertStringContainsString( 'Support with PayPal', $html );
			$this->assertStringContainsString( 'wcsowc-paypal-button', $html );
			$this->assertStringContainsString( 'Don’t show again', $html );
			$this->assertStringContainsString( 'data-dismiss-error-label="Could not dismiss this notice right now. Please try again."', $html );
			$this->assertStringContainsString( 'data-nonce="nonce123"', $html );
			$this->assertStringContainsString( 'https://example.test/wp-admin/admin-ajax.php', $html );
			$this->assertStringContainsString( 'href="' . WC_Br_Shipping_Only_With_Cep_Donation_Notice::PAYPAL_URL . '"', $html );
			$this->assertStringContainsString( 'target="_blank"', $html );
			$this->assertStringContainsString( 'rel="noopener noreferrer"', $html );
			$this->assertStringNotContainsString( 'pix', strtolower( $html ) );
			$this->assertStringNotContainsString( 'Send a PIX', $html );
			$this->assertStringNotContainsString( 'Copy key', $html );
			$this->assertStringNotContainsString( 'more than', $html );
			$this->assertStringNotContainsString( 'picpay', strtolower( $html ) );

			ob_start();
			WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_modal();
			$this->assertSame( '', ob_get_clean() );
		}
	}

	public function test_render_paypal_zero_orders_uses_neutral_copy_without_number() {
		$state = $this->make_notice_state( array( 'currency' => 'USD' ) );
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0, 'USD' );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( '<strong class="wcsowc-highlight">free</strong>', $html );
		$this->assertStringContainsString( 'plugin is here for your store.', $html );
		$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee via', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">PayPal</strong>', $html );
		$this->assertStringContainsString( 'No pressure — if now’s not a good time, no worries.', $html );
		$this->assertStringContainsString( 'Support with PayPal', $html );
		$this->assertStringContainsString( 'Don’t show again', $html );
		$this->assertStringNotContainsString( 'already helped', $html );
		$this->assertStringNotContainsString( 'more than', $html );
		$this->assertStringNotContainsString( 'Any amount helps', $html );
		$this->assertStringNotContainsString( 'along the way', $html );
		$this->assertStringNotContainsString( 'pix', strtolower( $html ) );
	}

	public function test_currency_detection_reads_woocommerce_option_directly() {
		Functions\expect( 'get_woocommerce_currency' )->never();

		$currency = 'BRL';
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( &$currency ) {
				return 'woocommerce_currency' === $name ? $currency : $default;
			}
		);

		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_brazilian_store() );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::uses_pix_donation() );

		$currency = ' brl ';
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_brazilian_store() );

		foreach ( array( 'USD', 'EUR', '', 'UNKNOWN' ) as $non_brl ) {
			$currency = $non_brl;
			$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_brazilian_store(), $non_brl . ' must use PayPal.' );
			$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::uses_pix_donation() );
		}
	}

	public function test_non_brl_does_not_load_action_modal_assets_when_banner_is_dismissed() {
		$state = $this->make_notice_state(
			array(
				'screen_id'   => 'plugins',
				'screen_base' => 'plugins',
				'dismissed'   => true,
				'currency'    => 'USD',
			)
		);
		$this->stub_notice_environment( $state );

		$styles  = array();
		$scripts = array();
		Functions\when( 'wp_enqueue_style' )->alias(
			function ( $handle ) use ( &$styles ) {
				$styles[] = $handle;
			}
		);
		Functions\when( 'wp_enqueue_script' )->alias(
			function ( $handle ) use ( &$scripts ) {
				$scripts[] = $handle;
			}
		);

		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_plugin_action_modal() );
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::enqueue_assets();

		$this->assertSame( array(), $styles );
		$this->assertSame( array(), $scripts );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_modal();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_render_notice_does_nothing_for_unauthorized_or_dismissed_user() {
		$state = $this->make_notice_state( array( 'caps' => array( 'edit_posts' ) ) );
		$this->stub_notice_environment( $state );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$this->assertSame( '', ob_get_clean() );

		$state->caps      = array( 'manage_woocommerce' );
		$state->dismissed = true;

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_enqueue_assets_only_loads_local_assets_when_notice_is_visible() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		Functions\when( 'plugins_url' )->alias(
			function ( $path = '', $plugin = '' ) {
				return 'https://example.test/wp-content/plugins/calculo-do-frete-somente-com-o-cep-wc-brasil/' . ltrim( $path, '/' );
			}
		);

		$styles  = array();
		$scripts = array();
		Functions\when( 'wp_enqueue_style' )->alias(
			function ( $handle, $src = '', $deps = array(), $version = false ) use ( &$styles ) {
				$styles[ $handle ] = array( $src, $deps, $version );
			}
		);
		Functions\when( 'wp_enqueue_script' )->alias(
			function ( $handle, $src = '', $deps = array(), $version = false, $in_footer = false ) use ( &$scripts ) {
				$scripts[ $handle ] = array( $src, $deps, $version, $in_footer );
			}
		);

		WC_Br_Shipping_Only_With_Cep_Donation_Notice::enqueue_assets();

		$this->assertSame( 'https://example.test/wp-content/plugins/calculo-do-frete-somente-com-o-cep-wc-brasil/assets/admin.css', $styles['wcsowc-admin'][0] );
		$this->assertSame( '1.3.3', $styles['wcsowc-admin'][2] );
		$this->assertSame( 'https://example.test/wp-content/plugins/calculo-do-frete-somente-com-o-cep-wc-brasil/assets/admin.js', $scripts['wcsowc-admin'][0] );
		$this->assertSame( '1.3.3', $scripts['wcsowc-admin'][2] );
		$this->assertTrue( $scripts['wcsowc-admin'][3] );

		$styles  = array();
		$scripts = array();
		$state->dismissed = true;
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::enqueue_assets();

		$this->assertSame( array(), $styles );
		$this->assertSame( array(), $scripts );
	}

	public function test_plugin_action_modal_loads_on_plugins_screen_even_when_banner_is_dismissed() {
		$state = $this->make_notice_state(
			array(
				'screen_id'    => 'plugins',
				'screen_base'  => 'plugins',
				'dismissed'    => true,
				'orders_total' => 0,
			)
		);
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0 );

		$styles  = array();
		$scripts = array();
		Functions\when( 'wp_enqueue_style' )->alias(
			function ( $handle, $src = '', $deps = array(), $version = false ) use ( &$styles ) {
				$styles[ $handle ] = array( $src, $deps, $version );
			}
		);
		Functions\when( 'wp_enqueue_script' )->alias(
			function ( $handle, $src = '', $deps = array(), $version = false, $in_footer = false ) use ( &$scripts ) {
				$scripts[ $handle ] = array( $src, $deps, $version, $in_footer );
			}
		);

		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_plugin_action_modal() );
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::enqueue_assets();

		$this->assertArrayHasKey( 'wcsowc-admin', $styles );
		$this->assertArrayHasKey( 'wcsowc-admin', $scripts );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$this->assertSame( '', ob_get_clean() );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_modal();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'id="wcsowc-pix-modal"', $html );
		$this->assertStringContainsString( 'Send a PIX', $html );
		$this->assertStringContainsString( WC_Br_Shipping_Only_With_Cep_Donation_Notice::PIX_KEY, $html );
		$this->assertStringContainsString( WC_Br_Shipping_Only_With_Cep_Donation_Notice::PIX_EMV, $html );
		$this->assertStringContainsString( 'wcsowc-pix-qr', $html );
		$this->assertStringNotContainsString( 'picpay', strtolower( $html ) );
		$this->assertStringNotContainsString( '<a ', $html );
	}

	public function test_plugin_action_modal_is_not_loaded_outside_plugins_screen_when_banner_is_dismissed() {
		$this->stub_notice_environment( $this->make_notice_state( array( 'dismissed' => true ) ) );

		$styles  = array();
		$scripts = array();
		Functions\when( 'wp_enqueue_style' )->alias(
			function ( $handle ) use ( &$styles ) {
				$styles[] = $handle;
			}
		);
		Functions\when( 'wp_enqueue_script' )->alias(
			function ( $handle ) use ( &$scripts ) {
				$scripts[] = $handle;
			}
		);

		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_plugin_action_modal() );
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::enqueue_assets();
		$this->assertSame( array(), $styles );
		$this->assertSame( array(), $scripts );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_modal();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_ajax_dismiss_saves_permanent_user_meta_for_authorized_user() {
		Functions\when( 'check_ajax_referer' )->alias(
			function ( $action, $query_arg = false, $stop = true ) {
				return 'wcsowc_dismiss_donation_notice' === $action && 'nonce' === $query_arg && false === $stop;
			}
		);
		Functions\when( 'current_user_can' )->alias(
			function ( $capability ) {
				return 'manage_woocommerce' === $capability;
			}
		);
		Functions\when( 'get_current_user_id' )->justReturn( 42 );

		$updated = array();
		Functions\when( 'update_user_meta' )->alias(
			function ( $user_id, $key, $value ) use ( &$updated ) {
				$updated[] = array( $user_id, $key, $value );
				return true;
			}
		);
		$success = null;
		Functions\when( 'wp_send_json_success' )->alias(
			function ( $data = null ) use ( &$success ) {
				$success = $data;
			}
		);
		Functions\when( 'wp_send_json_error' )->alias(
			function () {
				throw new RuntimeException( 'Unexpected error response.' );
			}
		);

		WC_Br_Shipping_Only_With_Cep_Donation_Notice::ajax_dismiss_donation_notice();

		$this->assertSame( array( array( 42, 'wcsowc_donation_notice_dismissed', 1 ) ), $updated );
		$this->assertSame( array( 'dismissed' => true ), $success );
	}

	public function test_ajax_dismiss_rejects_invalid_nonce_with_english_message() {
		Functions\when( 'check_ajax_referer' )->justReturn( false );
		Functions\when( '__' )->returnArg();

		$error = null;
		Functions\when( 'wp_send_json_error' )->alias(
			function ( $data = null, $status = null ) use ( &$error ) {
				$error = array( $data, $status );
			}
		);
		Functions\when( 'update_user_meta' )->alias(
			function () {
				throw new RuntimeException( 'User meta must not be updated without a valid nonce.' );
			}
		);
		Functions\when( 'wp_send_json_success' )->alias(
			function () {
				throw new RuntimeException( 'Unexpected success response.' );
			}
		);

		WC_Br_Shipping_Only_With_Cep_Donation_Notice::ajax_dismiss_donation_notice();

		$this->assertSame( 403, $error[1] );
		$this->assertSame( 'Session expired. Reload the page and try again.', $error[0]['message'] );
	}

	public function test_ajax_dismiss_rejects_user_without_store_capability_with_english_message() {
		Functions\when( 'check_ajax_referer' )->justReturn( true );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( '__' )->returnArg();

		$error = null;
		Functions\when( 'wp_send_json_error' )->alias(
			function ( $data = null, $status = null ) use ( &$error ) {
				$error = array( $data, $status );
			}
		);
		Functions\when( 'update_user_meta' )->alias(
			function () {
				throw new RuntimeException( 'User meta must not be updated without permission.' );
			}
		);
		Functions\when( 'wp_send_json_success' )->alias(
			function () {
				throw new RuntimeException( 'Unexpected success response.' );
			}
		);

		WC_Br_Shipping_Only_With_Cep_Donation_Notice::ajax_dismiss_donation_notice();

		$this->assertSame( 403, $error[1] );
		$this->assertSame( 'You do not have permission to dismiss this notice.', $error[0]['message'] );
	}

	public function test_headers_and_readmes_declare_tested_runtime_versions() {
		$root = dirname( __DIR__ );
		foreach ( array(
			$root . '/trunk/wc-br-shipping-only-with-cep.php',
			$root . '/trunk/README.txt',
		) as $file ) {
			$content = file_get_contents( $file );
			$this->assertStringContainsString( 'Tested up to', $content, basename( $file ) . ' must declare the tested WordPress version.' );
			$this->assertStringContainsString( 'WC tested up to', $content, basename( $file ) . ' must declare the tested WooCommerce version.' );
			$this->assertStringContainsString( '7.2', $content, basename( $file ) . ' must mention WordPress 7.2.' );
			$this->assertStringContainsString( '11.4.1', $content, basename( $file ) . ' must mention WooCommerce 11.4.1.' );
			$this->assertStringNotContainsString( 'Não há smoke', $content, basename( $file ) . ' must not claim there was no live smoke test.' );
			$this->assertStringNotContainsString( 'descrevem apenas os requisitos', $content, basename( $file ) . ' must not claim headers describe requirements only.' );
		}
		$readme_md = file_get_contents( $root . '/README.md' );
		$this->assertStringContainsString( 'Testado com WordPress 7.2 e WooCommerce 11.4.1', $readme_md );
		$this->assertStringNotContainsString( 'Não há smoke', $readme_md );
		$this->assertStringNotContainsString( 'declaram apenas os requisitos', $readme_md );
		$main = file_get_contents( $root . '/trunk/wc-br-shipping-only-with-cep.php' );
		$this->assertStringContainsString( 'Version:           1.3.3', $main );
		$this->assertStringContainsString( "define( 'WC_BR_SHIPPING_ONLY_WITH_CEP_VERSION', '1.3.3' );", $main );
	}

	public function test_confirmed_pix_key_and_emv_are_configured() {
		$this->assertSame( '109de554-ca67-41d7-b046-59697fd801fe', WC_Br_Shipping_Only_With_Cep_Donation_Notice::PIX_KEY );
		$this->assertSame(
			'00020126580014br.gov.bcb.pix0136109de554-ca67-41d7-b046-59697fd801fe5204000053039865802BR5918Alvaro Vasconcelos6009SAO PAULO62070503***630485CF',
			WC_Br_Shipping_Only_With_Cep_Donation_Notice::PIX_EMV
		);
		$this->assertFileExists( dirname( __DIR__ ) . '/trunk/assets/pix-qr.png' );
		$this->assertFileExists( dirname( __DIR__ ) . '/trunk/assets/admin.css' );
		$this->assertFileExists( dirname( __DIR__ ) . '/trunk/assets/admin.js' );
	}
}
