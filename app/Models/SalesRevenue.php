<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesRevenue extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Only the fields that the user types. The computed VAT values,
     * branch_id, invoice_scan_id, entry_source, created_by and updated_by
     * are set by the server.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'entry_date',
        'order_status',
        'payment_method',
        'description',
        'invoice_no',
        'gross_amount',
        'discount',
        'vat_rate',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date:Y-m-d',
            'gross_amount' => 'decimal:2',
            'discount' => 'decimal:2',
            'amount_after_discount' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'total_vat' => 'decimal:2',
            'net_of_vat' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<InvoiceScan, $this> */
    public function scan(): BelongsTo
    {
        return $this->belongsTo(InvoiceScan::class, 'invoice_scan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
