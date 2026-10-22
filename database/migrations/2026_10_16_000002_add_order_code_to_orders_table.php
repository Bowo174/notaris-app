<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_code', 32)->nullable()->after('id');
        });

        DB::table('orders')->orderBy('id')->get(['id', 'created_at'])->each(function ($order) {
            $date = $order->created_at
                ? Carbon::parse($order->created_at)->format('dmY')
                : now()->format('dmY');

            DB::table('orders')->where('id', $order->id)->update([
                'order_code' => sprintf('PHB-%s-%05d', $date, $order->id),
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unique('order_code');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['order_code']);
            $table->dropColumn('order_code');
        });
    }
};
