<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nucleus_id')->constrained('nuclei')->cascadeOnDelete();
            $table->string('label', 100)->nullable();
            $table->json('times_to_take');
            $table->json('week_days');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['nucleus_id', 'is_active']);
        });

        Schema::create('medication_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained('medications')->cascadeOnDelete();
            $table->decimal('dose_quantity', 8, 2);
            $table->timestamps();

            $table->unique(['schedule_id', 'medication_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_schedules');
        Schema::dropIfExists('schedules');
    }
};
