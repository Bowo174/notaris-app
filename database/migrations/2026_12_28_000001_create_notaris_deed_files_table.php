<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notaris_deed_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notaris_deed_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('original_name');
            $table->string('path')->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notaris_deed_files');
    }
};
