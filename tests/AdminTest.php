<?php
/**
 * Tests for WC_Br_Shipping_Only_With_Cep_Admin.
 *
 * Covers check_woocommerce(), filter_plugin_links(), shipping options and translations.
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

    private function stubAdminLinks(string $currency = 'BRL', bool $canManage = true): void
    {
        Functions\stubs([
            'admin_url' => static fn(string $path): string => 'https://example.com/wp-admin/' . ltrim($path, '/'),
            'esc_url' => static fn(string $url): string => $url,
            'esc_html__' => static fn(string $text, string $domain = 'default'): string => match ($text) {
                'Donate' => 'Doar',
                'Settings' => 'Configurações',
                default => $text,
            },
            'current_user_can' => static fn(string $capability): bool => $canManage && in_array($capability, ['manage_woocommerce', 'manage_options'], true),
            'get_option' => static fn(string $name, $default = false): string => 'woocommerce_currency' === $name ? $currency : (string) $default,
        ]);
    }

    // ------------------------------------------------------------------
    // filter_plugin_links()
    // ------------------------------------------------------------------

    public function testFilterPluginLinksAddsDonatePixLinkAndKeepsSettingsLink(): void
    {
        $this->stubAdminLinks('BRL');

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

        // The settings link stays right after Donate and is translated (not hardcoded).
        self::assertStringContainsString('>Configurações</a>', $ordered[1]);
        self::assertStringContainsString('wc-settings', $ordered[1]);
        self::assertStringContainsString('shippingonlywithcep_mask', $ordered[1]);
    }

    public function testFilterPluginLinksUsesDirectPayPalForNonBrlCurrency(): void
    {
        foreach (['USD', 'EUR'] as $currency) {
            $this->stubAdminLinks($currency);

            $result  = $this->admin->filter_plugin_links(['deactivate' => '<a href="#">Deactivate</a>']);
            $ordered = array_values($result);
            $donate  = $ordered[0];

            self::assertCount(3, $result);
            self::assertStringContainsString('href="' . WC_Br_Shipping_Only_With_Cep_Donation_Notice::PAYPAL_URL . '"', $donate);
            self::assertStringContainsString('class="wcsowc-plugin-action-donate wcsowc-plugin-action-donate--paypal"', $donate);
            self::assertStringContainsString('target="_blank"', $donate);
            self::assertStringContainsString('rel="noopener noreferrer"', $donate);
            self::assertStringContainsString('>Doar</a>', $donate);
            self::assertStringNotContainsString('wcsowc-pix-open', $donate);
            self::assertStringNotContainsString('#wcsowc-pix-modal', $donate);
            self::assertStringNotContainsString('picpay', strtolower($donate));

            // Settings remains available after Donate.
            self::assertStringContainsString('>Configurações</a>', $ordered[1]);
            self::assertStringContainsString('wc-settings', $ordered[1]);
        }
    }

    public function testFilterPluginLinksHidesDonateForUsersWithoutStoreCapability(): void
    {
        $this->stubAdminLinks('BRL', false);

        $result  = $this->admin->filter_plugin_links(['deactivate' => '<a href="#">Deactivate</a>']);
        $ordered = array_values($result);

        self::assertCount(2, $result);
        self::assertStringContainsString('>Configurações</a>', $ordered[0]);
        self::assertStringNotContainsString('Doar', implode('', $result));
        self::assertStringNotContainsString('Donate', implode('', $result));
        self::assertArrayHasKey('deactivate', $result);
    }

    public function testFilterPluginLinksPreservesExistingLinks(): void
    {
        $this->stubAdminLinks('BRL');

        $original = ['deactivate' => '<a href="#">Deactivate</a>'];
        $result   = $this->admin->filter_plugin_links($original);

        self::assertArrayHasKey('deactivate', $result);
        self::assertSame('<a href="#">Deactivate</a>', $result['deactivate']);
    }

    public function testFilterPluginLinksReadsBaseCurrencyOptionDirectly(): void
    {
        Functions\expect('get_woocommerce_currency')->never();
        $this->stubAdminLinks('BRL');

        $result = $this->admin->filter_plugin_links(['deactivate' => '<a href="#">Deactivate</a>']);

        self::assertStringContainsString('wcsowc-pix-open', $result[0]);
    }

    public function testShippingOptionsUseEnglishSourceStringsAndSlugTextDomain(): void
    {
        $captured = [];
        Functions\stubs([
            '__' => static function (string $text, string $domain = 'default') use (&$captured): string {
                $captured[] = [$text, $domain];
                return $text;
            },
        ]);

        $fields = $this->admin->filter_woocommerce_shipping_options([]);

        self::assertCount(2, $fields);
        self::assertSame('Enable CEP field mask', $fields[1]['title']);
        self::assertSame('Enables the digit mask on the CEP field.', $fields[1]['desc']);
        self::assertSame([
            ['Enable CEP field mask', 'calculo-do-frete-somente-com-o-cep-wc-brasil'],
            ['Enables the digit mask on the CEP field.', 'calculo-do-frete-somente-com-o-cep-wc-brasil'],
        ], $captured);
    }

    public function testDonateAndPixPayPalStringsAreTranslatedToPortugueseInLanguageFiles(): void
    {
        $dir  = dirname(__DIR__) . '/trunk/languages';
        $slug = 'calculo-do-frete-somente-com-o-cep-wc-brasil';
        $po   = file_get_contents($dir . '/' . $slug . '-pt_BR.po');
        $pot  = file_get_contents($dir . '/' . $slug . '.pot');

        $translations = [
            'Donate'                                                                              => 'Doar',
            'Settings'                                                                            => 'Configurações',
            'Enable CEP field mask'                                                               => 'Ativar máscara no campo de CEP',
            'Enables the digit mask on the CEP field.'                                            => 'Ativa a máscara de dígitos no campo de CEP.',
            'Sorry, but the %1$s plugin requires %2$s to be active to work correctly.'            => 'Desculpe, mas o plugin %1$s requer o %2$s ativo para funcionar corretamente.',
            'free'                                                                                => 'gratuito',
            'I know this %1$s plugin has already helped your store — that’s %2$s along the way.'   => 'Eu sei que esse plugin %1$s já ajudou sua loja — foram %2$s com ele no caminho.',
            'Want to support the creator and maintainer with a coffee on %s?'                     => 'Que tal dar uma força pro criador e mantenedor com um cafezinho no %s?',
            'Want to support the creator and maintainer with a coffee via %s?'                    => 'Que tal dar uma força pro criador e mantenedor com um cafezinho via %s?',
            'Any amount helps. If now’s not a good time, no worries.'                             => 'Qualquer valor já ajuda. Se agora não rolar, de boa.',
            'This %s plugin is here for your store.'                                              => 'Este plugin %s está aqui pra sua loja.',
            'No pressure — if now’s not a good time, no worries.'                                 => 'Sem pressão — se agora não rolar, de boa.',
            'PayPal'                                                                              => 'PayPal',
            'Support with PayPal'                                                                 => 'Apoiar com PayPal',
            'Don’t show again'                                                                    => 'Não mostrar novamente',
            'Could not dismiss this notice right now. Please try again.'                          => 'Não foi possível fechar o aviso agora. Tente novamente.',
            'Send a PIX'                                                                          => 'Mandar um PIX',
            'Close'                                                                               => 'Fechar',
            'Scan the QR code or use the PIX key or copy-and-paste code in your banking app. Any amount is welcome.' => 'Escaneie o QR Code ou use a chave PIX ou o código copia e cola no app do seu banco. Qualquer valor é bem-vindo.',
            'PIX QR code for donation'                                                            => 'QR Code PIX para doação',
            'PIX key'                                                                             => 'Chave PIX',
            'Copy key'                                                                            => 'Copiar chave',
            'PIX copy-and-paste code'                                                             => 'PIX copia e cola',
            'Copy PIX code'                                                                       => 'Copiar código PIX',
            'Session expired. Reload the page and try again.'                                     => 'Sessão expirada. Recarregue a página e tente novamente.',
            'You do not have permission to dismiss this notice.'                                  => 'Você não tem permissão para fechar este aviso.',
            'User not identified.'                                                                => 'Usuário não identificado.',
            'Copied!'                                                                             => 'Copiado!',
            'Could not copy. Select the text and copy it manually.'                               => 'Não foi possível copiar. Selecione o texto e copie manualmente.',
            'PIX'                                                                                 => 'PIX',
        ];

        foreach ($translations as $msgid => $msgstr) {
            self::assertStringContainsString('msgid "' . $msgid . '"', $pot, 'POT should include English msgid: ' . $msgid);
            self::assertStringContainsString("msgid \"{$msgid}\"\nmsgstr \"{$msgstr}\"", $po, 'PO should translate: ' . $msgid);
        }
        self::assertStringContainsString(
            "msgid \"%s order\"\nmsgid_plural \"%s orders\"\nmsgstr[0] \"%s pedido\"\nmsgstr[1] \"%s pedidos\"",
            $po
        );
        foreach (['mais de %s pedido', 'gratuito', 'Mandar um PIX', 'Sessão expirada. Recarregue a página e tente novamente.'] as $portuguese_msgid) {
            self::assertStringNotContainsString('msgid "' . $portuguese_msgid . '"', $pot);
            self::assertStringNotContainsString('msgid "' . $portuguese_msgid . '"', $po);
        }
        self::assertStringContainsString('msgid "Settings"', $pot);
        self::assertStringNotContainsString('msgid "Configurações"', $pot);
        self::assertStringNotContainsString('picpay', strtolower($po));
        self::assertStringNotContainsString('picpay', strtolower($pot));

        $mo = $dir . '/' . $slug . '-pt_BR.mo';
        self::assertFileExists($mo);
        self::assertGreaterThan(20, filesize($mo));
        self::assertSame("\xde\x12\x04\x95", substr(file_get_contents($mo), 0, 4));
        self::assertFileExists($dir . '/' . $slug . '.pot');
        self::assertFileDoesNotExist($dir . '/wc-br-shipping-only-with-cep-pt_BR.po');
        self::assertFileDoesNotExist($dir . '/wc-br-shipping-only-with-cep.pot');
        self::assertFileDoesNotExist($dir . '/wc-br-shipping-only-with-cep-pt_BR.mo');
    }

    public function testTextDomainIsAlignedToWordPressOrgSlugAndPhpSourcesUseEnglishUiStrings(): void
    {
        $trunk = dirname(__DIR__) . '/trunk';
        $main  = file_get_contents($trunk . '/wc-br-shipping-only-with-cep.php');
        self::assertStringContainsString('Text Domain:       calculo-do-frete-somente-com-o-cep-wc-brasil', $main);
        self::assertStringContainsString('Domain Path:       /languages', $main);

        $i18n = file_get_contents($trunk . '/includes/class-wc-br-shipping-only-with-cep-i18n.php');
        self::assertStringContainsString("'calculo-do-frete-somente-com-o-cep-wc-brasil'", $i18n);

        $admin = file_get_contents($trunk . '/admin/class-wc-br-shipping-only-with-cep-admin.php');
        self::assertStringNotContainsString('>Configurações<', $admin);
        self::assertStringContainsString("esc_html__('Settings', 'calculo-do-frete-somente-com-o-cep-wc-brasil')", $admin);
        self::assertStringNotContainsString('Ativar máscara no campo de CEP', $admin);
        self::assertStringNotContainsString('Desculpe, mas o plugin', $admin);

        $notice = file_get_contents($trunk . '/admin/class-wc-br-shipping-only-with-cep-donation-notice.php');
        foreach (['Mandar um PIX', 'Não mostrar novamente', 'Sessão expirada', 'Copiado!', 'mais de %s pedido', 'gratuito', 'Eu sei que esse plugin'] as $portuguese) {
            self::assertStringNotContainsString($portuguese, $notice, 'PHP source must use English msgids, found: ' . $portuguese);
        }
        self::assertStringNotContainsString('self::TEXT_DOMAIN', $notice);
        self::assertStringContainsString("'calculo-do-frete-somente-com-o-cep-wc-brasil'", $notice);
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
            'esc_html__'             => static fn(string $text, string $domain = 'default'): string => $text,
        ]);

        // Stub the constant used by deactivate_plugins() inside check_woocommerce().
        if (!defined('WC_BR_SHIPPING_ONLY_WITH_CEP_PATH')) {
            define('WC_BR_SHIPPING_ONLY_WITH_CEP_PATH', 'wc-br-shipping-only-with-cep/wc-br-shipping-only-with-cep.php');
        }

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

        Functions\expect('deactivate_plugins')->never();

        $this->admin->check_woocommerce();

        $this->addToAssertionCount(1);
    }
}
