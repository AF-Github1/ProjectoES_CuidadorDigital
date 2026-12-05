<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Expand VARCHAR(255) text columns validated up to 1000+ chars so MySQL strict mode does not truncate/fail.
        Schema::table('category', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
        });

        Schema::table('specification', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
        });

        Schema::table('status_record', function (Blueprint $table) {
            $table->text('reason')->nullable()->change();
        });

        Schema::table('rental_record', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
        });

        // Prevent attaching the same equipment PIN twice to the same rental record.
        Schema::table('equipment_order', function (Blueprint $table) {
            $table->unique(['pin', 'id_record'], 'equipment_order_pin_record_unique');
        });

        // Preserve audit history if an admin account is removed, and allow full-length descriptions.
        Schema::table('admin_action_history', function (Blueprint $table) {
            $table->dropForeign(['id_admin']);
            $table->integer('id_admin')->nullable()->change();
            $table->text('description')->change();

            $table->foreign('id_admin')
                ->references('id_admin')
                ->on('admin')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_action_history', function (Blueprint $table) {
            $table->dropForeign(['id_admin']);
            $table->integer('id_admin')->nullable(false)->change();
            $table->string('description')->change();

            $table->foreign('id_admin')
                ->references('id_admin')
                ->on('admin')
                ->onDelete('cascade');
        });

        Schema::table('equipment_order', function (Blueprint $table) {
            $table->dropUnique('equipment_order_pin_record_unique');
        });

        Schema::table('rental_record', function (Blueprint $table) {
            $table->string('description')->nullable()->change();
        });

        Schema::table('status_record', function (Blueprint $table) {
            $table->string('reason')->nullable()->change();
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->string('description')->nullable()->change();
        });

        Schema::table('specification', function (Blueprint $table) {
            $table->string('description')->nullable()->change();
        });

        Schema::table('category', function (Blueprint $table) {
            $table->string('description')->nullable()->change();
        });
    }
};

