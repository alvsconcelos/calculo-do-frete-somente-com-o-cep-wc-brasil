<?php
/**
 * PHPUnit bootstrap for the plugin tests.
 *
 * Loads Composer autoloader and sets up Brain\Monkey so that WordPress and
 * WooCommerce functions can be mocked without a full WP install.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

if ( ! defined( 'WC_BR_SHIPPING_ONLY_WITH_CEP_VERSION' ) ) {
	define( 'WC_BR_SHIPPING_ONLY_WITH_CEP_VERSION', '1.3.3' );
}

// Make plugin classes available without WordPress.
require_once dirname(__DIR__) . '/trunk/public/class-wc-br-shipping-only-with-cep-public.php';
require_once dirname(__DIR__) . '/trunk/admin/class-wc-br-shipping-only-with-cep-admin.php';
require_once dirname(__DIR__) . '/trunk/includes/class-wc-br-shipping-only-with-cep-lifecycle.php';
require_once dirname(__DIR__) . '/trunk/includes/class-wc-br-shipping-only-with-cep-activator.php';
require_once dirname(__DIR__) . '/trunk/admin/class-wc-br-shipping-only-with-cep-donation-notice.php';
