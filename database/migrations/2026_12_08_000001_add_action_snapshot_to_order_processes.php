<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_processes', function (Blueprint $table) {
            $table->string('action_snapshot')->nullable()->after('name_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('order_processes', function (Blueprint $table) {
            $table->dropColumn('action_snapshot');
        });
    }
};
