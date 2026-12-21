<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       mailto:ialvsconcelos@gmail.com
 * @since      1.0.0
 *
 * @package    WC_Br_Shipping_Only_With_Cep
 * @subpackage WC_Br_Shipping_Only_With_Cep/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    WC_Br_Shipping_Only_With_Cep
 * @subpackage WC_Br_Shipping_Only_With_Cep/admin
 * @author     Alvaro Vasconcelos - @alvsconcelos <mailto:ialvsconcelos@gmail.com>
 */
class WC_Br_Shipping_Only_With_Cep_Admin
{

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version)
	{

		$this->plugin_name = $plugin_name;
		$this->version = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles()
	{

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in WC_Br_Shipping_Only_With_Cep_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The WC_Br_Shipping_Only_With_Cep_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_style($this->plugin_name, plugin_dir_url(__FILE__) . 'css/wc-br-shipping-only-with-cep-admin.css', array(), $this->version, 'all');
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts()
	{

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in WC_Br_Shipping_Only_With_Cep_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The WC_Br_Shipping_Only_With_Cep_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_script($this->plugin_name, plugin_dir_url(__FILE__) . 'js/wc-br-shipping-only-with-cep-admin.js', array('jquery'), $this->version, false);
	}

	public function check_woocommerce()
	{
		// If Woocommerce is not active, deactivates itself. 
		if (is_admin() && current_user_can('activate_plugins') &&  !is_plugin_active('woocommerce/woocommerce.php')) {
			add_action('admin_notices', function () {
				printf(
					'<div class="error"> <p>%s</p> </div>',
					sprintf(
						/* translators: 1: plugin name in bold, 2: WooCommerce in bold. */
						esc_html__('Sorry, but the %1$s plugin requires %2$s to be active to work correctly.', 'calculo-do-frete-somente-com-o-cep-wc-brasil'),
						'<strong>Calculo do frete somente com o CEP - WC Brasil</strong>',
						'<strong>WooCommerce</strong>'
					)
				);
			});

			deactivate_plugins(WC_BR_SHIPPING_ONLY_WITH_CEP_PATH);

			if (isset($_GET['activate'])) {
				unset($_GET['activate']);
			}
		}
	}

	public function filter_plugin_links($links)
	{
		if (!is_array($links)) {
			$links = array();
		}

		$url = admin_url('admin.php?page=wc-settings&tab=shipping&section=options#shippingonlywithcep_mask');
		$settings_link = '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'calculo-do-frete-somente-com-o-cep-wc-brasil') . '</a>';

		// The Donate link uses the same capability check as the PIX modal/action handler.
		if (!WC_Br_Shipping_Only_With_Cep_Donation_Notice::can_manage_store()) {
			array_unshift($links, $settings_link);
			return $links;
		}

		$label = esc_html__('Donate', 'calculo-do-frete-somente-com-o-cep-wc-brasil');

		if (WC_Br_Shipping_Only_With_Cep_Donation_Notice::uses_pix_donation()) {
			$donate_link = '<a href="#wcsowc-pix-modal" class="wcsowc-plugin-action-donate wcsowc-pix-open" aria-haspopup="dialog" aria-controls="wcsowc-pix-modal">'
				. $label . '</a>';
		} else {
			$donate_link = '<a href="' . esc_url(WC_Br_Shipping_Only_With_Cep_Donation_Notice::PAYPAL_URL) . '" class="wcsowc-plugin-action-donate wcsowc-plugin-action-donate--paypal" target="_blank" rel="noopener noreferrer">'
				. $label . '</a>';
		}

		array_unshift($links, $donate_link, $settings_link);
		return $links;
	}

	public function filter_woocommerce_shipping_options($fields)
	{
		$fields[] = array(
			'title' => 'Cálculo do frete somente com o CEP - WC Brasil',
			'type'  => 'title',
			'id'    => 'shippingonlywithcep_options',
		);

		$fields[] = array(
			'title'         => __('Enable CEP field mask', 'calculo-do-frete-somente-com-o-cep-wc-brasil'),
			'desc'          => __('Enables the digit mask on the CEP field.', 'calculo-do-frete-somente-com-o-cep-wc-brasil'),
			'id'            => 'shippingonlywithcep_mask',
			'default'       => 'no',
			'type'          => 'checkbox',
			'checkboxgroup' => 'start',
			'autoload'      => false,
		);

		return $fields;
	}
}
