<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nucleus_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nucleus_id')->unique()->constrained('nuclei')->cascadeOnDelete();
            $table->unsignedSmallInteger('notification_interval_minutes')->default(10);
            $table->unsignedTinyInteger('notification_retries')->default(3);
            $table->unsignedSmallInteger('device_timeout_minutes')->default(30);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nucleus_configs');
    }
};
