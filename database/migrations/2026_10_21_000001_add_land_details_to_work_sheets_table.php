<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_sheets', function (Blueprint $table) {
            $table->text('land_location')->nullable()->after('certificate_details');
            $table->string('land_area', 100)->nullable()->after('land_location');
            $table->string('building_area', 100)->nullable()->after('land_area');
        });
    }

    public function down(): void
    {
        Schema::table('work_sheets', function (Blueprint $table) {
            $table->dropColumn(['land_location', 'land_area', 'building_area']);
        });
    }
};
