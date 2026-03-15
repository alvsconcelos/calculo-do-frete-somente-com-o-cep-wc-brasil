<?php
/**
 * PHPUnit bootstrap for the plugin tests.
 *
 * Loads Composer autoloader and sets up Brain\Monkey so that WordPress and
 * WooCommerce functions can be mocked without a full WP install.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Make plugin classes available without WordPress.
require_once dirname(__DIR__) . '/trunk/public/class-wc-br-shipping-only-with-cep-public.php';
require_once dirname(__DIR__) . '/trunk/admin/class-wc-br-shipping-only-with-cep-admin.php';
