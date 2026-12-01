<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_action_history', function (Blueprint $table) {
            $table->dateTime('action_date')->change();
        });
    }

    public function down(): void
    {
        Schema::table('admin_action_history', function (Blueprint $table) {
            $table->date('action_date')->change();
        });
    }
};
