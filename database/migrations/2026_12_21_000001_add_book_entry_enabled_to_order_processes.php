<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_processes', function (Blueprint $table) {
            $table->boolean('book_entry_enabled')->default(false)->after('action_snapshot');
        });

        DB::table('order_processes')
            ->whereIn('id', DB::table('notaris_deeds')->whereNotNull('order_process_id')->select('order_process_id'))
            ->update(['book_entry_enabled' => true]);
    }

    public function down(): void
    {
        Schema::table('order_processes', function (Blueprint $table) {
            $table->dropColumn('book_entry_enabled');
        });
    }
};
