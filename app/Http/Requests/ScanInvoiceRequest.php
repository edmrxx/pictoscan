<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ScanInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * The file type is checked from the content (mimetypes uses the real
     * type, not the file name). HEIC passes here so the preparer can give
     * the clear "Please use a JPG or PNG photo." message.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $mimes = [...config('invoice_scan.allowed_mimes'), 'image/heic', 'image/heif'];

        return [
            'invoice' => [
                'required',
                'file',
                'max:'.(int) config('invoice_scan.max_upload_kb'),
                'mimetypes:'.implode(',', $mimes),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $mb = (int) round(config('invoice_scan.max_upload_kb') / 1024);

        return [
            'invoice.required' => 'Please choose a photo or a PDF file.',
            'invoice.file' => 'Please use a JPG, PNG or PDF file.',
            'invoice.uploaded' => "The file could not be uploaded. The limit is {$mb} MB.",
            'invoice.max' => "The file is too big. The limit is {$mb} MB.",
            'invoice.mimetypes' => 'Please use a JPG, PNG or PDF file.',
        ];
    }

    /**
     * Same JSON shape as the other scan errors: {code, message}.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'code' => 'invalid_file',
            'message' => $validator->errors()->first('invoice'),
        ], 422));
    }
}
