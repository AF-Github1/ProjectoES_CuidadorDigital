<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->softDeletes();

            $table->dropForeign(['cat_code']);
            $table->dropForeign(['id_location']);
            $table->dropForeign(['id_category']);

            $table->foreign('cat_code')
                ->references('cat_code')
                ->on('specification')
                ->restrictOnDelete();

            $table->foreign('id_location')
                ->references('id_location')
                ->on('location')
                ->restrictOnDelete();

            $table->foreign('id_category')
                ->references('id_category')
                ->on('category')
                ->restrictOnDelete();
        });

        Schema::table('status_record', function (Blueprint $table) {
            $table->dropForeign(['pin']);

            $table->foreign('pin')
                ->references('pin')
                ->on('equipment')
                ->restrictOnDelete();
        });

        Schema::table('equipment_order', function (Blueprint $table) {
            $table->dropForeign(['pin']);

            $table->foreign('pin')
                ->references('pin')
                ->on('equipment')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('equipment_order', function (Blueprint $table) {
            $table->dropForeign(['pin']);

            $table->foreign('pin')
                ->references('pin')
                ->on('equipment')
                ->onDelete('cascade');
        });

        Schema::table('status_record', function (Blueprint $table) {
            $table->dropForeign(['pin']);

            $table->foreign('pin')
                ->references('pin')
                ->on('equipment')
                ->onDelete('cascade');
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropForeign(['cat_code']);
            $table->dropForeign(['id_location']);
            $table->dropForeign(['id_category']);

            $table->foreign('cat_code')
                ->references('cat_code')
                ->on('specification')
                ->onDelete('cascade');

            $table->foreign('id_location')
                ->references('id_location')
                ->on('location')
                ->onDelete('cascade');

            $table->foreign('id_category')
                ->references('id_category')
                ->on('category')
                ->onDelete('cascade');

            $table->dropSoftDeletes();
        });
    }
};
