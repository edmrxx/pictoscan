<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<BusinessAccount, $this> */
    public function businessAccount(): BelongsTo
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    /** @return HasMany<SalesRevenue, $this> */
    public function salesRevenues(): HasMany
    {
        return $this->hasMany(SalesRevenue::class);
    }

    /**
     * Data for breadcrumbs and read-only form fields.
     *
     * @return array<string, mixed>
     */
    public function toContext(): array
    {
        $account = $this->businessAccount;

        return [
            'id' => $this->id,
            'address' => $this->address,
            'business_account' => [
                'id' => $account->id,
                'client_name' => $account->client_name,
                'business_name' => $account->business_name,
            ],
        ];
    }
}
