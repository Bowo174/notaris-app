<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_number', 40)->unique();
            $table->date('invoice_date');
            $table->unsignedBigInteger('service_fee')->default(0);
            $table->unsignedBigInteger('pph_base')->default(0);
            $table->decimal('pph_rate', 7, 4)->default(0);
            $table->unsignedBigInteger('pph_amount')->default(0);
            $table->unsignedBigInteger('bphtb_base')->default(0);
            $table->decimal('bphtb_rate', 7, 4)->default(0);
            $table->unsignedBigInteger('bphtb_amount')->default(0);
            $table->unsignedBigInteger('other_costs')->default(0);
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'invoice_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
