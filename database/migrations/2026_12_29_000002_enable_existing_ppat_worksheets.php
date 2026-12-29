<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('order_processes')
            ->whereIn('id', DB::table('work_sheets')->whereNotNull('order_process_id')->select('order_process_id'))
            ->update(['book_entry_enabled' => true]);
    }

    public function down(): void
    {
        DB::table('order_processes')
            ->whereIn('id', DB::table('work_sheets')->whereNotNull('order_process_id')->select('order_process_id'))
            ->update(['book_entry_enabled' => false]);
    }
};
