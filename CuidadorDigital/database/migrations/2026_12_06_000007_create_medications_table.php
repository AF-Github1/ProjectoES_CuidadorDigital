<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nucleus_id')->constrained('nuclei')->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('dosage_quantity', 8, 2);
            $table->string('unit_type', 45);
            $table->decimal('total_quantity', 10, 2);
            $table->decimal('min_quantity', 10, 2);
            $table->string('status', 30)->default('normal');
            $table->date('expiry_date')->nullable();
            $table->date('added_date');
            $table->date('opened_at')->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->index(['nucleus_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medications');
    }
};
