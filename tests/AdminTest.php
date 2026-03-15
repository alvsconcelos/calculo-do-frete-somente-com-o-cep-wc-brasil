<?php
/**
 * Tests for WC_Br_Shipping_Only_With_Cep_Admin.
 *
 * Covers check_woocommerce() and filter_plugin_links() without requiring WordPress.
 */

declare(strict_types=1);

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class AdminTest extends TestCase
{
    private WC_Br_Shipping_Only_With_Cep_Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        $this->admin = new WC_Br_Shipping_Only_With_Cep_Admin(
            'wc-br-shipping-only-with-cep',
            '1.2.0'
        );
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    // ------------------------------------------------------------------
    // filter_plugin_links()
    // ------------------------------------------------------------------

    public function testFilterPluginLinksPrependsSettingsLink(): void
    {
        Functions\stubs([
            'admin_url' => static fn(string $path): string => 'https://example.com/wp-admin/' . ltrim($path, '/'),
        ]);

        $original = ['deactivate' => '<a href="#">Deactivate</a>'];
        $result   = $this->admin->filter_plugin_links($original);

        self::assertCount(2, $result);

        // The settings link must be the first element.
        $first = reset($result);
        self::assertStringContainsString('Configurações', $first);
        self::assertStringContainsString('wc-settings', $first);
    }

    public function testFilterPluginLinksPreservesExistingLinks(): void
    {
        Functions\stubs([
            'admin_url' => static fn(string $path): string => 'https://example.com/wp-admin/' . ltrim($path, '/'),
        ]);

        $original = ['deactivate' => '<a href="#">Deactivate</a>'];
        $result   = $this->admin->filter_plugin_links($original);

        self::assertArrayHasKey('deactivate', $result);
    }

    // ------------------------------------------------------------------
    // check_woocommerce() — plugin deactivates when WC is absent
    // ------------------------------------------------------------------

    public function testCheckWoocommerceDeactivatesWhenWCNotActive(): void
    {
        Functions\stubs([
            'is_admin'               => static fn(): bool => true,
            'current_user_can'       => static fn(string $cap): bool => $cap === 'activate_plugins',
            'is_plugin_active'       => static fn(string $plugin): bool => false,
            'add_action'             => static fn(): bool => true,
            'deactivate_plugins'     => static fn(string $plugin): void => null,
            'plugin_basename'        => static fn(string $file): string => $file,
        ]);

        // Stub the constant used by deactivate_plugins() inside check_woocommerce().
        if (!defined('WC_BR_SHIPPING_ONLY_WITH_CEP_PATH')) {
            define('WC_BR_SHIPPING_ONLY_WITH_CEP_PATH', 'wc-br-shipping-only-with-cep/wc-br-shipping-only-with-cep.php');
        }

        // Should not throw; the important thing is deactivate_plugins was called.
        // Brain\Monkey lets us assert that the stubbed function was called.
        Functions\expect('deactivate_plugins')->once();

        $this->admin->check_woocommerce();
    }

    public function testCheckWoocommerceDoesNothingWhenWCActive(): void
    {
        Functions\stubs([
            'is_admin'         => static fn(): bool => true,
            'current_user_can' => static fn(string $cap): bool => true,
            'is_plugin_active' => static fn(string $plugin): bool => true,
        ]);

        // deactivate_plugins must NOT be called when WC is active.
        Functions\expect('deactivate_plugins')->never();

        $this->admin->check_woocommerce();
    }
}
