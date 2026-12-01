<?php

namespace Tests\Feature\InvoiceScan;

use App\Models\InvoiceScan;
use App\Models\SalesRevenue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ScanCommandsTest extends InvoiceScanTestCase
{
    public function test_prune_deletes_old_unlinked_scans_and_files_only(): void
    {
        $oldUnlinked = $this->makeScan(['created_at' => now()->subDays(8)]);
        $oldLinked = $this->makeScan(['created_at' => now()->subDays(8)]);
        $newUnlinked = $this->makeScan(['created_at' => now()->subDays(2)]);

        $record = SalesRevenue::factory()->for($this->branch)->create(['created_by' => $this->user->id]);
        $record->forceFill(['invoice_scan_id' => $oldLinked->id, 'entry_source' => 'scan'])->save();
        $record->delete(); // soft-deleted records still keep their photo

        $this->artisan('invoice-scan:prune')
            ->expectsOutputToContain('Deleted 1 unlinked scan(s)')
            ->assertSuccessful();

        $this->assertModelMissing($oldUnlinked);
        Storage::disk('local')->assertMissing($oldUnlinked->path);
        $this->assertModelExists($oldLinked);
        Storage::disk('local')->assertExists($oldLinked->path);
        $this->assertModelExists($newUnlinked);
    }

    public function test_try_refuses_to_run_outside_local(): void
    {
        $this->artisan('invoice-scan:try', ['path' => 'whatever.jpg'])
            ->expectsOutputToContain('only when APP_ENV is "local"')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_try_prints_the_result_and_saves_nothing(): void
    {
        $this->app['env'] = 'local';
        $this->fakeApi(['invoice_no' => self::f('SI-555', 'low')]);

        $path = tempnam(sys_get_temp_dir(), 'inv').'.jpg';
        file_put_contents($path, UploadedFile::fake()->image('x.jpg', 2000, 1000)->getContent());

        $this->artisan('invoice-scan:try', ['path' => $path])
            ->expectsOutputToContain('SI-555')
            ->expectsOutputToContain('Fields to check: 1')
            ->expectsOutputToContain('is_invoice: true')
            ->expectsOutputToContain('Tokens: 1234 in, 210 out')
            ->doesntExpectOutputToContain('test-key-not-real')
            ->assertSuccessful();

        @unlink($path);

        $this->assertSame(0, InvoiceScan::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertSentCount(1);
    }

    public function test_try_prints_the_reason_of_an_api_error(): void
    {
        $this->app['env'] = 'local';
        $this->respondWith(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'output_config: bad value']], 400);

        $path = tempnam(sys_get_temp_dir(), 'inv').'.jpg';
        file_put_contents($path, UploadedFile::fake()->image('x.jpg', 100, 100)->getContent());

        $this->artisan('invoice-scan:try', ['path' => $path])
            ->expectsOutputToContain('failed: The scan did not work')
            ->expectsOutputToContain('Reason: HTTP 400 invalid_request_error: output_config: bad value')
            ->assertFailed();

        @unlink($path);
    }

    public function test_api_error_detail_is_not_in_the_json_response(): void
    {
        $this->respondWith(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'internal detail']], 400);

        $response = $this->scan();

        $response->assertStatus(502);
        $this->assertStringNotContainsString('internal detail', $response->getContent());
        $this->assertStringNotContainsString('invalid_request_error', $response->getContent());
    }
}
