<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_technician', function (Blueprint $table) {
            $table->integer('id_order');
            $table->integer('id_technician');

            $table->foreign('id_order')
                ->references('id')
                ->on('order')
                ->cascadeOnDelete();

            $table->foreign('id_technician')
                ->references('id_technician')
                ->on('technician')
                ->cascadeOnDelete();

            $table->unique(['id_order', 'id_technician']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_technician');
    }
};
