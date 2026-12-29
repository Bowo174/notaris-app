<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('work_sheets') && ! Schema::hasColumn('work_sheets', 'file_status')) {
            Schema::table('work_sheets', function (Blueprint $table) {
                $table->string('file_status', 50)->default('Drafting')->after('completion_status');
            });
            DB::table('work_sheets')->where('completion_status', 'Lengkap')->update(['file_status' => 'Sudah Ditandatangani']);
        }

        if (Schema::hasTable('notaris_deeds') && ! Schema::hasColumn('notaris_deeds', 'file_status')) {
            Schema::table('notaris_deeds', function (Blueprint $table) {
                $table->string('file_status', 50)->default('Drafting')->after('deed_nature');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notaris_deeds') && Schema::hasColumn('notaris_deeds', 'file_status')) {
            Schema::table('notaris_deeds', fn (Blueprint $table) => $table->dropColumn('file_status'));
        }

        if (Schema::hasTable('work_sheets') && Schema::hasColumn('work_sheets', 'file_status')) {
            Schema::table('work_sheets', fn (Blueprint $table) => $table->dropColumn('file_status'));
        }
    }
};
