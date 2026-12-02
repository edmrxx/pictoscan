<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessAccount extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'client_name',
        'business_name',
        'logo_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Disk that keeps the logo files. Private: the app serves them after sign-in. */
    public const LOGO_DISK = 'local';

    /** URL of the logo, or null. The "v" value makes the browser load a changed logo again. */
    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return route('business-accounts.logo', [$this, 'v' => $this->updated_at?->timestamp]);
    }

    /** @return HasMany<Branch, $this> */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}
