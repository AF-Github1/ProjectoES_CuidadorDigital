<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_id')->constrained('medications')->cascadeOnDelete();
            $table->string('label', 80)->nullable();
            $table->string('package_type', 45)->default('caixa');
            $table->decimal('initial_quantity', 10, 2);
            $table->decimal('remaining_quantity', 10, 2);
            $table->string('status', 32)->default('sealed');
            $table->date('expiry_date')->nullable();
            $table->date('opened_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['medication_id', 'status']);
            $table->index(['medication_id', 'expiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_packages');
    }
};
