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
		return (object) array_merge(
			array(
				'is_admin'    => true,
				'ajax'        => false,
				'network'     => false,
				'caps'        => array( 'manage_woocommerce' ),
				'screen_id'   => 'dashboard',
				'screen_base' => 'dashboard',
				'wc_screens'  => array( 'woocommerce_page_wc-settings', 'edit-product', 'toplevel_page_woocommerce' ),
				'user_id'     => 42,
				'dismissed'   => false,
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
		Functions\when( 'wc_get_screen_ids' )->alias(
			function () use ( $state ) {
				return $state->wc_screens;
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
	}

	private function stub_notice_render_dependencies( $total_orders, $currency = 'BRL' ) {
		$options = array( 'wcsowc_installed_at' => 1700000000 );

		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) use ( $options ) {
				return array_key_exists( $name, $options ) ? $options[ $name ] : $default;
			}
		);
		Functions\when( 'get_woocommerce_currency' )->justReturn( $currency );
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

	public function test_allowed_admin_screens_cover_dashboard_plugins_and_woocommerce_only() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );

		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() ); // Dashboard.

		$state->screen_id   = 'plugins';
		$state->screen_base = 'plugins';
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() );

		$state->screen_id   = 'plugin-install';
		$state->screen_base = 'plugin-install';
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() );

		$state->screen_id   = 'woocommerce_page_wc-settings';
		$state->screen_base = 'woocommerce_page_wc-settings';
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() );

		$state->screen_id   = 'edit-product';
		$state->screen_base = 'edit-product';
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() );

		$state->screen_id   = 'toplevel_page_woocommerce';
		$state->screen_base = 'toplevel_page_woocommerce';
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() );

		$state->screen_id   = 'edit-post';
		$state->screen_base = 'edit';
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_allowed_admin_screen() );
	}

	public function test_notice_conditions_require_admin_capability_allowed_screen_and_not_dismissed() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->caps = array( 'manage_options' );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->caps = array( 'edit_posts' );
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::should_show_donation_notice() );

		$state->caps               = array( 'manage_woocommerce' );
		$state->screen_id          = 'edit-post';
		$state->screen_base        = 'edit';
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

	public function test_render_notice_contains_pix_details_and_order_count() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 12 );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'notice notice-info is-dismissible wcsowc-donation-notice', $html );
		$this->assertStringContainsString( 'id="wcsowc-donation-notice"', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">gratuito</strong>', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">mais de 12 pedidos</strong>', $html );
		$this->assertStringContainsString( 'Eu sei que esse plugin', $html );
		$this->assertStringContainsString( 'já ajudou sua loja — foram', $html );
		$this->assertStringContainsString( 'com ele no caminho.', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">PIX</strong>', $html );
		$this->assertStringContainsString( 'Que tal dar uma força pro criador e mantenedor com um cafezinho no', $html );
		$this->assertStringContainsString( 'Qualquer valor já ajuda. Se agora não rolar, de boa.', $html );
		$this->assertStringNotContainsString( '100% gratuito', $html );
		$this->assertStringNotContainsString( 'Esse plugin é', $html );
		$this->assertStringNotContainsString( 'existe pra facilitar o dia a dia da sua loja', $html );
		$this->assertStringNotContainsString( 'Sem pressão — se agora não rolar, de boa.', $html );
		$this->assertStringContainsString( 'data-nonce="nonce123"', $html );
		$this->assertStringContainsString( 'https://example.test/wp-admin/admin-ajax.php', $html );
		$this->assertStringContainsString( 'button-primary wcsowc-pix-open', $html );
		$this->assertStringContainsString( 'aria-controls="wcsowc-pix-modal"', $html );
		$this->assertStringContainsString( 'Mandar um PIX', $html );
		$this->assertStringContainsString( 'Não mostrar novamente', $html );
		$this->assertStringNotContainsString( 'Apoiar com PIX', $html );
		$this->assertStringNotContainsString( 'Doar via PIX', $html );
		$this->assertStringNotContainsString( 'picpay', strtolower( $html ) );
		$this->assertStringNotContainsString( 'Prefere PicPay', $html );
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
		$this->assertStringContainsString( '<h2 id="wcsowc-pix-modal-title">Mandar um PIX</h2>', $modal_html );
		$this->assertStringNotContainsString( 'Também é possível doar pelo', $modal_html );
		$this->assertStringNotContainsString( 'wcsowc-modal-secondary', $modal_html );
		$this->assertStringNotContainsString( 'picpay', strtolower( $modal_html ) );
		$this->assertStringNotContainsString( '<a ', $modal_html );
	}

	public function test_render_notice_omits_number_when_count_is_zero() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0 );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( '<strong class="wcsowc-highlight">gratuito</strong>', $html );
		$this->assertStringContainsString( 'Eu sei que esse plugin', $html );
		$this->assertStringContainsString( 'já ajudou sua loja.', $html );
		$this->assertStringContainsString( 'Que tal dar uma força pro criador e mantenedor com um cafezinho no', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">PIX</strong>', $html );
		$this->assertStringContainsString( 'Sem pressão — se agora não rolar, de boa.', $html );
		$this->assertStringContainsString( 'Mandar um PIX', $html );
		$this->assertStringNotContainsString( '100% gratuito', $html );
		$this->assertStringNotContainsString( 'mais de 0', $html );
		$this->assertStringNotContainsString( 'com ele no caminho', $html );
		$this->assertStringNotContainsString( 'Qualquer valor já ajuda', $html );
		$this->assertStringNotContainsString( 'mais de 0 pedidos', $html );
	}

	public function test_render_paypal_notice_for_non_brl_currency_with_order_count() {
		foreach ( array( 'USD', 'EUR' ) as $currency ) {
			$state = $this->make_notice_state();
			$this->stub_notice_environment( $state );
			$this->stub_notice_render_dependencies( 12, $currency );

			ob_start();
			WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
			$html = ob_get_clean();

			$this->assertStringContainsString( 'notice notice-info is-dismissible wcsowc-donation-notice', $html );
			$this->assertStringContainsString( 'wcsowc-donation-notice--paypal', $html );
			$this->assertStringContainsString( 'id="wcsowc-donation-notice"', $html );
			$this->assertStringContainsString( '<strong class="wcsowc-highlight">free</strong>', $html );
			$this->assertStringContainsString( '<strong class="wcsowc-highlight">more than 12 orders</strong>', $html );
			$this->assertStringContainsString( 'I know this', $html );
			$this->assertStringContainsString( 'has already helped your store — that’s', $html );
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
			$this->assertStringNotContainsString( 'Mandar um PIX', $html );
			$this->assertStringNotContainsString( 'Copiar chave', $html );
			$this->assertStringNotContainsString( 'Não mostrar novamente', $html );
			$this->assertStringNotContainsString( 'No pressure', $html );
			$this->assertStringNotContainsString( 'picpay', strtolower( $html ) );

			ob_start();
			WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_modal();
			$this->assertSame( '', ob_get_clean() );
		}
	}

	public function test_render_paypal_notice_without_number_when_count_is_zero() {
		$state = $this->make_notice_state();
		$this->stub_notice_environment( $state );
		$this->stub_notice_render_dependencies( 0, 'USD' );

		ob_start();
		WC_Br_Shipping_Only_With_Cep_Donation_Notice::render_donation_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( '<strong class="wcsowc-highlight">free</strong>', $html );
		$this->assertStringContainsString( 'I know this', $html );
		$this->assertStringContainsString( 'has already helped your store.', $html );
		$this->assertStringContainsString( 'Want to support the creator and maintainer with a coffee via', $html );
		$this->assertStringContainsString( '<strong class="wcsowc-highlight">PayPal</strong>', $html );
		$this->assertStringContainsString( 'No pressure — if now’s not a good time, no worries.', $html );
		$this->assertStringContainsString( 'Support with PayPal', $html );
		$this->assertStringContainsString( 'Don’t show again', $html );
		$this->assertStringNotContainsString( 'more than', $html );
		$this->assertStringNotContainsString( 'Any amount helps', $html );
		$this->assertStringNotContainsString( 'along the way', $html );
		$this->assertStringNotContainsString( 'pix', strtolower( $html ) );
	}

	public function test_currency_detection_depends_only_on_woocommerce_store_currency() {
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'BRL' );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_brazilian_store() );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::uses_pix_donation() );

		Functions\when( 'get_woocommerce_currency' )->justReturn( 'USD' );
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_brazilian_store() );
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::uses_pix_donation() );

		Functions\when( 'get_woocommerce_currency' )->justReturn( 'EUR' );
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::uses_pix_donation() );

		// Empty/unknown currency falls back to the WooCommerce option; still empty means PayPal.
		Functions\when( 'get_woocommerce_currency' )->justReturn( '' );
		Functions\when( 'get_option' )->justReturn( 'BRL' );
		$this->assertTrue( WC_Br_Shipping_Only_With_Cep_Donation_Notice::is_brazilian_store() );

		Functions\when( 'get_option' )->justReturn( '' );
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::uses_pix_donation() );

		Functions\when( 'get_option' )->justReturn( 'USD' );
		$this->assertFalse( WC_Br_Shipping_Only_With_Cep_Donation_Notice::uses_pix_donation() );
	}

	public function test_non_brl_does_not_load_action_modal_assets_when_banner_is_dismissed() {
		$state = $this->make_notice_state(
			array(
				'screen_id'   => 'plugins',
				'screen_base' => 'plugins',
				'dismissed'   => true,
			)
		);
		$this->stub_notice_environment( $state );
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'USD' );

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
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'BRL' );
		Functions\when( 'plugins_url' )->alias(
			function ( $path = '', $plugin = '' ) {
				return 'https://example.test/wp-content/plugins/calculo-do-frete-somente-com-o-cep-wc-brasil/' . ltrim( $path, '/' );
			}
		);

		$styles = array();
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
				'screen_id'   => 'plugins',
				'screen_base' => 'plugins',
				'dismissed'   => true,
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
		$this->assertStringContainsString( 'Mandar um PIX', $html );
		$this->assertStringContainsString( WC_Br_Shipping_Only_With_Cep_Donation_Notice::PIX_KEY, $html );
		$this->assertStringContainsString( WC_Br_Shipping_Only_With_Cep_Donation_Notice::PIX_EMV, $html );
		$this->assertStringContainsString( 'wcsowc-pix-qr', $html );
		$this->assertStringNotContainsString( 'picpay', strtolower( $html ) );
		$this->assertStringNotContainsString( '<a ', $html );
	}

	public function test_plugin_action_modal_is_not_loaded_outside_plugins_screen_when_banner_is_dismissed() {
		$this->stub_notice_environment( $this->make_notice_state( array( 'dismissed' => true ) ) );
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'BRL' );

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

	public function test_ajax_dismiss_rejects_invalid_nonce() {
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
	}

	public function test_ajax_dismiss_rejects_user_without_store_capability() {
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
