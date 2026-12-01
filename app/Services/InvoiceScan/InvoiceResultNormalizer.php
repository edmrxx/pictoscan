<?php

namespace App\Services\InvoiceScan;

use App\Services\VatCalculator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Cleans and cross-checks the AI answer. The AI output is NOT trusted.
 *
 * Pure class: no database, no config() inside. The service passes the
 * option lists and the customers in. Easy to unit test.
 *
 * Field status:
 *   ai      value found, confidence high
 *   check   confidence medium/low, a cross-check failed, or a needed value
 *           was not found
 *   default a default value is used
 */
class InvoiceResultNormalizer
{
    public const FIELDS = [
        'invoice_no', 'invoice_date', 'description', 'payment_method', 'gross_amount',
        'discount', 'total_due', 'printed_vat', 'vat_rate', 'customer_name', 'customer_tin',
    ];

    public const NOTE_NOT_FOUND = 'Not found on the invoice. Please type it.';

    public const NOTE_NO_DATE = "The date was not found. Today's date is used.";

    public const NOTE_TOTAL_MISMATCH = 'The amounts do not add up to the total on the invoice.';

    public const NOTE_GROSS_FROM_TOTAL = 'Gross is calculated from the total.';

    public const NOTE_VAT_MISMATCH = 'The VAT on the invoice is different from the computed VAT.';

    public const NOTE_NO_DISCOUNT = 'No discount found on the invoice. 0 is used.';

    public const NOTE_DISCOUNT_TOO_BIG = 'The discount is more than the gross amount.';

    public const NOTE_MATCHED_TIN = 'Matched by TIN.';

    /**
     * @param  list<string>  $paymentMethods
     * @param  array<int, string>  $vatRates  rate => vat type
     */
    public function __construct(
        private readonly array $paymentMethods,
        private readonly array $vatRates,
        private readonly string $defaultPaymentMethod,
        private readonly int $defaultVatRate,
        private readonly string $timezone = 'Asia/Manila',
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            array_values(config('sales_revenue.payment_methods')),
            config('sales_revenue.vat_rates'),
            (string) config('sales_revenue.default_payment_method'),
            (int) config('sales_revenue.default_vat_rate'),
            (string) config('app.timezone'),
        );
    }

    /**
     * @param  array<string, mixed>  $raw  the AI answer
     * @param  iterable<array{id: int, tin: ?string}>  $customers  customers that have a TIN
     * @param  int|null  $defaultCustomerId  "Various Customers"
     * @return array{fields: array<string, array{value: mixed, status: string, note: ?string}>, customer_hint: ?array{name: ?string, tin: ?string}, check_count: int, notes: ?string}
     *
     * @throws ScanException not_invoice
     */
    public function normalize(array $raw, iterable $customers = [], ?int $defaultCustomerId = null, ?CarbonInterface $today = null): array
    {
        if (($raw['is_invoice'] ?? null) !== true) {
            throw new ScanException('not_invoice');
        }

        $today = CarbonImmutable::instance($today ?? now())->setTimezone($this->timezone)->startOfDay();
        $in = fn (string $key): array => $this->field($raw, $key);

        $fields = [];

        // Date
        $date = $this->date($in('invoice_date')['value'], $today);
        $fields['entry_date'] = $date === null
            ? $this->mark($today->toDateString(), 'check', self::NOTE_NO_DATE)
            : $this->byConfidence($date, $in('invoice_date')['confidence']);

        // Text fields
        foreach (['invoice_no' => 50, 'description' => 255] as $key => $max) {
            $value = $this->text($in($key)['value'], $max);
            $fields[$key] = $value === null
                ? $this->mark('', 'check', self::NOTE_NOT_FOUND)
                : $this->byConfidence($value, $in($key)['confidence']);
        }

        // Payment method
        $method = $this->paymentMethod($in('payment_method')['value']);
        $fields['payment_method'] = $method === null
            ? $this->mark($this->defaultPaymentMethod, 'default', 'Not shown on the invoice. The default is used.')
            : $this->byConfidence($method, $in('payment_method')['confidence']);

        // Amounts (integer cents)
        $gross = $this->money($in('gross_amount')['value']);
        $discount = $this->money($in('discount')['value']);
        $total = $this->money($in('total_due')['value']);
        $printedVat = $this->money($in('printed_vat')['value']);

        $fields['discount'] = $discount === null
            ? $this->mark('0.00', 'default', self::NOTE_NO_DISCOUNT)
            : $this->byConfidence(VatCalculator::format($discount), $in('discount')['confidence']);
        $discount ??= 0;

        if ($gross === null && $total !== null && $total + $discount <= VatCalculator::MAX_CENTS) {
            $gross = $total + $discount;
            $fields['gross_amount'] = $this->mark(VatCalculator::format($gross), 'check', self::NOTE_GROSS_FROM_TOTAL);
        } elseif ($gross === null) {
            $fields['gross_amount'] = $this->mark('', 'check', self::NOTE_NOT_FOUND);
        } else {
            $fields['gross_amount'] = $this->byConfidence(VatCalculator::format($gross), $in('gross_amount')['confidence']);
        }

        // VAT rate
        $rate = $this->vatRate($in('vat_rate')['value']);
        $fields['vat_rate'] = $rate === null
            ? $this->mark($this->defaultVatRate, 'default', "VAT rate not shown on the invoice. {$this->defaultVatRate}% is used.")
            : $this->byConfidence($rate, $in('vat_rate')['confidence']);
        $rate ??= $this->defaultVatRate;

        // Cross-checks
        if ($gross !== null && $discount > $gross) {
            $fields['discount'] = $this->mark($fields['discount']['value'], 'check', self::NOTE_DISCOUNT_TOO_BIG);
        } elseif ($gross !== null) {
            $after = $gross - $discount;

            if ($total !== null && abs($after - $total) > 1) {
                $fields['gross_amount'] = $this->mark($fields['gross_amount']['value'], 'check', self::NOTE_TOTAL_MISMATCH);
                $fields['discount'] = $this->mark($fields['discount']['value'], 'check', self::NOTE_TOTAL_MISMATCH);
            }

            if ($printedVat !== null && $rate === 12 && abs(VatCalculator::vatCents($after, 12) - $printedVat) > 2) {
                $fields['vat_rate'] = $this->mark($fields['vat_rate']['value'], 'check', self::NOTE_VAT_MISMATCH);
            }
        }

        // Customer: match by TIN (digits only), exactly one customer.
        $name = $this->text($in('customer_name')['value'], 150);
        $tin = $this->text($in('customer_tin')['value'], 20);
        $matchId = $this->matchCustomer($tin, $customers);

        if ($matchId !== null) {
            $fields['customer_id'] = $this->mark($matchId, 'ai', self::NOTE_MATCHED_TIN);
            $hint = null;
        } else {
            $fields['customer_id'] = $this->mark($defaultCustomerId, 'default', null);
            $hint = ($name !== null || $tin !== null) ? ['name' => $name, 'tin' => $tin] : null;
        }

        $order = ['entry_date', 'invoice_no', 'description', 'payment_method', 'gross_amount', 'discount', 'vat_rate', 'customer_id'];
        $fields = array_merge(array_flip($order), $fields);

        return [
            'fields' => $fields,
            'customer_hint' => $hint,
            'check_count' => count(array_filter($fields, fn ($f) => $f['status'] === 'check')),
            'notes' => $this->text($raw['notes'] ?? null, 255),
        ];
    }

    /**
     * Money to integer cents. Accepts 1234.5, "1,234.50", "P 1,234.50", "PHP 1,234.50", "₱1,234.50".
     * Negative values, bad text and values above 999,999,999.99 give null.
     */
    public function money(mixed $value): ?int
    {
        if (is_int($value) || is_float($value)) {
            if (! is_finite((float) $value) || $value < 0) {
                return null;
            }

            $cents = (int) round($value * 100);
        } elseif (is_string($value)) {
            $text = preg_replace('/^\s*(php|p|₱)\s*/iu', '', trim($value)) ?? '';
            $text = str_replace([',', ' '], '', $text);

            if (! preg_match('/^\d+(\.\d+)?$/', $text)) {
                return null;
            }

            $cents = (int) round((float) $text * 100);
        } else {
            return null;
        }

        return $cents > VatCalculator::MAX_CENTS ? null : $cents;
    }

    /**
     * A real date (YYYY-MM-DD) from 2000-01-01 to one year after today.
     */
    public function date(mixed $value, CarbonInterface $today): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($value), $m)) {
            return null;
        }

        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];

        if (! checkdate($mo, $d, $y)) {
            return null;
        }

        $date = sprintf('%04d-%02d-%02d', $y, $mo, $d);

        if ($date < '2000-01-01' || $date > $today->addYear()->toDateString()) {
            return null;
        }

        return $date;
    }

    public function text(mixed $value, int $max): ?string
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    public function paymentMethod(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        foreach ($this->paymentMethods as $method) {
            if (mb_strtolower(trim($value)) === mb_strtolower($method)) {
                return $method;
            }
        }

        return null;
    }

    public function vatRate(mixed $value): ?int
    {
        if (! is_numeric($value) || (float) $value != (int) $value) {
            return null;
        }

        return array_key_exists((int) $value, $this->vatRates) ? (int) $value : null;
    }

    /**
     * @param  iterable<array{id: int, tin: ?string}>  $customers
     */
    public function matchCustomer(?string $tin, iterable $customers): ?int
    {
        $digits = preg_replace('/\D/', '', (string) $tin) ?? '';

        if ($digits === '') {
            return null;
        }

        $matches = [];

        foreach ($customers as $customer) {
            if ((preg_replace('/\D/', '', (string) ($customer['tin'] ?? '')) ?? '') === $digits) {
                $matches[] = (int) $customer['id'];
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }

    /**
     * @return array{value: mixed, confidence: string}
     */
    private function field(array $raw, string $key): array
    {
        $field = $raw[$key] ?? null;

        if (! is_array($field)) {
            return ['value' => null, 'confidence' => 'low'];
        }

        $confidence = $field['confidence'] ?? null;

        return [
            'value' => $field['value'] ?? null,
            'confidence' => in_array($confidence, ['high', 'medium', 'low'], true) ? $confidence : 'low',
        ];
    }

    private function byConfidence(mixed $value, string $confidence): array
    {
        return match ($confidence) {
            'high' => $this->mark($value, 'ai', null),
            'medium' => $this->mark($value, 'check', 'The AI is not fully sure. Please check this value.'),
            default => $this->mark($value, 'check', 'The text is hard to read. Please check this value.'),
        };
    }

    /**
     * @return array{value: mixed, status: string, note: ?string}
     */
    private function mark(mixed $value, string $status, ?string $note): array
    {
        return ['value' => $value, 'status' => $status, 'note' => $note];
    }
}
