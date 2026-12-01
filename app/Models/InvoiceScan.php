<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InvoiceScan extends Model
{
    public const STATUS_PROCESSING = 'processing';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    /**
     * user_id, branch_id and the AI result are set by the server only.
     *
     * @var list<string>
     */
    protected $fillable = [
        'disk',
        'path',
        'original_name',
        'mime',
        'size_bytes',
    ];

    protected function casts(): array
    {
        return [
            'extracted' => 'array',
            'size_bytes' => 'integer',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * The record that uses this scan. withTrashed: a soft-deleted record
     * still owns its photo.
     *
     * @return HasOne<SalesRevenue, $this>
     */
    public function salesRevenue(): HasOne
    {
        return $this->hasOne(SalesRevenue::class)->withTrashed();
    }

    public function isLinked(): bool
    {
        return SalesRevenue::withTrashed()->where('invoice_scan_id', $this->id)->exists();
    }

    /**
     * Scans that no sales revenue record uses (also not a deleted one).
     *
     * @param  Builder<InvoiceScan>  $query
     */
    public function scopeUnlinked(Builder $query): void
    {
        $query->whereNotExists(function ($sub) {
            $sub->selectRaw('1')
                ->from('sales_revenues')
                ->whereColumn('sales_revenues.invoice_scan_id', 'invoice_scans.id');
        });
    }
}
