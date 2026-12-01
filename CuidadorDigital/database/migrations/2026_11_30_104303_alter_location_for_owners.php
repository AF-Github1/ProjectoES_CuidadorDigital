<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('location', function (Blueprint $table) {
            $table->dropForeign(['id_technician']);
        });

        Schema::table('location', function (Blueprint $table) {
            $table->integer('id_technician')->nullable()->change();
        });

        Schema::table('location', function (Blueprint $table) {
            $table->foreign('id_technician')
                ->references('id_technician')
                ->on('technician')
                ->nullOnDelete();

            $table->integer('id_user')->nullable();
            $table->foreign('id_user')
                ->references('id_user')
                ->on('client')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('location', function (Blueprint $table) {
            $table->dropForeign(['id_user']);
        });

        Schema::table('location', function (Blueprint $table) {
            $table->dropColumn('id_user');
        });

        Schema::table('location', function (Blueprint $table) {
            $table->dropForeign(['id_technician']);
        });

        $fallbackTechId = DB::table('technician')->value('id_technician');
        if ($fallbackTechId !== null) {
            DB::table('location')->whereNull('id_technician')->update(['id_technician' => $fallbackTechId]);
        } else {
            DB::table('location')->whereNull('id_technician')->delete();
        }

        Schema::table('location', function (Blueprint $table) {
            $table->integer('id_technician')->nullable(false)->change();
        });

        Schema::table('location', function (Blueprint $table) {
            $table->foreign('id_technician')
                ->references('id_technician')
                ->on('technician')
                ->onDelete('cascade');
        });
    }
};
