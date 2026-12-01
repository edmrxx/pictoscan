<?php

namespace Tests\Feature\InvoiceScan;

use App\Models\Branch;
use App\Models\InvoiceScan;
use App\Models\SalesRevenue;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class ScanRecordTest extends InvoiceScanTestCase
{
    private function payload(array $overrides = []): array
    {
        return [
            'customer_id' => $this->various->id,
            'entry_date' => '2026-12-01',
            'order_status' => 'Completed',
            'payment_method' => 'Cash',
            'description' => 'Meals',
            'invoice_no' => 'SI-7001',
            'gross_amount' => '2,240.00',
            'discount' => '240.00',
            'vat_rate' => 12,
            ...$overrides,
        ];
    }

    private function store(array $payload, ?User $as = null, ?Branch $branch = null)
    {
        return $this->actingAs($as ?? $this->user)->post(
            route('branches.sales-revenue.store', $branch ?? $this->branch),
            $payload,
        );
    }

    public function test_store_with_scan_links_it_and_recalculates_vat(): void
    {
        $scan = $this->makeScan();

        $this->store($this->payload(['invoice_scan_id' => $scan->id, 'total_vat' => '1.00']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('branches.sales-revenue.index', $this->branch));

        $record = SalesRevenue::sole();
        $this->assertSame($scan->id, $record->invoice_scan_id);
        $this->assertSame('scan', $record->entry_source);
        $this->assertSame('214.29', $record->total_vat);
        $this->assertSame('1785.71', $record->net_of_vat);
        $this->assertTrue($scan->fresh()->isLinked());
    }

    public function test_store_without_scan_is_manual(): void
    {
        $this->store($this->payload())->assertSessionHasNoErrors();

        $this->assertSame('manual', SalesRevenue::sole()->entry_source);
        $this->assertNull(SalesRevenue::sole()->invoice_scan_id);
    }

    public function test_store_rejects_a_scan_that_cannot_be_used(): void
    {
        $other = User::factory()->create();
        $otherBranch = Branch::factory()->create();

        $bad = [
            'another user' => $this->makeScan(['user_id' => $other->id]),
            'another branch' => $this->makeScan(['branch_id' => $otherBranch->id]),
            'not done' => $this->makeScan(['status' => InvoiceScan::STATUS_FAILED]),
            'processing' => $this->makeScan(['status' => InvoiceScan::STATUS_PROCESSING]),
        ];

        foreach ($bad as $label => $scan) {
            $this->store($this->payload(['invoice_scan_id' => $scan->id, 'invoice_no' => 'X-'.$scan->id]))
                ->assertSessionHasErrors(['invoice_scan_id' => 'This invoice photo cannot be used. Please scan the invoice again.']);
        }

        $this->store($this->payload(['invoice_scan_id' => 999999]))->assertSessionHasErrors('invoice_scan_id');

        // Already linked
        $linked = $this->makeScan();
        $this->store($this->payload(['invoice_scan_id' => $linked->id, 'invoice_no' => 'A']))->assertSessionHasNoErrors();
        $this->store($this->payload(['invoice_scan_id' => $linked->id, 'invoice_no' => 'B']))->assertSessionHasErrors('invoice_scan_id');

        $this->assertSame(1, SalesRevenue::count());
    }

    public function test_update_does_not_change_the_scan_link(): void
    {
        $scan = $this->makeScan();
        $this->store($this->payload(['invoice_scan_id' => $scan->id]))->assertSessionHasNoErrors();
        $record = SalesRevenue::sole();
        $other = $this->makeScan();

        $this->actingAs($this->user)
            ->put(route('branches.sales-revenue.update', [$this->branch, $record]), $this->payload(['invoice_scan_id' => $other->id, 'gross_amount' => '1120', 'discount' => '0']))
            ->assertSessionHasNoErrors();

        $record->refresh();
        $this->assertSame($scan->id, $record->invoice_scan_id);
        $this->assertSame('120.00', $record->total_vat);
    }

    public function test_view_and_edit_pages_show_the_photo(): void
    {
        $scan = $this->makeScan();
        $this->store($this->payload(['invoice_scan_id' => $scan->id]));
        $record = SalesRevenue::sole();

        $this->actingAs($this->user)
            ->get(route('branches.sales-revenue.show', [$this->branch, $record]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('scan.image_url', route('invoice-scans.image', $scan))
                ->where('record.entry_source', 'scan'));

        $this->actingAs($this->user)
            ->get(route('branches.sales-revenue.edit', [$this->branch, $record]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('scan.image_url', route('invoice-scans.image', $scan))
                ->where('scanFeature.enabled', false));
    }

    public function test_image_route_access_rules(): void
    {
        $scan = $this->makeScan();
        $other = User::factory()->create();

        $this->actingAs($this->user)->get(route('invoice-scans.image', $scan))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($other)->get(route('invoice-scans.image', $scan))->assertNotFound();

        // Linked to a record: any signed-in user can see it.
        $this->store($this->payload(['invoice_scan_id' => $scan->id]));
        $this->actingAs($other)->get(route('invoice-scans.image', $scan))->assertOk();
    }

    public function test_destroy_rules(): void
    {
        $other = User::factory()->create();

        // Owner, unlinked: deleted with the file.
        $mine = $this->makeScan();
        $this->actingAs($this->user)->deleteJson(route('invoice-scans.destroy', $mine))->assertNoContent();
        $this->assertModelMissing($mine);
        Storage::disk('local')->assertMissing($mine->path);

        // Another user's scan: not found, kept.
        $theirs = $this->makeScan(['user_id' => $other->id]);
        $this->actingAs($this->user)->deleteJson(route('invoice-scans.destroy', $theirs))->assertNotFound();
        $this->assertModelExists($theirs);

        // Linked: kept, also after the record is soft-deleted.
        $linked = $this->makeScan();
        $this->store($this->payload(['invoice_scan_id' => $linked->id]));
        SalesRevenue::sole()->delete();
        $this->actingAs($this->user)->deleteJson(route('invoice-scans.destroy', $linked))->assertStatus(409);
        $this->assertModelExists($linked);
        Storage::disk('local')->assertExists($linked->path);
    }
}
