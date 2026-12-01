<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Technician status convention:
     *   1 = disponível
     *   0 = indisponível
     */
    public function up(): void
    {
        Schema::table('technician', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id_technician');
            $table->string('phone')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('technician', function (Blueprint $table) {
            $table->dropColumn(['name', 'phone']);
        });
    }
};
