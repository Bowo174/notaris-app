<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_sheets', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
            $table->dropUnique(['order_id']);
            $table->foreignId('service_id')->nullable()->after('order_id')->constrained()->restrictOnDelete();
            $table->string('service_name_snapshot')->nullable()->after('service_id');
            $table->date('bphtb_date')->nullable()->after('bphtb_amount');
            $table->date('pph_date')->nullable()->after('pph_amount');
            $table->unique(['order_id', 'service_id']);
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->string('code', 32)->nullable()->change();
        });

        DB::table('work_sheets')->orderBy('id')->get()->each(function ($sheet) {
            $order = DB::table('orders')->where('id', $sheet->order_id)->first();
            $services = DB::table('order_services')
                ->join('services', 'services.id', '=', 'order_services.service_id')
                ->where('order_services.order_id', $sheet->order_id)
                ->orderBy('order_services.id')
                ->get([
                    'services.id',
                    'order_services.service_name_snapshot',
                ]);

            if ($services->isEmpty() && $order?->service_id) {
                $services = collect([DB::table('services')
                    ->where('id', $order->service_id)
                    ->first(['id', 'name'])]);
                $services = $services->filter()->map(fn ($service) => (object) [
                    'id' => $service->id,
                    'service_name_snapshot' => $service->name,
                ]);
            }

            if ($services->isEmpty()) {
                DB::table('work_sheets')->where('id', $sheet->id)->update([
                    'service_id' => null,
                    'service_name_snapshot' => $order?->other_service ?: $order?->service_name_snapshot,
                    'code' => null,
                ]);

                return;
            }

            $primary = $services->first();
            DB::table('work_sheets')->where('id', $sheet->id)->update([
                'service_id' => $primary->id,
                'service_name_snapshot' => $primary->service_name_snapshot,
                'code' => null,
            ]);

            foreach ($services->skip(1) as $service) {
                DB::table('work_sheets')->insert([
                    'order_id' => $sheet->order_id,
                    'service_id' => $service->id,
                    'service_name_snapshot' => $service->service_name_snapshot,
                    'code' => null,
                    'completion_status' => 'Belum lengkap',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        if (DB::table('work_sheets')->select('order_id')->groupBy('order_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new \RuntimeException('Tidak dapat mengembalikan relasi satu lembar kerja per pemesanan karena ada lembar kerja per-jenis akta.');
        }
        if (DB::table('work_sheets')->whereNull('code')->exists()) {
            throw new \RuntimeException('Tidak dapat mengembalikan kolom kode wajib selama masih ada lembar kerja tanpa kode.');
        }

        Schema::table('work_sheets', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
            $table->dropUnique(['order_id', 'service_id']);
            $table->dropForeign(['service_id']);
            $table->dropColumn(['service_id', 'service_name_snapshot', 'bphtb_date', 'pph_date']);
            $table->unique('order_id');
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->string('code', 32)->nullable(false)->change();
        });
    }
};
