<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notaris_appearers')) Schema::create('notaris_appearers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('occupation')->nullable();
            $table->text('address')->nullable();
            $table->string('nik', 16)->nullable()->index();
            $table->timestamps();
        });

        if (! Schema::hasTable('notaris_deeds')) Schema::create('notaris_deeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_process_id')->nullable()->constrained()->nullOnDelete()->unique();
            $table->date('deed_date');
            $table->string('deed_nature');
            $table->string('description')->nullable();
            $table->unsignedInteger('annual_number');
            $table->unsignedInteger('monthly_number');
            $table->timestamps();
            $table->index(['deed_date', 'monthly_number']);
            $table->index(['deed_date', 'annual_number']);
        });

        if (! Schema::hasTable('notaris_deed_appearers')) Schema::create('notaris_deed_appearers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notaris_deed_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notaris_appearer_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('position');
            $table->timestamps();
            $table->unique(['notaris_deed_id', 'position'], 'nda_deed_position_uq');
        });
        if (! Schema::hasIndex('notaris_deed_appearers', 'nda_appearer_uq')) {
            Schema::table('notaris_deed_appearers', fn (Blueprint $table) => $table->unique(['notaris_deed_id', 'notaris_appearer_id'], 'nda_appearer_uq'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notaris_deed_appearers');
        Schema::dropIfExists('notaris_deeds');
        Schema::dropIfExists('notaris_appearers');
    }
};
