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

    /**
     * Folder of the logo files, inside public/. The files are in git, so a
     * new deploy brings the new logos. logo_path keeps only the file name.
     */
    public const LOGO_DIR = 'images/logos';

    /**
     * URL of the logo, or null when there is no logo file.
     * The "v" value changes when the file changes, so the browser loads a
     * changed logo again (the server tells browsers to keep images 1 year).
     */
    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        // Only a file name. Never a path from the database.
        $file = basename($this->logo_path);
        $path = public_path(self::LOGO_DIR.'/'.$file);

        if (! is_file($path)) {
            return null;
        }

        return asset(self::LOGO_DIR.'/'.rawurlencode($file)).'?v='.substr((string) hash_file('xxh3', $path), 0, 10);
    }

    /** @return HasMany<Branch, $this> */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}
