<?php

namespace Tests\Unit;

use App\Services\InvoiceScan\InvoiceResultNormalizer as N;
use App\Services\InvoiceScan\ScanException;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class InvoiceResultNormalizerTest extends TestCase
{
    private N $n;

    private CarbonImmutable $today;

    protected function setUp(): void
    {
        parent::setUp();

        $this->n = new N(['Cash', 'GCash', 'Bank Transfer', 'Card'], [12 => 'Vatable Sales'], 'Cash', 12);
        $this->today = CarbonImmutable::parse('2026-12-03', 'Asia/Manila');
    }

    private static function f(mixed $value, string $confidence = 'high'): array
    {
        return ['value' => $value, 'confidence' => $confidence];
    }

    private function raw(array $overrides = []): array
    {
        return array_replace([
            'is_invoice' => true,
            'invoice_no' => self::f('SI-9001'),
            'invoice_date' => self::f('2026-11-28'),
            'description' => self::f('Dine-in meals'),
            'payment_method' => self::f('Cash'),
            'gross_amount' => self::f(2240),
            'discount' => self::f(240),
            'total_due' => self::f(2000),
            'printed_vat' => self::f(214.29),
            'vat_rate' => self::f(12),
            'customer_name' => self::f(null),
            'customer_tin' => self::f(null),
            'notes' => null,
        ], $overrides);
    }

    private function run_(array $overrides = [], array $customers = [], ?int $default = 1): array
    {
        return $this->n->normalize($this->raw($overrides), $customers, $default, $this->today);
    }

    public function test_clean_invoice_is_all_ai(): void
    {
        $r = $this->run_();

        $this->assertSame('2026-11-28', $r['fields']['entry_date']['value']);
        $this->assertSame('2240.00', $r['fields']['gross_amount']['value']);
        $this->assertSame('240.00', $r['fields']['discount']['value']);
        $this->assertSame(12, $r['fields']['vat_rate']['value']);
        $this->assertSame('Cash', $r['fields']['payment_method']['value']);
        foreach (['entry_date', 'invoice_no', 'description', 'payment_method', 'gross_amount', 'discount', 'vat_rate'] as $key) {
            $this->assertSame('ai', $r['fields'][$key]['status'], $key);
        }
        $this->assertSame('default', $r['fields']['customer_id']['status']);
        $this->assertSame(1, $r['fields']['customer_id']['value']);
        $this->assertSame(0, $r['check_count']);
        $this->assertNull($r['customer_hint']);
    }

    public function test_money_formats(): void
    {
        $this->assertSame(123450, $this->n->money('1,234.50'));
        $this->assertSame(123450, $this->n->money('P 1,234.50'));
        $this->assertSame(123450, $this->n->money('PHP1,234.50'));
        $this->assertSame(123450, $this->n->money('₱ 1,234.50'));
        $this->assertSame(123450, $this->n->money(1234.5));
        $this->assertSame(100, $this->n->money(1));
        $this->assertNull($this->n->money(-5));
        $this->assertNull($this->n->money('-5.00'));
        $this->assertNull($this->n->money('12abc'));
        $this->assertNull($this->n->money(1000000000));
        $this->assertNull($this->n->money('1,000,000,000.00'));
        $this->assertSame(99999999999, $this->n->money('999,999,999.99'));
        $this->assertNull($this->n->money(null));
        $this->assertNull($this->n->money(true));
    }

    public function test_dates(): void
    {
        $this->assertSame('2026-02-28', $this->n->date('2026-02-28', $this->today));
        $this->assertNull($this->n->date('2026-02-30', $this->today));
        $this->assertNull($this->n->date('02/28/2026', $this->today));
        $this->assertNull($this->n->date('1999-12-31', $this->today));
        $this->assertSame('2000-01-01', $this->n->date('2000-01-01', $this->today));
        $this->assertSame('2027-12-03', $this->n->date('2027-12-03', $this->today));
        $this->assertNull($this->n->date('2027-12-04', $this->today));
        $this->assertNull($this->n->date(20261128, $this->today));
    }

    public function test_missing_date_uses_today_with_check(): void
    {
        $r = $this->run_(['invoice_date' => self::f('not a date')]);

        $this->assertSame('2026-12-03', $r['fields']['entry_date']['value']);
        $this->assertSame('check', $r['fields']['entry_date']['status']);
        $this->assertSame(N::NOTE_NO_DATE, $r['fields']['entry_date']['note']);
    }

    public function test_payment_method_not_in_list_is_default(): void
    {
        $this->assertSame('GCash', $this->n->paymentMethod('gcash'));
        $this->assertNull($this->n->paymentMethod('Bitcoin'));

        $r = $this->run_(['payment_method' => self::f('Bitcoin')]);
        $this->assertSame('Cash', $r['fields']['payment_method']['value']);
        $this->assertSame('default', $r['fields']['payment_method']['status']);
    }

    public function test_vat_rate_not_in_list_is_default(): void
    {
        $this->assertSame(12, $this->n->vatRate('12'));
        $this->assertSame(12, $this->n->vatRate(12.0));
        $this->assertNull($this->n->vatRate(5));
        $this->assertNull($this->n->vatRate(12.5));

        $r = $this->run_(['vat_rate' => self::f(5), 'printed_vat' => self::f(null)]);
        $this->assertSame(12, $r['fields']['vat_rate']['value']);
        $this->assertSame('default', $r['fields']['vat_rate']['status']);
    }

    public function test_text_is_cleaned_and_cut(): void
    {
        $this->assertSame('A B', $this->n->text("  A\x00\x07  B \n", 50));
        $this->assertSame(50, mb_strlen($this->n->text(str_repeat('x', 80), 50)));
        $this->assertNull($this->n->text('   ', 50));

        $r = $this->run_(['invoice_no' => self::f(str_repeat('9', 80)), 'description' => self::f(str_repeat('d', 300))]);
        $this->assertSame(50, mb_strlen($r['fields']['invoice_no']['value']));
        $this->assertSame(255, mb_strlen($r['fields']['description']['value']));
    }

    public function test_missing_invoice_no_and_description_are_empty_with_check(): void
    {
        $r = $this->run_(['invoice_no' => self::f(null), 'description' => self::f('')]);

        foreach (['invoice_no', 'description'] as $key) {
            $this->assertSame('', $r['fields'][$key]['value']);
            $this->assertSame('check', $r['fields'][$key]['status']);
            $this->assertSame(N::NOTE_NOT_FOUND, $r['fields'][$key]['note']);
        }
        $this->assertSame(2, $r['check_count']);
    }

    public function test_total_due_mismatch_marks_gross_and_discount(): void
    {
        $r = $this->run_(['total_due' => self::f(1990)]);

        $this->assertSame('check', $r['fields']['gross_amount']['status']);
        $this->assertSame('check', $r['fields']['discount']['status']);
        $this->assertSame(N::NOTE_TOTAL_MISMATCH, $r['fields']['gross_amount']['note']);

        // One cent is accepted.
        $r = $this->run_(['total_due' => self::f(2000.01)]);
        $this->assertSame('ai', $r['fields']['gross_amount']['status']);
    }

    public function test_gross_missing_is_calculated_from_total(): void
    {
        $r = $this->run_(['gross_amount' => self::f(null), 'total_due' => self::f(2000), 'discount' => self::f(240)]);

        $this->assertSame('2240.00', $r['fields']['gross_amount']['value']);
        $this->assertSame('check', $r['fields']['gross_amount']['status']);
        $this->assertSame(N::NOTE_GROSS_FROM_TOTAL, $r['fields']['gross_amount']['note']);
    }

    public function test_gross_and_total_missing_is_empty_with_check(): void
    {
        $r = $this->run_(['gross_amount' => self::f(null), 'total_due' => self::f(null), 'printed_vat' => self::f(null)]);

        $this->assertSame('', $r['fields']['gross_amount']['value']);
        $this->assertSame('check', $r['fields']['gross_amount']['status']);
    }

    public function test_printed_vat_mismatch_marks_vat_rate(): void
    {
        $r = $this->run_(['printed_vat' => self::f(240.00)]);

        $this->assertSame('check', $r['fields']['vat_rate']['status']);
        $this->assertSame(N::NOTE_VAT_MISMATCH, $r['fields']['vat_rate']['note']);

        // Within 0.02 is accepted.
        $r = $this->run_(['printed_vat' => self::f(214.31)]);
        $this->assertSame('ai', $r['fields']['vat_rate']['status']);
    }

    public function test_discount_null_is_zero_default(): void
    {
        $r = $this->run_(['discount' => self::f(null), 'gross_amount' => self::f(2000), 'total_due' => self::f(2000)]);

        $this->assertSame('0.00', $r['fields']['discount']['value']);
        $this->assertSame('default', $r['fields']['discount']['status']);
        $this->assertSame('ai', $r['fields']['gross_amount']['status']);
    }

    public function test_discount_more_than_gross_is_check(): void
    {
        $r = $this->run_(['gross_amount' => self::f(100), 'discount' => self::f(150), 'total_due' => self::f(null)]);

        $this->assertSame('check', $r['fields']['discount']['status']);
        $this->assertSame(N::NOTE_DISCOUNT_TOO_BIG, $r['fields']['discount']['note']);
    }

    public function test_confidence_low_and_medium_are_check_high_is_ai(): void
    {
        $r = $this->run_([
            'invoice_no' => self::f('SI-1', 'low'),
            'description' => self::f('Meals', 'medium'),
            'payment_method' => self::f('Card', 'high'),
            'invoice_date' => self::f('2026-11-28', 'nonsense'),
        ]);

        $this->assertSame('check', $r['fields']['invoice_no']['status']);
        $this->assertSame('check', $r['fields']['description']['status']);
        $this->assertSame('ai', $r['fields']['payment_method']['status']);
        $this->assertSame('check', $r['fields']['entry_date']['status']);
        $this->assertSame(3, $r['check_count']);
    }

    public function test_is_invoice_false_is_not_invoice_error(): void
    {
        try {
            $this->run_(['is_invoice' => false]);
            $this->fail('No exception.');
        } catch (ScanException $e) {
            $this->assertSame('not_invoice', $e->errorCode);
            $this->assertSame(422, $e->status());
        }
    }

    public function test_customer_match_by_tin_digits_only(): void
    {
        $customers = [['id' => 7, 'tin' => '123-456-789-00000'], ['id' => 8, 'tin' => '999-999-999-00000']];

        $r = $this->run_(['customer_tin' => self::f('123 456 789 00000'), 'customer_name' => self::f('Juan')], $customers);

        $this->assertSame(7, $r['fields']['customer_id']['value']);
        $this->assertSame('ai', $r['fields']['customer_id']['status']);
        $this->assertSame(N::NOTE_MATCHED_TIN, $r['fields']['customer_id']['note']);
        $this->assertNull($r['customer_hint']);
    }

    public function test_customer_no_match_gives_hint(): void
    {
        $r = $this->run_(['customer_tin' => self::f('111-222-333'), 'customer_name' => self::f('New Buyer')], [['id' => 7, 'tin' => '123']], 1);

        $this->assertSame(1, $r['fields']['customer_id']['value']);
        $this->assertSame('default', $r['fields']['customer_id']['status']);
        $this->assertSame(['name' => 'New Buyer', 'tin' => '111-222-333'], $r['customer_hint']);
    }

    public function test_customer_two_matches_is_not_selected(): void
    {
        $customers = [['id' => 7, 'tin' => '123-456-789'], ['id' => 8, 'tin' => '123456789']];

        $r = $this->run_(['customer_tin' => self::f('123456789')], $customers, 1);

        $this->assertSame(1, $r['fields']['customer_id']['value']);
        $this->assertSame('default', $r['fields']['customer_id']['status']);
        $this->assertSame(['name' => null, 'tin' => '123456789'], $r['customer_hint']);
    }

    public function test_bad_shape_does_not_crash(): void
    {
        $r = $this->n->normalize(['is_invoice' => true, 'invoice_no' => 'not-an-object', 'gross_amount' => ['value' => ['x']]], [], null, $this->today);

        $this->assertSame('check', $r['fields']['invoice_no']['status']);
        $this->assertSame('', $r['fields']['gross_amount']['value']);
        $this->assertNull($r['fields']['customer_id']['value']);
    }
}
