<?php

namespace Tests\Unit;

use App\Services\VatCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VatCalculatorTest extends TestCase
{
    /**
     * Same values as tests/js/vat.test.js.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function examples(): array
    {
        return [
            '2000.00' => ['2000.00', '214.29', '1785.71'],
            '1120.00' => ['1120.00', '120.00', '1000.00'],
            '100.00' => ['100.00', '10.71', '89.29'],
            '333.33' => ['333.33', '35.71', '297.62'],
            '0.01' => ['0.01', '0.00', '0.01'],
            '0.00' => ['0.00', '0.00', '0.00'],
        ];
    }

    #[DataProvider('examples')]
    public function test_vat_examples(string $after, string $vat, string $net): void
    {
        $result = (new VatCalculator)->calculate($after, '0', 12);

        $this->assertSame($after, $result['amount_after_discount']);
        $this->assertSame($vat, $result['total_vat']);
        $this->assertSame($net, $result['net_of_vat']);
    }

    public function test_gross_minus_discount(): void
    {
        $result = (new VatCalculator)->calculate('2240.00', '240.00', 12);

        $this->assertSame(['amount_after_discount' => '2000.00', 'total_vat' => '214.29', 'net_of_vat' => '1785.71'], $result);
    }

    public function test_float_and_comma_inputs(): void
    {
        $calc = new VatCalculator;

        $this->assertSame('214.29', $calc->calculate(2240.0, 240.0, 12)['total_vat']);
        $this->assertSame('2000.00', $calc->calculate('2,240.00', '240', 12)['amount_after_discount']);
        $this->assertSame('1234.50', $calc->calculate('1234.5', '0', 12)['amount_after_discount']);
    }

    public function test_net_plus_vat_always_equals_amount_after_discount(): void
    {
        $calc = new VatCalculator;

        foreach (['0.01', '0.05', '0.09', '1.00', '9.99', '57.33', '1000.01', '123456.78', '999999999.99'] as $amount) {
            $r = $calc->calculate($amount, '0', 12);
            $sum = VatCalculator::toCents($r['net_of_vat']) + VatCalculator::toCents($r['total_vat']);
            $this->assertSame(VatCalculator::toCents($r['amount_after_discount']), $sum, "Cent difference for {$amount}");
        }
    }

    public function test_half_up_rounding(): void
    {
        // 0.14 * 12 / 112 = 1.5 cents exactly. Half up gives 2 cents.
        $this->assertSame(2, VatCalculator::vatCents(14, 12));
        $this->assertSame('0.02', (new VatCalculator)->calculate('0.14', '0', 12)['total_vat']);
    }

    public function test_maximum_amount(): void
    {
        $r = (new VatCalculator)->calculate('999999999.99', '0', 12);

        $this->assertSame('999999999.99', $r['amount_after_discount']);
        $this->assertSame('107142857.14', $r['total_vat']);
        $this->assertSame('892857142.85', $r['net_of_vat']);
    }

    public function test_discount_bigger_than_gross_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The discount cannot be more than the gross amount.');

        (new VatCalculator)->calculate('100.00', '100.01', 12);
    }

    public function test_negative_gross_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new VatCalculator)->calculate('-1.00', '0', 12);
    }

    public function test_negative_discount_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new VatCalculator)->calculate('100.00', -5, 12);
    }

    public function test_non_numeric_input_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new VatCalculator)->calculate('12abc', '0', 12);
    }

    public function test_amount_over_the_limit_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new VatCalculator)->calculate('1000000000.00', '0', 12);
    }
}
