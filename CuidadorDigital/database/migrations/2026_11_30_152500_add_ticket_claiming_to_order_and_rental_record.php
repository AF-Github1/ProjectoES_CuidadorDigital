<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order', function (Blueprint $table) {
            $table->integer('claimed_by_admin_id')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->foreign('claimed_by_admin_id')
                ->references('id_admin')
                ->on('admin')
                ->nullOnDelete();
        });

        Schema::table('rental_record', function (Blueprint $table) {
            $table->integer('claimed_by_admin_id')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->foreign('claimed_by_admin_id')
                ->references('id_admin')
                ->on('admin')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order', function (Blueprint $table) {
            $table->dropForeign(['claimed_by_admin_id']);
            $table->dropColumn(['claimed_by_admin_id', 'claimed_at']);
        });

        Schema::table('rental_record', function (Blueprint $table) {
            $table->dropForeign(['claimed_by_admin_id']);
            $table->dropColumn(['claimed_by_admin_id', 'claimed_at']);
        });
    }
};
