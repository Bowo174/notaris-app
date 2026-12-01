<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('billing_order_id')->nullable()->after('order_id')
                ->constrained('orders')->nullOnDelete();
            $table->unique('billing_order_id');
        });

        DB::statement('UPDATE invoices i JOIN (SELECT order_id FROM invoices GROUP BY order_id HAVING COUNT(*) = 1) one_invoice ON one_invoice.order_id = i.order_id SET i.billing_order_id = i.order_id');
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['billing_order_id']);
            $table->dropConstrainedForeignId('billing_order_id');
        });
    }
};
