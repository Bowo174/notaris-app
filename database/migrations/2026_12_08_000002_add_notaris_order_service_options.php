<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['USAHA DAGANG', 'LAINNYA'] as $name) {
            if (DB::table('services')->where('service_type', 'Notaris')->where('name', $name)->exists()) {
                continue;
            }

            do {
                $code = 'NOTARIS-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
            } while (DB::table('services')->where('code', $code)->exists());

            DB::table('services')->insert([
                'code' => $code,
                'service_type' => 'Notaris',
                'name' => $name,
                'base_price' => 0,
                'estimated_duration' => null,
                'estimate_unit' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $serviceIds = DB::table('services')->where('service_type', 'Notaris')
            ->whereIn('name', ['USAHA DAGANG', 'LAINNYA'])->pluck('id');
        if ($serviceIds->isEmpty()) return;

        $inUse = DB::table('orders')->whereIn('service_id', $serviceIds)->exists()
            || DB::table('order_services')->whereIn('service_id', $serviceIds)->exists()
            || DB::table('order_processes')->whereIn('service_id', $serviceIds)->exists();
        if (! $inUse) DB::table('services')->whereIn('id', $serviceIds)->delete();
    }
};
