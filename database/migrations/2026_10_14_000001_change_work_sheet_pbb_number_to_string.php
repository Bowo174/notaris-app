<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_sheets', function (Blueprint $table) {
            $table->string('pbb_amount', 100)->nullable()->change();
            $table->json('parties')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('work_sheets', function (Blueprint $table) {
            $table->dropColumn('parties');
            $table->unsignedBigInteger('pbb_amount')->nullable()->change();
        });
    }
};
