<?php
/**
 * Tests for WC_Br_Shipping_Only_With_Cep_Public.
 *
 * Covers cep_is_between() and get_state_by_cep() without requiring WordPress.
 */

declare(strict_types=1);

use Brain\Monkey;
use PHPUnit\Framework\TestCase;

class PublicTest extends TestCase
{
    private WC_Br_Shipping_Only_With_Cep_Public $public;

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        // Stub WordPress helpers used by the public hooks.
        Monkey\Functions\stubs([
            'sanitize_text_field' => static fn(string $v): string => $v,
            'wp_unslash'          => static fn($v) => $v,
        ]);

        $this->public = new WC_Br_Shipping_Only_With_Cep_Public(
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
    // cep_is_between()
    // ------------------------------------------------------------------

    public function testCepIsBetweenReturnsTrueForCepInRange(): void
    {
        self::assertTrue($this->public->cep_is_between('01310100', '01000000', '19999999'));
    }

    public function testCepIsBetweenReturnsFalseForCepBelowMin(): void
    {
        self::assertFalse($this->public->cep_is_between('00999999', '01000000', '19999999'));
    }

    public function testCepIsBetweenReturnsFalseForCepAboveMax(): void
    {
        self::assertFalse($this->public->cep_is_between('20000000', '01000000', '19999999'));
    }

    public function testCepIsBetweenStripsHyphenMask(): void
    {
        // CEP with mask "01310-100" should still resolve correctly.
        self::assertTrue($this->public->cep_is_between('01310-100', '01000000', '19999999'));
    }

    public function testCepIsBetweenTrueOnMinBoundary(): void
    {
        self::assertTrue($this->public->cep_is_between('01000000', '01000000', '19999999'));
    }

    public function testCepIsBetweenTrueOnMaxBoundary(): void
    {
        self::assertTrue($this->public->cep_is_between('19999999', '01000000', '19999999'));
    }

    public function testCepIsBetweenReturnsFalseForJunkInput(): void
    {
        self::assertFalse($this->public->cep_is_between('not-a-cep', '01000000', '19999999'));
        self::assertFalse($this->public->cep_is_between('abcdefgh', '01000000', '19999999'));
        self::assertFalse($this->public->cep_is_between('', '01000000', '19999999'));
    }

    // ------------------------------------------------------------------
    // get_state_by_cep() — one CEP per state
    // ------------------------------------------------------------------

    /** @dataProvider cepStateProvider */
    public function testGetStateByCepReturnsCorrectState(string $cep, string $expectedState): void
    {
        self::assertSame($expectedState, $this->public->get_state_by_cep($cep));
    }

    /** @return array<string, array{string, string}> */
    public static function cepStateProvider(): array
    {
        return [
            'AC' => ['69950000', 'AC'],
            'AL' => ['57020000', 'AL'],
            'AM_range1' => ['69050000', 'AM'],
            'AM_range2' => ['69450000', 'AM'],
            'AP' => ['68910000', 'AP'],
            'BA' => ['40010000', 'BA'],
            'CE' => ['60150000', 'CE'],
            'DF_range1' => ['70040900', 'DF'],
            'DF_range2' => ['73050000', 'DF'],
            'ES' => ['29010000', 'ES'],
            'GO_range1' => ['72810000', 'GO'],
            'GO_range2' => ['74110000', 'GO'],
            'MA' => ['65010000', 'MA'],
            'MG' => ['30110000', 'MG'],
            'MS' => ['79010000', 'MS'],
            'MT' => ['78010000', 'MT'],
            'PA' => ['66010000', 'PA'],
            'PB' => ['58010000', 'PB'],
            'PE' => ['50010000', 'PE'],
            'PI' => ['64010000', 'PI'],
            'PR' => ['80010000', 'PR'],
            'RJ' => ['20010000', 'RJ'],
            'RN' => ['59010000', 'RN'],
            'RO' => ['76810000', 'RO'],
            'RR' => ['69310000', 'RR'],
            'RS' => ['90010000', 'RS'],
            'SC' => ['88010000', 'SC'],
            'SE' => ['49010000', 'SE'],
            'SP' => ['01310100', 'SP'],
            'TO' => ['77010000', 'TO'],
        ];
    }

    public function testGetStateByCepReturnsNullForInvalidCep(): void
    {
        self::assertNull($this->public->get_state_by_cep('00000000'));
    }

    public function testGetStateByCepReturnsNullForEmptyCep(): void
    {
        self::assertNull($this->public->get_state_by_cep(''));
    }

    public function testGetStateByCepHandlesFormattedAndDigitsOnlyCep(): void
    {
        self::assertSame('SP', $this->public->get_state_by_cep('01310-100'));
        self::assertSame('SP', $this->public->get_state_by_cep('01310100'));
    }

    /** @dataProvider junkCepProvider */
    public function testGetStateByCepReturnsNullForJunkOrLetterInput(string $cep): void
    {
        self::assertNull($this->public->get_state_by_cep($cep));
    }

    /** @return array<string, array{string}> */
    public static function junkCepProvider(): array
    {
        return [
            'letters with hyphens' => ['not-a-cep'],
            'letters only'         => ['abcdefgh'],
            'symbols only'         => ['-----'],
            'zero padded'          => ['00000-000'],
        ];
    }

    public function testGetStateByCepResolvesStateBoundaries(): void
    {
        self::assertSame('AC', $this->public->get_state_by_cep('69900-000'));
        self::assertSame('AC', $this->public->get_state_by_cep('69999-999'));
        self::assertSame('SP', $this->public->get_state_by_cep('01000-000'));
        self::assertSame('SP', $this->public->get_state_by_cep('19999-999'));
        self::assertNull($this->public->get_state_by_cep('00999-999'));
    }

    // ------------------------------------------------------------------
    // apply_correct_state() — mocked WC environment
    // ------------------------------------------------------------------

    public function testApplyCorrectStateCallsSetLocationWithCorrectState(): void
    {
        // Mock WP/WC functions used by apply_correct_state().
        Monkey\Functions\stubs([
            'wc_clean'            => static fn($v) => $v,
            'wc_format_postcode'  => static fn($cep, $country) => preg_replace('/[^0-9]/', '', $cep),
        ]);

        // Build a minimal WC() stub: WC()->shipping->reset_shipping() and
        // WC()->customer->set_location() / save() must be callable.
        $customerMock = new class {
            public ?array $locationArgs = null;
            public bool $saved = false;

            public function set_location(string $country, string $state, string $postcode, string $city): void
            {
                $this->locationArgs = compact('country', 'state', 'postcode', 'city');
            }

            public function save(): void
            {
                $this->saved = true;
            }
        };

        $shippingMock = new class {
            public bool $reset = false;
            public function reset_shipping(): void { $this->reset = true; }
        };

        $wcMock           = new stdClass();
        $wcMock->customer = $customerMock;
        $wcMock->shipping = $shippingMock;

        Monkey\Functions\stubs([
            'WC' => static fn() => $wcMock,
        ]);

        $_POST['calc_shipping_postcode'] = '01310100'; // SP

        $this->public->apply_correct_state();

        self::assertTrue($shippingMock->reset, 'reset_shipping() should have been called');
        self::assertNotNull($customerMock->locationArgs);
        self::assertSame('BR', $customerMock->locationArgs['country']);
        self::assertSame('SP', $customerMock->locationArgs['state']);
        self::assertTrue($customerMock->saved, 'customer->save() should have been called');

        unset($_POST['calc_shipping_postcode']);
    }
}
