<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment', function (Blueprint $table) {
            $table->integer('id_payment')->autoIncrement();
            $table->integer('id_record');
            $table->integer('id_order')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('method')->default('card');
            $table->string('card_holder');
            $table->char('card_last4', 4);
            $table->dateTime('paid_at');
            $table->nullableTimestamps();

            $table->foreign('id_record')
                ->references('id_record')
                ->on('rental_record')
                ->cascadeOnDelete();

            $table->foreign('id_order')
                ->references('id')
                ->on('order')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment');
    }
};
