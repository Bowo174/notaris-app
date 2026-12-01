<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('process_type', 20)->default('Akta');
            $table->foreignId('service_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name_snapshot');
            $table->string('code_snapshot', 50)->nullable();
            $table->timestamps();
            $table->index(['order_id', 'process_type']);
        });

        $orders = DB::table('orders')->orderBy('id')->get([
            'id', 'service_id', 'service_name_snapshot', 'service_code_snapshot', 'other_service', 'process_type',
        ]);

        foreach ($orders as $order) {
            $services = DB::table('order_services')
                ->join('services', 'services.id', '=', 'order_services.service_id')
                ->where('order_services.order_id', $order->id)
                ->get([
                    'services.id as service_id',
                    'services.name',
                    'services.code',
                    'order_services.service_name_snapshot',
                    'order_services.service_code_snapshot',
                ]);

            if ($services->isEmpty() && $order->service_id) {
                $service = DB::table('services')->where('id', $order->service_id)->first(['id', 'name', 'code']);
                if ($service) {
                    $services = collect([(object) [
                        'service_id' => $service->id,
                        'name' => $service->name,
                        'code' => $service->code,
                        'service_name_snapshot' => $order->service_name_snapshot ?: $service->name,
                        'service_code_snapshot' => $order->service_code_snapshot ?: $service->code,
                    ]]);
                }
            }

            foreach ($services as $service) {
                DB::table('order_processes')->insert([
                    'order_id' => $order->id,
                    'process_type' => 'Akta',
                    'service_id' => $service->service_id,
                    'name_snapshot' => $service->service_name_snapshot ?: $service->name,
                    'code_snapshot' => $service->service_code_snapshot ?: $service->code,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (filled($order->other_service) && ! $services->contains(fn ($service) => ($service->service_name_snapshot ?: $service->name) === $order->other_service
            )) {
                DB::table('order_processes')->insert([
                    'order_id' => $order->id,
                    'process_type' => $order->process_type === 'Non-Akta' ? 'Non-Akta' : 'Akta',
                    'service_id' => null,
                    'name_snapshot' => $order->other_service,
                    'code_snapshot' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('work_sheets', function (Blueprint $table) {
            $table->foreignId('order_process_id')->nullable()->after('order_id')
                ->constrained('order_processes')->nullOnDelete();
            $table->unique('order_process_id');
        });

        $linkedProcessIds = [];
        foreach (DB::table('work_sheets')->orderBy('id')->get() as $sheet) {
            $processQuery = DB::table('order_processes')->where('order_id', $sheet->order_id);
            if ($sheet->service_id !== null) {
                $processQuery->where('service_id', $sheet->service_id);
            } else {
                $processQuery->whereNull('service_id')->where('name_snapshot', $sheet->service_name_snapshot);
            }
            $process = $processQuery->first();
            if ($process && in_array((int) $process->id, $linkedProcessIds, true)) {
                $process = null;
            }

            if (! $process) {
                $processId = DB::table('order_processes')->insertGetId([
                    'order_id' => $sheet->order_id,
                    'process_type' => 'Akta',
                    'service_id' => $sheet->service_id,
                    'name_snapshot' => $sheet->service_name_snapshot
                        ?: DB::table('orders')->where('id', $sheet->order_id)->value('other_service')
                        ?: 'Layanan PPAT',
                    'code_snapshot' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $processId = $process->id;
            }

            DB::table('work_sheets')->where('id', $sheet->id)->update(['order_process_id' => $processId]);
            $linkedProcessIds[] = (int) $processId;
        }
    }

    public function down(): void
    {
        Schema::table('work_sheets', function (Blueprint $table) {
            $table->dropUnique(['order_process_id']);
            $table->dropConstrainedForeignId('order_process_id');
        });

        Schema::dropIfExists('order_processes');
    }
};
