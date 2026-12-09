<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('services')->where('service_type', 'Notaris')->where('name', 'PERUSAHAAN PERORANGAN')->exists()) {
            return;
        }

        do {
            $code = 'NOTARIS-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        } while (DB::table('services')->where('code', $code)->exists());

        DB::table('services')->insert([
            'code' => $code,
            'service_type' => 'Notaris',
            'name' => 'PERUSAHAAN PERORANGAN',
            'base_price' => 0,
            'estimated_duration' => null,
            'estimate_unit' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $service = DB::table('services')->where('service_type', 'Notaris')->where('name', 'PERUSAHAAN PERORANGAN')->first();
        if (! $service) return;

        $inUse = DB::table('orders')->where('service_id', $service->id)->exists()
            || DB::table('order_services')->where('service_id', $service->id)->exists()
            || DB::table('order_processes')->where('service_id', $service->id)->exists();
        if (! $inUse) DB::table('services')->where('id', $service->id)->delete();
    }
};
