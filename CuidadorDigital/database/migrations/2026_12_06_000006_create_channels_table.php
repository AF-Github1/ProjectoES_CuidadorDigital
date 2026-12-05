<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nucleus_id')->constrained('nuclei')->cascadeOnDelete();
            $table->string('channel_type', 30);
            $table->string('label', 80)->nullable();
            $table->string('address', 255);
            $table->boolean('is_active')->default(true);
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['nucleus_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channels');
    }
};
