<?php

namespace Tests\Feature\InvoiceScan;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\InvoiceScan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Every test uses a FAKE Claude API. Real HTTP requests are blocked.
 */
abstract class InvoiceScanTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Branch $branch;

    protected Customer $various;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Sleep::fake();
        Storage::fake('local');

        config([
            'invoice_scan.enabled' => true,
            'invoice_scan.api_key' => 'test-key-not-real',
            'invoice_scan.model' => 'claude-test-model',
            'invoice_scan.disk' => 'local',
        ]);

        $this->user = User::factory()->create();
        $this->branch = Branch::factory()->create();
        $this->various = Customer::factory()->system()->create(['name' => 'Various Customers', 'tin' => '000-000-000-00000']);
    }

    protected static function f(mixed $value, string $confidence = 'high'): array
    {
        return ['value' => $value, 'confidence' => $confidence];
    }

    /**
     * A clean AI answer for gross 2240, discount 240.
     */
    protected function raw(array $overrides = []): array
    {
        return array_replace([
            'is_invoice' => true,
            'invoice_no' => self::f('SI-9001'),
            'invoice_date' => self::f(now('Asia/Manila')->subDay()->toDateString()),
            'description' => self::f('Dine-in meals'),
            'payment_method' => self::f('GCash'),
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

    /**
     * A Messages API answer with the JSON in a text block.
     */
    protected function apiBody(array $raw, string $stopReason = 'end_turn'): array
    {
        return [
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-test-model',
            'content' => [['type' => 'text', 'text' => json_encode($raw)]],
            'stop_reason' => $stopReason,
            'usage' => ['input_tokens' => 1234, 'output_tokens' => 210],
        ];
    }

    /** @var array{0: mixed, 1: int} */
    private array $apiResponse = [null, 200];

    private bool $apiFaked = false;

    /**
     * Set the next fake API answer. Http::fake() keeps the FIRST stub, so the
     * stub is registered once and reads the current answer from here.
     */
    protected function respondWith(mixed $body, int $status = 200): void
    {
        $this->apiResponse = [$body, $status];

        if (! $this->apiFaked) {
            Http::fake(['api.anthropic.com/*' => fn () => Http::response(...$this->apiResponse)]);
            $this->apiFaked = true;
        }
    }

    protected function fakeApi(array $raw = []): void
    {
        $this->respondWith($this->apiBody($this->raw($raw)));
    }

    protected function photo(int $width = 3000, int $height = 2000): UploadedFile
    {
        return UploadedFile::fake()->image('My Invoice.jpg', $width, $height);
    }

    protected function scan(?UploadedFile $file = null, ?User $as = null, ?Branch $branch = null): TestResponse
    {
        return $this->actingAs($as ?? $this->user)->post(
            route('branches.sales-revenue.scan', $branch ?? $this->branch),
            ['invoice' => $file ?? $this->photo()],
            ['Accept' => 'application/json'],
        );
    }

    /**
     * A saved scan with a file on the fake disk.
     */
    protected function makeScan(array $attributes = []): InvoiceScan
    {
        $path = 'invoice-scans/2026/12/'.Str::lower((string) Str::ulid()).'.jpg';
        Storage::disk('local')->put($path, UploadedFile::fake()->image('x.jpg', 20, 20)->getContent());

        $scan = new InvoiceScan([
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'x.jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 100,
        ]);
        $scan->forceFill([
            'user_id' => $this->user->id,
            'branch_id' => $this->branch->id,
            'status' => InvoiceScan::STATUS_DONE,
            ...$attributes,
        ])->save();

        return $scan;
    }
}
