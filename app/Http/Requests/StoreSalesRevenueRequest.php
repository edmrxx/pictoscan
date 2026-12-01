<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\InvoiceScan;
use App\Services\VatCalculator;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;

class StoreSalesRevenueRequest extends FormRequest
{
    /**
     * Money text after commas are removed: 0 to 999,999,999.99, up to 2 decimals.
     * The same pattern is in resources/js/lib/vat.js.
     */
    public const MONEY_REGEX = '/^\d{1,9}(\.\d{1,2})?$/';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Accept "1,234.50": remove commas and spaces. An empty discount is 0.
     */
    protected function prepareForValidation(): void
    {
        $clean = fn ($value) => is_string($value) ? str_replace([',', ' '], '', trim($value)) : $value;

        $discount = $clean($this->input('discount'));

        $this->merge([
            'gross_amount' => $clean($this->input('gross_amount')),
            'discount' => ($discount === null || $discount === '') ? '0' : $discount,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'order_status' => ['required', 'string', Rule::in(config('sales_revenue.order_statuses'))],
            'payment_method' => ['required', 'string', Rule::in(config('sales_revenue.payment_methods'))],
            'description' => ['required', 'string', 'max:255'],
            'invoice_no' => ['required', 'string', 'max:50', $this->uniqueInvoiceRule()],
            'gross_amount' => ['required', 'regex:'.self::MONEY_REGEX],
            'discount' => ['required', 'regex:'.self::MONEY_REGEX],
            'vat_rate' => ['required', 'integer', Rule::in(array_keys(config('sales_revenue.vat_rates')))],
            'invoice_scan_id' => ['nullable', 'integer', $this->scanRule()],
        ];
    }

    /**
     * The scan must exist, belong to this user and this branch, be "done",
     * and not be linked to another record.
     */
    protected function scanRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            /** @var Branch $branch */
            $branch = $this->route('branch');
            $scan = InvoiceScan::find($value);

            $ok = $scan
                && $scan->user_id === $this->user()->id
                && $scan->branch_id === $branch->id
                && $scan->status === InvoiceScan::STATUS_DONE
                && ! $scan->isLinked();

            if (! $ok) {
                $fail('This invoice photo cannot be used. Please scan the invoice again.');
            }
        };
    }

    /**
     * Discount must not be more than the gross amount (compared in cents).
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $errors = $validator->errors();

                if ($errors->has('gross_amount') || $errors->has('discount')) {
                    return;
                }

                $gross = VatCalculator::toCents((string) $this->input('gross_amount'));
                $discount = VatCalculator::toCents((string) $this->input('discount'));

                if ($discount > $gross) {
                    $errors->add('discount', 'The discount cannot be more than the gross amount.');
                }
            },
        ];
    }

    /**
     * invoice_no is unique inside one branch, among records that are not deleted.
     */
    protected function uniqueInvoiceRule(): Unique
    {
        /** @var Branch $branch */
        $branch = $this->route('branch');

        return Rule::unique('sales_revenues', 'invoice_no')
            ->where('branch_id', $branch->id)
            ->whereNull('deleted_at');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $money = 'Enter an amount from 0 to 999,999,999.99 with up to 2 decimals, for example 1,234.50.';

        return [
            'customer_id.required' => 'Select a customer.',
            'customer_id.integer' => 'Select a customer.',
            'customer_id.exists' => 'The selected customer does not exist.',
            'entry_date.required' => 'Enter the date.',
            'entry_date.date_format' => 'Enter a valid date.',
            'order_status.required' => 'Select an order status.',
            'order_status.in' => 'Select a valid order status.',
            'payment_method.required' => 'Select a payment method.',
            'payment_method.in' => 'Select a valid payment method.',
            'description.required' => 'Enter a description.',
            'description.max' => 'The description must not be more than 255 characters.',
            'invoice_no.required' => 'Enter the invoice number.',
            'invoice_no.max' => 'The invoice number must not be more than 50 characters.',
            'invoice_no.unique' => 'This invoice number already exists in this branch.',
            'gross_amount.required' => 'Enter the gross amount.',
            'gross_amount.regex' => $money,
            'discount.required' => 'Enter the discount, or 0.',
            'discount.regex' => $money,
            'vat_rate.required' => 'Select a VAT rate.',
            'vat_rate.integer' => 'Select a valid VAT rate.',
            'vat_rate.in' => 'Select a valid VAT rate.',
        ];
    }
}
