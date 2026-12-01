<?php

namespace Tests\Feature\InvoiceScan;

use App\Models\Customer;
use App\Models\InvoiceScan;
use App\Models\SalesRevenue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class ScanEndpointTest extends InvoiceScanTestCase
{
    public function test_guest_cannot_scan_see_images_or_delete_scans(): void
    {
        $scan = $this->makeScan();

        $this->postJson(route('branches.sales-revenue.scan', $this->branch), ['invoice' => $this->photo()])->assertUnauthorized();
        $this->get(route('invoice-scans.image', $scan))->assertRedirect(route('login'));
        $this->deleteJson(route('invoice-scans.destroy', $scan))->assertUnauthorized();

        Http::assertNothingSent();
        $this->assertModelExists($scan);
    }

    public function test_scan_works_with_a_fake_api_answer(): void
    {
        $this->fakeApi();

        $response = $this->scan();

        $response->assertOk();
        $scan = InvoiceScan::sole();

        $response->assertJson([
            'scan_id' => $scan->id,
            'image_url' => route('invoice-scans.image', $scan),
            'check_count' => 0,
            'customer_hint' => null,
            'fields' => [
                'invoice_no' => ['value' => 'SI-9001', 'status' => 'ai'],
                'payment_method' => ['value' => 'GCash', 'status' => 'ai'],
                'gross_amount' => ['value' => '2240.00', 'status' => 'ai'],
                'discount' => ['value' => '240.00', 'status' => 'ai'],
                'vat_rate' => ['value' => 12, 'status' => 'ai'],
                'customer_id' => ['value' => $this->various->id, 'status' => 'default'],
            ],
        ]);

        // Row
        $this->assertSame(InvoiceScan::STATUS_DONE, $scan->status);
        $this->assertSame($this->user->id, $scan->user_id);
        $this->assertSame($this->branch->id, $scan->branch_id);
        $this->assertSame(1234, $scan->input_tokens);
        $this->assertSame(210, $scan->output_tokens);
        $this->assertSame('claude-test-model', $scan->model);
        $this->assertSame('image/jpeg', $scan->mime);
        $this->assertSame('My Invoice.jpg', $scan->original_name);
        $this->assertSame('SI-9001', $scan->extracted['fields']['invoice_no']['value']);

        // File: private disk, random name, scaled down to 1600 px.
        $this->assertMatchesRegularExpression('#^invoice-scans/\d{4}/\d{2}/[0-9a-z]{26}\.jpg$#', $scan->path);
        Storage::disk('local')->assertExists($scan->path);
        [$w, $h] = getimagesizefromstring(Storage::disk('local')->get($scan->path));
        $this->assertSame(1600, max($w, $h));
        $this->assertSame([1600, 1067], [$w, $h]);

        // The scan never saves a sales revenue record.
        $this->assertSame(0, SalesRevenue::count());
    }

    public function test_small_image_is_not_scaled_up(): void
    {
        $this->fakeApi();

        $this->scan($this->photo(800, 600))->assertOk();

        [$w, $h] = getimagesizefromstring(Storage::disk('local')->get(InvoiceScan::sole()->path));
        $this->assertSame([800, 600], [$w, $h]);
    }

    public function test_request_sent_to_the_api_is_correct(): void
    {
        $this->fakeApi();

        $this->scan()->assertOk();

        Http::assertSent(function (Request $request) {
            $image = $request['messages'][0]['content'][0];

            return $request->url() === 'https://api.anthropic.com/v1/messages'
                && $request->method() === 'POST'
                && $request->hasHeader('x-api-key', 'test-key-not-real')
                && $request->hasHeader('anthropic-version', '2023-06-01')
                && $request['model'] === 'claude-test-model'
                && $request['max_tokens'] === 4000
                && $request['output_config']['effort'] === 'low'
                && $request['output_config']['format']['type'] === 'json_schema'
                && in_array('is_invoice', $request['output_config']['format']['schema']['required'], true)
                && ! isset($request['tool_choice'])
                && str_contains($request['system'], '"GCash"')
                && $image['type'] === 'image'
                && $image['source']['type'] === 'base64'
                && $image['source']['media_type'] === 'image/jpeg'
                && base64_decode($image['source']['data'], true) !== false
                && $request['messages'][0]['content'][1] === ['type' => 'text', 'text' => 'Read this invoice.'];
        });
    }

    public function test_pdf_is_sent_as_a_document_block_without_change(): void
    {
        $this->fakeApi();
        $pdf = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";

        $this->scan(UploadedFile::fake()->createWithContent('invoice.pdf', $pdf))->assertOk();

        $scan = InvoiceScan::sole();
        $this->assertSame('application/pdf', $scan->mime);
        $this->assertStringEndsWith('.pdf', $scan->path);
        $this->assertSame($pdf, Storage::disk('local')->get($scan->path));

        Http::assertSent(fn (Request $r) => $r['messages'][0]['content'][0]['type'] === 'document'
            && $r['messages'][0]['content'][0]['source']['media_type'] === 'application/pdf');
    }

    public function test_text_file_named_photo_jpg_is_rejected(): void
    {
        $this->scan(UploadedFile::fake()->createWithContent('photo.jpg', 'This is only text, not a photo.'))
            ->assertStatus(422)
            ->assertExactJson(['code' => 'invalid_file', 'message' => 'Please use a JPG, PNG or PDF file.']);

        Http::assertNothingSent();
        $this->assertSame(0, InvoiceScan::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_too_big_and_wrong_type_are_rejected(): void
    {
        $this->scan(UploadedFile::fake()->create('big.jpg', 10241, 'image/jpeg'))
            ->assertStatus(422)
            ->assertJson(['code' => 'invalid_file', 'message' => 'The file is too big. The limit is 10 MB.']);

        $this->scan(UploadedFile::fake()->createWithContent('notes.txt', 'hello'))
            ->assertStatus(422)
            ->assertJson(['code' => 'invalid_file']);

        $this->scan(UploadedFile::fake()->createWithContent('fake.pdf', 'not really a pdf'))
            ->assertStatus(422)
            ->assertJson(['code' => 'invalid_file']);

        Http::assertNothingSent();
    }

    public function test_api_errors_map_to_friendly_codes(): void
    {
        $cases = [
            [401, 503, 'scan_unavailable', 1],
            [403, 503, 'scan_unavailable', 1],
            [404, 503, 'scan_unavailable', 1],
            [429, 429, 'busy', 2],
            [529, 429, 'busy', 2],
            [500, 502, 'failed', 2],
            [400, 502, 'failed', 1],
        ];

        $sent = 0;

        foreach ($cases as [$apiStatus, $status, $code, $calls]) {
            $this->respondWith(['type' => 'error', 'error' => ['type' => 'x', 'message' => 'secret detail']], $apiStatus);

            $response = $this->scan();

            $response->assertStatus($status)->assertJson(['code' => $code]);
            $this->assertStringNotContainsString('secret detail', $response->getContent());

            $sent += $calls;
            Http::assertSentCount($sent); // 429, 529 and 5xx are retried once
        }

        // Failed scans keep the row (status failed) but not the file.
        $this->assertSame(7, InvoiceScan::where('status', InvoiceScan::STATUS_FAILED)->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_timeout_is_retried_once_then_reported(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $this->scan()->assertStatus(504)->assertExactJson([
            'code' => 'timeout',
            'message' => 'The scan took too long. Please try again.',
        ]);

        $this->assertSame('timeout', InvoiceScan::sole()->error_code);
    }

    public function test_bad_api_body_is_failed(): void
    {
        foreach ([
            ['content' => [['type' => 'text', 'text' => 'not json']], 'stop_reason' => 'end_turn'],
            ['content' => [], 'stop_reason' => 'end_turn'],
            $this->apiBody($this->raw(), 'max_tokens'),
            $this->apiBody($this->raw(), 'refusal'),
            'plain text body',
        ] as $body) {
            $this->respondWith($body, 200);

            $this->scan()->assertStatus(502)->assertJson(['code' => 'failed']);
        }
    }

    public function test_not_an_invoice(): void
    {
        $this->fakeApi(['is_invoice' => false]);

        $this->scan()->assertStatus(422)->assertExactJson([
            'code' => 'not_invoice',
            'message' => 'This does not look like an invoice. Try another photo.',
        ]);

        $this->assertSame('not_invoice', InvoiceScan::sole()->error_code);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_empty_key_or_disabled_gives_friendly_message_and_no_crash(): void
    {
        foreach ([['invoice_scan.api_key' => ''], ['invoice_scan.api_key' => null], ['invoice_scan.enabled' => false]] as $config) {
            config(['invoice_scan.api_key' => 'test-key-not-real', 'invoice_scan.enabled' => true]);
            config($config);

            $this->scan()->assertStatus(503)->assertExactJson([
                'code' => 'scan_unavailable',
                'message' => 'Scan is not available now. Please type the form by hand.',
            ]);

            $this->actingAs($this->user)
                ->get(route('branches.sales-revenue.create', $this->branch))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('scanFeature.enabled', false));
        }

        Http::assertNothingSent();
    }

    public function test_create_page_shows_the_scan_feature_when_configured(): void
    {
        $this->actingAs($this->user)
            ->get(route('branches.sales-revenue.create', $this->branch))
            ->assertInertia(fn (Assert $page) => $page
                ->where('scanFeature.enabled', true)
                ->where('scanFeature.max_upload_mb', 10)
                ->where('scan', null));
    }

    public function test_rate_limit_returns_429(): void
    {
        config(['invoice_scan.rate_per_minute' => 2]);
        $this->fakeApi();

        $this->scan()->assertOk();
        $this->scan()->assertOk();
        $this->scan()->assertStatus(429)->assertJson(['code' => 'rate_limited']);

        Http::assertSentCount(2);
    }

    public function test_customer_match_by_tin_and_hint(): void
    {
        $known = Customer::factory()->create(['tin' => '123-456-789-00000']);

        $this->fakeApi(['customer_tin' => self::f('123456789 00000'), 'customer_name' => self::f('Known Buyer')]);
        $this->scan()->assertOk()->assertJson([
            'fields' => ['customer_id' => ['value' => $known->id, 'status' => 'ai', 'note' => 'Matched by TIN.']],
            'customer_hint' => null,
        ]);

        $this->fakeApi(['customer_tin' => self::f('555-555-555'), 'customer_name' => self::f('New Buyer')]);
        $this->scan()->assertOk()->assertJson([
            'fields' => ['customer_id' => ['value' => $this->various->id, 'status' => 'default']],
            'customer_hint' => ['name' => 'New Buyer', 'tin' => '555-555-555'],
        ]);

        // A customer is never created automatically.
        $this->assertSame(2, Customer::count());
    }
}
