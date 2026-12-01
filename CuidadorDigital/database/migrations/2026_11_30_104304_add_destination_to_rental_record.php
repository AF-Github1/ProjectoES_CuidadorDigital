<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_record', function (Blueprint $table) {
            $table->integer('id_location')->nullable();
            $table->foreign('id_location')
                ->references('id_location')
                ->on('location')
                ->nullOnDelete();

            $table->nullableTimestamps();
        });
    }

    public function down(): void
    {
        Schema::table('rental_record', function (Blueprint $table) {
            $table->dropForeign(['id_location']);
        });

        Schema::table('rental_record', function (Blueprint $table) {
            $table->dropColumn(['id_location', 'created_at', 'updated_at']);
        });
    }
};
