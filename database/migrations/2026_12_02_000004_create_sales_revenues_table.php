<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_revenues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('entry_date');
            $table->string('order_status');
            $table->string('payment_method');
            $table->string('description', 255);
            $table->string('invoice_no', 50);
            $table->decimal('gross_amount', 15, 2);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('amount_after_discount', 15, 2);
            $table->decimal('vat_rate', 5, 2);
            $table->string('vat_type');
            $table->decimal('total_vat', 15, 2);
            $table->decimal('net_of_vat', 15, 2);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'entry_date']);
            $table->index(['branch_id', 'invoice_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_revenues');
    }
};
