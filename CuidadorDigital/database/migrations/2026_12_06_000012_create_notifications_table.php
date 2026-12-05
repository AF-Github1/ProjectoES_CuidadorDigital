<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nucleus_id')->constrained('nuclei')->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('schedules')->nullOnDelete();
            $table->foreignId('dose_log_id')->nullable()->constrained('dose_logs')->nullOnDelete();
            $table->foreignId('metric_config_id')->nullable()->constrained('metric_configs')->nullOnDelete();
            $table->string('event_type', 45);
            $table->string('severity', 20)->default('info');
            $table->timestamp('occurred_at');
            $table->string('message', 255);
            $table->string('status', 30)->default('unread');
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('external_delivery_failed')->default(false);
            $table->timestamps();

            $table->index(['nucleus_id', 'status', 'occurred_at']);
            $table->index(['nucleus_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
