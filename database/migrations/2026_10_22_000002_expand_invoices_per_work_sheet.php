<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('work_sheet_id')->nullable()->unique()->after('order_id')->constrained('work_sheets')->nullOnDelete();
            $table->string('seller_name')->nullable();
            $table->string('buyer_name')->nullable();
            $table->string('transaction_name')->nullable();
            $table->string('certificate_number')->nullable();
            $table->unsignedBigInteger('land_area')->default(0);
            $table->unsignedBigInteger('building_area')->default(0);
            $table->unsignedBigInteger('land_njop_rate')->default(0);
            $table->unsignedBigInteger('building_njop_rate')->default(0);
            $table->unsignedBigInteger('transaction_value')->default(0);
        });

        DB::statement('UPDATE invoices i JOIN (SELECT order_id, MIN(id) AS work_sheet_id FROM work_sheets GROUP BY order_id HAVING COUNT(*) = 1) w ON w.order_id = i.order_id SET i.work_sheet_id = w.work_sheet_id');

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('description');
            $table->unsignedBigInteger('price')->default(0);
            $table->decimal('rate', 7, 4)->nullable();
            $table->unsignedBigInteger('amount')->default(0);
            $table->enum('payer', ['penjual', 'pembeli', 'lainnya'])->default('lainnya');
            $table->timestamps();
            $table->index(['invoice_id', 'position']);
        });

        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->date('payment_date');
            $table->unsignedBigInteger('amount');
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['invoice_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoice_items');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_sheet_id');
            $table->dropColumn(['seller_name', 'buyer_name', 'transaction_name', 'certificate_number', 'land_area', 'building_area', 'land_njop_rate', 'building_njop_rate', 'transaction_value']);
        });
    }
};
