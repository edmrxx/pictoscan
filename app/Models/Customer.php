<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Customer extends Model
{
    use HasFactory;

    /**
     * is_system is not mass assignable. Set it explicitly.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'tin',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /**
     * A system customer (for example "Various Customers") cannot be
     * renamed or deleted.
     */
    protected static function booted(): void
    {
        static::updating(function (Customer $customer) {
            if ($customer->getOriginal('is_system') && $customer->isDirty('name')) {
                throw new LogicException('A system customer cannot be renamed.');
            }
        });

        static::deleting(function (Customer $customer) {
            if ($customer->is_system) {
                throw new LogicException('A system customer cannot be deleted.');
            }
        });
    }

    /** @return HasMany<SalesRevenue, $this> */
    public function salesRevenues(): HasMany
    {
        return $this->hasMany(SalesRevenue::class);
    }

    /**
     * The shape that Vue receives (select options and the modal result).
     *
     * @return array{id: int, name: string, tin: ?string, address: ?string}
     */
    public function toOption(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'tin' => $this->tin,
            'address' => $this->address,
        ];
    }
}
