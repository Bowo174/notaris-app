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
            $table->foreignId('order_process_id')->nullable()->after('order_id')
                ->constrained('order_processes')->nullOnDelete();
            $table->unique('order_process_id');
            $table->unsignedInteger('transaction_multiplier')->default(1)->after('transaction_value');
        });

        DB::statement('UPDATE invoices i JOIN work_sheets w ON w.id = i.work_sheet_id SET i.order_process_id = w.order_process_id WHERE i.work_sheet_id IS NOT NULL AND w.order_process_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['order_process_id']);
            $table->dropConstrainedForeignId('order_process_id');
            $table->dropColumn('transaction_multiplier');
        });
    }
};
