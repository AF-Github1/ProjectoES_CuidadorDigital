<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nuclei', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('patient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('super_admin_id')->constrained('users')->restrictOnDelete();
            $table->string('device_api_token', 64)->unique();
            $table->string('device_status', 20)->default('unknown');
            $table->timestamp('last_device_heartbeat_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nuclei');
    }
};
