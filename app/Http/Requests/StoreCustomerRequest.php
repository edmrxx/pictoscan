<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
                // Unique, case-insensitive (works on MySQL and SQLite).
                function (string $attribute, mixed $value, Closure $fail) {
                    $exists = Customer::query()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $value))])
                        ->exists();

                    if ($exists) {
                        $fail('A customer with this name already exists.');
                    }
                },
            ],
            'tin' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the customer name.',
            'name.max' => 'The name must not be more than 150 characters.',
            'tin.max' => 'The TIN must not be more than 20 characters.',
            'address.max' => 'The address must not be more than 255 characters.',
        ];
    }
}
