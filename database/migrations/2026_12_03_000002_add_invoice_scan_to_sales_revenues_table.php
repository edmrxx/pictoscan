<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_revenues', function (Blueprint $table) {
            $table->foreignId('invoice_scan_id')->nullable()->after('customer_id')
                ->unique()->constrained('invoice_scans')->nullOnDelete();
            $table->string('entry_source', 10)->default('manual')->after('invoice_scan_id');
        });
    }

    public function down(): void
    {
        Schema::table('sales_revenues', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_scan_id');
            $table->dropColumn('entry_source');
        });
    }
};
