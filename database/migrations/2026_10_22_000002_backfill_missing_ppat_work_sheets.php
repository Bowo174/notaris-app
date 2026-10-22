<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('orders')
            ->join('order_services', 'order_services.order_id', '=', 'orders.id')
            ->join('services', 'services.id', '=', 'order_services.service_id')
            ->where('services.service_type', 'PPAT')
            ->select([
                'orders.id as order_id',
                'services.id as service_id',
                'order_services.service_name_snapshot',
            ])
            ->orderBy('orders.id')
            ->orderBy('services.id')
            ->get()
            ->each(function ($service) {
                $exists = DB::table('work_sheets')
                    ->where('order_id', $service->order_id)
                    ->where('service_id', $service->service_id)
                    ->exists();

                if ($exists) {
                    return;
                }

                DB::table('work_sheets')->insert([
                    'order_id' => $service->order_id,
                    'service_id' => $service->service_id,
                    'service_name_snapshot' => $service->service_name_snapshot,
                    'completion_status' => 'Belum lengkap',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

        DB::table('orders')
            ->whereNotNull('other_service')
            ->where('other_service', '<>', '')
            ->orderBy('id')
            ->get(['id', 'other_service'])
            ->each(function ($order) {
                $exists = DB::table('work_sheets')
                    ->where('order_id', $order->id)
                    ->whereNull('service_id')
                    ->exists();

                if ($exists) {
                    return;
                }

                DB::table('work_sheets')->insert([
                    'order_id' => $order->id,
                    'service_id' => null,
                    'service_name_snapshot' => $order->other_service,
                    'completion_status' => 'Belum lengkap',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        // Backfilled worksheets may have been edited after migration, so they are intentionally retained.
    }
};
