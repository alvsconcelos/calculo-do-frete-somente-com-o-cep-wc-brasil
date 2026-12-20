<?php
/**
 * Admin donation notice with PIX (BRL) and PayPal (other currencies) flows.
 *
 * @package WC_Br_Shipping_Only_With_Cep
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the closable support notice in the admin area and handles its AJAX dismiss.
 */
class WC_Br_Shipping_Only_With_Cep_Donation_Notice {

	const AJAX_ACTION         = 'wcsowc_dismiss_donation_notice';
	const NONCE_ACTION        = 'wcsowc_dismiss_donation_notice';
	const USER_META_DISMISSED = 'wcsowc_donation_notice_dismissed';
	const PIX_KEY             = '109de554-ca67-41d7-b046-59697fd801fe';
	const PIX_EMV             = '00020126580014br.gov.bcb.pix0136109de554-ca67-41d7-b046-59697fd801fe5204000053039865802BR5918Alvaro Vasconcelos6009SAO PAULO62070503***630485CF';
	const PAYPAL_URL          = 'https://www.paypal.com/donate/?hosted_button_id=UUF8HHCVQNG6G';

	/**
	 * Whether the PIX modal was already printed in the current request.
	 *
	 * @var bool
	 */
	private static $pix_modal_rendered = false;

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_donation_notice' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render_donation_modal' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_dismiss_donation_notice' ) );
	}

	/**
	 * Enqueue the small admin notice assets when the notice or the PIX action modal can be shown.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		if ( ! static::should_show_donation_notice() && ! static::should_show_plugin_action_modal() ) {
			return;
		}

		$version     = defined( 'WC_BR_SHIPPING_ONLY_WITH_CEP_VERSION' )
			? WC_BR_SHIPPING_ONLY_WITH_CEP_VERSION
			: '1.3.3';
		$plugin_file = static::get_plugin_file();

		wp_enqueue_style(
			'wcsowc-admin',
			plugins_url( 'assets/admin.css', $plugin_file ),
			array(),
			$version
		);

		wp_enqueue_script(
			'wcsowc-admin',
			plugins_url( 'assets/admin.js', $plugin_file ),
			array(),
			$version,
			true
		);
	}

	/**
	 * Whether the current user can manage the store.
	 *
	 * @return bool
	 */
	public static function can_manage_store() {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
	}

	/**
	 * Whether the store currency is Brazilian Real (BRL).
	 *
	 * Uses the WooCommerce store currency, never the admin user locale.
	 * Falls back to the WooCommerce option when the currency function is
	 * unavailable; unknown or empty currencies are treated as non-BRL.
	 *
	 * @return bool
	 */
	public static function is_brazilian_store() {
		$currency = '';

		if ( function_exists( 'get_woocommerce_currency' ) ) {
			$currency = get_woocommerce_currency();
		}

		if ( ( ! is_string( $currency ) || '' === trim( $currency ) ) && function_exists( 'get_option' ) ) {
			$currency = get_option( 'woocommerce_currency', '' );
		}

		return 'BRL' === strtoupper( trim( (string) $currency ) );
	}

	/**
	 * Whether the donation notice should use the PIX flow (BRL stores only).
	 *
	 * @return bool
	 */
	public static function uses_pix_donation() {
		return static::is_brazilian_store();
	}

	/**
	 * Whether the current admin screen is one where the notice may appear.
	 *
	 * Allowed screens: dashboard, plugins screens, and WooCommerce screens.
	 *
	 * @return bool
	 */
	public static function is_allowed_admin_screen() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();

		if ( ! is_object( $screen ) ) {
			return false;
		}

		$screen_id   = isset( $screen->id ) ? (string) $screen->id : '';
		$screen_base = isset( $screen->base ) ? (string) $screen->base : '';
		$core        = array( 'dashboard', 'plugins', 'plugin-install', 'plugin-editor' );

		if ( in_array( $screen_id, $core, true ) || in_array( $screen_base, $core, true ) ) {
			return true;
		}

		if ( function_exists( 'wc_get_screen_ids' ) ) {
			$wc_screens = array_diff( (array) wc_get_screen_ids(), array( 'profile', 'user-edit' ) );

			if ( in_array( $screen_id, $wc_screens, true ) || in_array( $screen_base, $wc_screens, true ) ) {
				return true;
			}
		}

		return 0 === strpos( $screen_id, 'woocommerce_page_' ) || 0 === strpos( $screen_id, 'wc-' );
	}

	/**
	 * Whether the donation notice should be displayed for the current request/user.
	 *
	 * @return bool
	 */
	public static function should_show_donation_notice() {
		if ( ! is_admin() ) {
			return false;
		}

		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return false;
		}

		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return false;
		}

		if ( ! static::can_manage_store() ) {
			return false;
		}

		if ( ! static::is_allowed_admin_screen() ) {
			return false;
		}

		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		if ( $user_id <= 0 ) {
			return false;
		}

		if ( get_user_meta( $user_id, self::USER_META_DISMISSED, true ) ) {
			return false;
		}

		return (bool) apply_filters( 'wcsowc_show_donation_notice', true );
	}

	/**
	 * Whether the current admin screen is the plugins list.
	 *
	 * @return bool
	 */
	public static function is_plugin_list_screen() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();

		if ( ! is_object( $screen ) ) {
			return false;
		}

		$screen_id   = isset( $screen->id ) ? (string) $screen->id : '';
		$screen_base = isset( $screen->base ) ? (string) $screen->base : '';

		return 'plugins' === $screen_id || 'plugins' === $screen_base;
	}

	/**
	 * Whether the PIX modal must be available for the plugin actions link.
	 *
	 * On the plugins list the action opens the PIX modal even when the banner
	 * was dismissed or hidden by a filter.
	 *
	 * @return bool
	 */
	public static function should_show_plugin_action_modal() {
		if ( ! static::uses_pix_donation() ) {
			return false;
		}

		if ( ! is_admin() ) {
			return false;
		}

		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return false;
		}

		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return false;
		}

		if ( ! static::can_manage_store() ) {
			return false;
		}

		return static::is_plugin_list_screen();
	}

	/**
	 * Render the admin notice for the store currency.
	 *
	 * BRL stores get the PIX flow; all other currencies get the PayPal flow.
	 *
	 * @return void
	 */
	public static function render_donation_notice() {
		if ( ! static::should_show_donation_notice() ) {
			return;
		}

		$order_count = WC_Br_Shipping_Only_With_Cep_Lifecycle::get_paid_orders_count();

		if ( static::uses_pix_donation() ) {
			static::render_pix_notice( $order_count );
		} else {
			static::render_paypal_notice( $order_count );
		}
	}

	/**
	 * Render the PIX donation notice for BRL stores.
	 *
	 * @param int $order_count Paid order count.
	 * @return void
	 */
	private static function render_pix_notice( $order_count ) {
		$orders_text = '';

		if ( $order_count > 0 ) {
			$orders_text = sprintf(
				/* translators: %s: number of paid orders. */
				_n(
					'mais de %s pedido',
					'mais de %s pedidos',
					$order_count,
					'wc-br-shipping-only-with-cep'
				),
				number_format_i18n( $order_count )
			);
		}

		$free_highlight   = '<strong class="wcsowc-highlight">' . esc_html__( 'gratuito', 'wc-br-shipping-only-with-cep' ) . '</strong>';
		$pix_highlight    = '<strong class="wcsowc-highlight">' . esc_html__( 'PIX', 'wc-br-shipping-only-with-cep' ) . '</strong>';
		$orders_highlight = '<strong class="wcsowc-highlight">' . esc_html( $orders_text ) . '</strong>';
		?>
		<div id="wcsowc-donation-notice"
			class="notice notice-info is-dismissible wcsowc-donation-notice"
			data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>"
			data-copied-label="<?php echo esc_attr__( 'Copiado!', 'wc-br-shipping-only-with-cep' ); ?>"
			data-copy-error-label="<?php echo esc_attr__( 'Não foi possível copiar. Selecione o texto e copie manualmente.', 'wc-br-shipping-only-with-cep' ); ?>"
			data-dismiss-error-label="<?php echo esc_attr__( 'Não foi possível fechar o aviso agora. Tente novamente.', 'wc-br-shipping-only-with-cep' ); ?>">
			<p class="wcsowc-donation-copy">
				<?php if ( $order_count > 0 ) : ?>
					<?php
					printf(
						/* translators: 1: highlighted "gratuito", 2: highlighted paid order count. */
						esc_html__( 'Eu sei que esse plugin %1$s já ajudou sua loja — foram %2$s com ele no caminho.', 'wc-br-shipping-only-with-cep' ),
						$free_highlight, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
						$orders_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					printf(
						/* translators: %s: highlighted "PIX". */
						esc_html__( 'Que tal dar uma força pro criador e mantenedor com um cafezinho no %s?', 'wc-br-shipping-only-with-cep' ),
						$pix_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					esc_html_e( 'Qualquer valor já ajuda. Se agora não rolar, de boa.', 'wc-br-shipping-only-with-cep' );
					?>
				<?php else : ?>
					<?php
					printf(
						/* translators: %s: highlighted "gratuito". */
						esc_html__( 'Eu sei que esse plugin %s já ajudou sua loja.', 'wc-br-shipping-only-with-cep' ),
						$free_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					printf(
						/* translators: %s: highlighted "PIX". */
						esc_html__( 'Que tal dar uma força pro criador e mantenedor com um cafezinho no %s?', 'wc-br-shipping-only-with-cep' ),
						$pix_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					esc_html_e( 'Sem pressão — se agora não rolar, de boa.', 'wc-br-shipping-only-with-cep' );
					?>
				<?php endif; ?>
			</p>

			<div class="wcsowc-donation-actions">
				<button type="button"
					class="button button-primary wcsowc-pix-open"
					aria-haspopup="dialog"
					aria-controls="wcsowc-pix-modal">
					<?php esc_html_e( 'Mandar um PIX', 'wc-br-shipping-only-with-cep' ); ?>
				</button>
				<button type="button" class="button-link wcsowc-donation-dismiss">
					<?php esc_html_e( 'Não mostrar novamente', 'wc-br-shipping-only-with-cep' ); ?>
				</button>
			</div>

		</div>
		<?php
	}

	/**
	 * Render the PIX modal in the footer when the notice or plugin action link may use it.
	 *
	 * Kept outside the dismissible notice so the plugin action link still opens
	 * the PIX modal after the banner is dismissed.
	 *
	 * @return void
	 */
	public static function render_donation_modal() {
		if ( ! static::uses_pix_donation() || static::$pix_modal_rendered ) {
			return;
		}

		if ( ! is_admin() ) {
			return;
		}

		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return;
		}

		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return;
		}

		if ( ! static::can_manage_store() ) {
			return;
		}

		if ( ! static::should_show_donation_notice() && ! static::should_show_plugin_action_modal() ) {
			return;
		}

		static::render_pix_modal();
	}

	/**
	 * Render the reusable PIX donation modal.
	 *
	 * @return void
	 */
	private static function render_pix_modal() {
		static::$pix_modal_rendered = true;

		$plugin_file = static::get_plugin_file();
		$qr_url      = plugins_url( 'assets/pix-qr.png', $plugin_file );
		?>
		<dialog id="wcsowc-pix-modal"
			class="wcsowc-modal"
			aria-labelledby="wcsowc-pix-modal-title"
			data-copied-label="<?php echo esc_attr__( 'Copiado!', 'wc-br-shipping-only-with-cep' ); ?>"
			data-copy-error-label="<?php echo esc_attr__( 'Não foi possível copiar. Selecione o texto e copie manualmente.', 'wc-br-shipping-only-with-cep' ); ?>">
			<div class="wcsowc-modal-header">
				<h2 id="wcsowc-pix-modal-title"><?php esc_html_e( 'Mandar um PIX', 'wc-br-shipping-only-with-cep' ); ?></h2>
				<button type="button"
					class="wcsowc-modal-close"
					aria-label="<?php esc_attr_e( 'Fechar', 'wc-br-shipping-only-with-cep' ); ?>">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>

			<div class="wcsowc-modal-body">
				<p><?php esc_html_e( 'Escaneie o QR Code ou use a chave PIX ou o código copia e cola no app do seu banco. Qualquer valor é bem-vindo.', 'wc-br-shipping-only-with-cep' ); ?></p>

				<div class="wcsowc-pix-qr">
					<img src="<?php echo esc_url( $qr_url ); ?>"
						alt="<?php esc_attr_e( 'QR Code PIX para doação', 'wc-br-shipping-only-with-cep' ); ?>"
						width="200"
						height="200" />
				</div>

				<div class="wcsowc-field">
					<label for="wcsowc-pix-key"><?php esc_html_e( 'Chave PIX', 'wc-br-shipping-only-with-cep' ); ?></label>
					<div class="wcsowc-copy-row">
						<input type="text"
							id="wcsowc-pix-key"
							class="wcsowc-code-input"
							readonly
							value="<?php echo esc_attr( self::PIX_KEY ); ?>" />
						<button type="button"
							class="button wcsowc-copy-button"
							data-copy-target="wcsowc-pix-key">
							<?php esc_html_e( 'Copiar chave', 'wc-br-shipping-only-with-cep' ); ?>
						</button>
					</div>
				</div>

				<div class="wcsowc-field">
					<label for="wcsowc-pix-emv"><?php esc_html_e( 'PIX copia e cola', 'wc-br-shipping-only-with-cep' ); ?></label>
					<textarea id="wcsowc-pix-emv"
						class="wcsowc-code-input"
						rows="3"
						readonly><?php echo esc_textarea( self::PIX_EMV ); ?></textarea>
					<button type="button"
						class="button wcsowc-copy-button"
						data-copy-target="wcsowc-pix-emv">
						<?php esc_html_e( 'Copiar código PIX', 'wc-br-shipping-only-with-cep' ); ?>
					</button>
				</div>

				<p class="wcsowc-copy-status" role="status" aria-live="polite"></p>
			</div>
		</dialog>
		<?php
	}

	/**
	 * Render the PayPal donation notice for non-BRL stores.
	 *
	 * @param int $order_count Paid order count.
	 * @return void
	 */
	private static function render_paypal_notice( $order_count ) {
		$orders_text = '';

		if ( $order_count > 0 ) {
			$orders_text = sprintf(
				/* translators: %s: number of paid orders. */
				_n(
					'more than %s order',
					'more than %s orders',
					$order_count,
					'wc-br-shipping-only-with-cep'
				),
				number_format_i18n( $order_count )
			);
		}

		$free_highlight   = '<strong class="wcsowc-highlight">' . esc_html__( 'free', 'wc-br-shipping-only-with-cep' ) . '</strong>';
		$paypal_highlight = '<strong class="wcsowc-highlight">' . esc_html__( 'PayPal', 'wc-br-shipping-only-with-cep' ) . '</strong>';
		$orders_highlight = '<strong class="wcsowc-highlight">' . esc_html( $orders_text ) . '</strong>';
		?>
		<div id="wcsowc-donation-notice"
			class="notice notice-info is-dismissible wcsowc-donation-notice wcsowc-donation-notice--paypal"
			data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>"
			data-dismiss-error-label="<?php echo esc_attr__( 'Could not dismiss this notice right now. Please try again.', 'wc-br-shipping-only-with-cep' ); ?>">
			<p class="wcsowc-donation-copy">
				<?php if ( $order_count > 0 ) : ?>
					<?php
					printf(
						/* translators: 1: highlighted "free", 2: highlighted paid order count. */
						esc_html__( 'I know this %1$s plugin has already helped your store — that’s %2$s along the way.', 'wc-br-shipping-only-with-cep' ),
						$free_highlight, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
						$orders_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					printf(
						/* translators: %s: highlighted "PayPal". */
						esc_html__( 'Want to support the creator and maintainer with a coffee via %s?', 'wc-br-shipping-only-with-cep' ),
						$paypal_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					esc_html_e( 'Any amount helps. If now’s not a good time, no worries.', 'wc-br-shipping-only-with-cep' );
					?>
				<?php else : ?>
					<?php
					printf(
						/* translators: %s: highlighted "free". */
						esc_html__( 'I know this %s plugin has already helped your store.', 'wc-br-shipping-only-with-cep' ),
						$free_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					printf(
						/* translators: %s: highlighted "PayPal". */
						esc_html__( 'Want to support the creator and maintainer with a coffee via %s?', 'wc-br-shipping-only-with-cep' ),
						$paypal_highlight // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
					);
					echo '<br />';
					esc_html_e( 'No pressure — if now’s not a good time, no worries.', 'wc-br-shipping-only-with-cep' );
					?>
				<?php endif; ?>
			</p>

			<div class="wcsowc-donation-actions">
				<a class="button button-primary wcsowc-paypal-button"
					href="<?php echo esc_url( self::PAYPAL_URL ); ?>"
					target="_blank"
					rel="noopener noreferrer">
					<?php esc_html_e( 'Support with PayPal', 'wc-br-shipping-only-with-cep' ); ?>
				</a>
				<button type="button" class="button-link wcsowc-donation-dismiss">
					<?php esc_html_e( 'Don’t show again', 'wc-br-shipping-only-with-cep' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX handler that permanently dismisses the notice for the current user.
	 *
	 * @return void
	 */
	public static function ajax_dismiss_donation_notice() {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Sessão expirada. Recarregue a página e tente novamente.', 'wc-br-shipping-only-with-cep' ) ),
				403
			);
			return;
		}

		if ( ! static::can_manage_store() ) {
			wp_send_json_error(
				array( 'message' => __( 'Você não tem permissão para fechar este aviso.', 'wc-br-shipping-only-with-cep' ) ),
				403
			);
			return;
		}

		$user_id = (int) get_current_user_id();

		if ( $user_id <= 0 ) {
			wp_send_json_error(
				array( 'message' => __( 'Usuário não identificado.', 'wc-br-shipping-only-with-cep' ) ),
				403
			);
			return;
		}

		update_user_meta( $user_id, self::USER_META_DISMISSED, 1 );

		wp_send_json_success( array( 'dismissed' => true ) );
	}

	/**
	 * Return the main plugin file path.
	 *
	 * @return string
	 */
	private static function get_plugin_file() {
		return defined( 'WC_BR_SHIPPING_ONLY_WITH_CEP_PLUGIN_FILE' )
			? WC_BR_SHIPPING_ONLY_WITH_CEP_PLUGIN_FILE
			: dirname( __DIR__ ) . '/wc-br-shipping-only-with-cep.php';
	}
}
