<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dose_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nucleus_id')->constrained('nuclei')->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained('medications')->cascadeOnDelete();
            $table->timestamp('scheduled_for');
            $table->string('status', 20)->default('pending');
            $table->decimal('consumed_dose', 8, 2)->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('reminder_count')->default(0);
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'medication_id', 'scheduled_for'], 'dose_logs_unique_occurrence');
            $table->index(['nucleus_id', 'scheduled_for', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dose_logs');
    }
};
