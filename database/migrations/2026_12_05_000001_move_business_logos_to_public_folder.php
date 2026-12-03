<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The logos moved from the private disk (storage/app/private/business-logos)
 * to public/images/logos, which is in git. logo_path now keeps only the
 * file name: "business-logos/kfc.png" becomes "kfc.png".
 */
return new class extends Migration
{
    private const OLD_PREFIX = 'business-logos/';

    public function up(): void
    {
        DB::table('business_accounts')
            ->where('logo_path', 'like', self::OLD_PREFIX.'%')
            ->orderBy('id')
            ->each(function (object $row) {
                DB::table('business_accounts')
                    ->where('id', $row->id)
                    ->update(['logo_path' => basename($row->logo_path)]);
            });
    }

    public function down(): void
    {
        DB::table('business_accounts')
            ->whereNotNull('logo_path')
            ->where('logo_path', 'not like', '%/%')
            ->orderBy('id')
            ->each(function (object $row) {
                DB::table('business_accounts')
                    ->where('id', $row->id)
                    ->update(['logo_path' => self::OLD_PREFIX.$row->logo_path]);
            });
    }
};
