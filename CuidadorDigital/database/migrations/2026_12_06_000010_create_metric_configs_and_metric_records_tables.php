<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metric_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nucleus_id')->constrained('nuclei')->cascadeOnDelete();
            $table->string('metric_type', 60);
            $table->string('webhook_source', 255)->nullable();
            $table->string('unit', 45);
            $table->decimal('min_limit', 10, 2);
            $table->decimal('max_limit', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['nucleus_id', 'metric_type']);
        });

        Schema::create('metric_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nucleus_id')->constrained('nuclei')->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('metric_config_id')->constrained('metric_configs')->cascadeOnDelete();
            $table->decimal('value', 10, 2);
            $table->string('unit', 45);
            $table->boolean('is_irregular')->default(false);
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['nucleus_id', 'metric_config_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metric_records');
        Schema::dropIfExists('metric_configs');
    }
};
