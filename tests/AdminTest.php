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
            '1.3.3'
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

    public function testFilterPluginLinksAddsDonatePixLinkAndKeepsSettingsLink(): void
    {
        Functions\stubs([
            'admin_url'              => static fn(string $path): string => 'https://example.com/wp-admin/' . ltrim($path, '/'),
            'esc_url'                => static fn(string $url): string => $url,
            'esc_html__'             => static fn(string $text, string $domain = 'default'): string => 'Donate' === $text ? 'Doar' : $text,
            'get_woocommerce_currency' => static fn(): string => 'BRL',
        ]);

        $original = ['deactivate' => '<a href="#">Deactivate</a>'];
        $result   = $this->admin->filter_plugin_links($original);

        self::assertCount(3, $result);
        $ordered = array_values($result);

        // The donation link comes first and opens the local PIX modal.
        self::assertStringContainsString('href="#wcsowc-pix-modal"', $ordered[0]);
        self::assertStringContainsString('class="wcsowc-plugin-action-donate wcsowc-pix-open"', $ordered[0]);
        self::assertStringContainsString('aria-haspopup="dialog"', $ordered[0]);
        self::assertStringContainsString('aria-controls="wcsowc-pix-modal"', $ordered[0]);
        self::assertStringContainsString('>Doar</a>', $ordered[0]);
        self::assertStringNotContainsString('target="_blank"', $ordered[0]);

        // The settings link stays right after Donate.
        self::assertStringContainsString('Configurações', $ordered[1]);
        self::assertStringContainsString('wc-settings', $ordered[1]);
        self::assertStringContainsString('shippingonlywithcep_mask', $ordered[1]);
    }

    public function testFilterPluginLinksUsesDirectPayPalForNonBrlCurrency(): void
    {
        foreach (['USD', 'EUR'] as $currency) {
            Functions\stubs([
                'admin_url'                => static fn(string $path): string => 'https://example.com/wp-admin/' . ltrim($path, '/'),
                'esc_url'                  => static fn(string $url): string => $url,
                'esc_html__'               => static fn(string $text, string $domain = 'default'): string => $text,
                'get_woocommerce_currency' => static fn(): string => $currency,
            ]);

            $result  = $this->admin->filter_plugin_links(['deactivate' => '<a href="#">Deactivate</a>']);
            $ordered = array_values($result);
            $donate  = $ordered[0];

            self::assertCount(3, $result);
            self::assertStringContainsString('href="' . WC_Br_Shipping_Only_With_Cep_Donation_Notice::PAYPAL_URL . '"', $donate);
            self::assertStringContainsString('class="wcsowc-plugin-action-donate wcsowc-plugin-action-donate--paypal"', $donate);
            self::assertStringContainsString('target="_blank"', $donate);
            self::assertStringContainsString('rel="noopener noreferrer"', $donate);
            self::assertStringContainsString('>Donate</a>', $donate);
            self::assertStringNotContainsString('wcsowc-pix-open', $donate);
            self::assertStringNotContainsString('#wcsowc-pix-modal', $donate);
            self::assertStringNotContainsString('picpay', strtolower($donate));

            // Settings remains available after Donate.
            self::assertStringContainsString('Configurações', $ordered[1]);
            self::assertStringContainsString('wc-settings', $ordered[1]);
        }
    }

    public function testFilterPluginLinksPreservesExistingLinks(): void
    {
        Functions\stubs([
            'admin_url'                => static fn(string $path): string => 'https://example.com/wp-admin/' . ltrim($path, '/'),
            'esc_url'                  => static fn(string $url): string => $url,
            'esc_html__'               => static fn(string $text, string $domain = 'default'): string => $text,
            'get_woocommerce_currency' => static fn(): string => 'BRL',
        ]);

        $original = ['deactivate' => '<a href="#">Deactivate</a>'];
        $result   = $this->admin->filter_plugin_links($original);

        self::assertArrayHasKey('deactivate', $result);
        self::assertSame('<a href="#">Deactivate</a>', $result['deactivate']);
    }

    public function testDonateAndPayPalStringsAreTranslatedToPortugueseInLanguageFiles(): void
    {
        $dir = dirname(__DIR__) . '/trunk/languages';
        $po  = file_get_contents($dir . '/wc-br-shipping-only-with-cep-pt_BR.po');
        $pot = file_get_contents($dir . '/wc-br-shipping-only-with-cep.pot');

        $translations = [
            'Donate'                                                                      => 'Doar',
            'free'                                                                        => 'gratuito',
            'I know this %1$s plugin has already helped your store — that’s %2$s along the way.' => 'Eu sei que esse plugin %1$s já ajudou sua loja — foram %2$s com ele no caminho.',
            'Want to support the creator and maintainer with a coffee via %s?'            => 'Que tal dar uma força pro criador e mantenedor com um cafezinho via %s?',
            'Any amount helps. If now’s not a good time, no worries.'                     => 'Qualquer valor já ajuda. Se agora não rolar, de boa.',
            'I know this %s plugin has already helped your store.'                        => 'Eu sei que esse plugin %s já ajudou sua loja.',
            'No pressure — if now’s not a good time, no worries.'                         => 'Sem pressão — se agora não rolar, de boa.',
            'PayPal'                                                                      => 'PayPal',
            'Support with PayPal'                                                         => 'Apoiar com PayPal',
            'Don’t show again'                                                            => 'Não mostrar novamente',
            'Could not dismiss this notice right now. Please try again.'                  => 'Não foi possível fechar o aviso agora. Tente novamente.',
        ];

        foreach ($translations as $msgid => $msgstr) {
            self::assertStringContainsString('msgid "' . $msgid . '"', $pot, 'POT should include: ' . $msgid);
            self::assertStringContainsString("msgid \"{$msgid}\"\nmsgstr \"{$msgstr}\"", $po, 'PO should translate: ' . $msgid);
        }
        self::assertStringContainsString(
            "msgid \"more than %s order\"\nmsgid_plural \"more than %s orders\"\nmsgstr[0] \"mais de %s pedido\"\nmsgstr[1] \"mais de %s pedidos\"",
            $po
        );
        self::assertStringNotContainsString('picpay', strtolower($po));
        self::assertStringNotContainsString('picpay', strtolower($pot));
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
            'plugin_basename'        => static fn(string $file): string => $file,
        ]);

        // Stub the constant used by deactivate_plugins() inside check_woocommerce().
        if (!defined('WC_BR_SHIPPING_ONLY_WITH_CEP_PATH')) {
            define('WC_BR_SHIPPING_ONLY_WITH_CEP_PATH', 'wc-br-shipping-only-with-cep/wc-br-shipping-only-with-cep.php');
        }

        // Should not throw; the important thing is deactivate_plugins was called.
        Functions\expect('deactivate_plugins')->once();

        $this->admin->check_woocommerce();

        $this->addToAssertionCount(1);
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

        $this->addToAssertionCount(1);
    }
}
