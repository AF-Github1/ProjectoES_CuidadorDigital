<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order', function (Blueprint $table) {
            $table->string('type')->default('support'); // support|extension
            $table->string('support_type')->nullable(); // avaria|manutencao|operacao|outro
            $table->string('status')->default('pending'); // pending|approved|rejected|completed
            $table->text('description')->nullable();
            $table->date('requested_return_date')->nullable();
            $table->unsignedTinyInteger('technicians_requested')->default(1);
            $table->nullableTimestamps();
        });
    }

    public function down(): void
    {
        Schema::table('order', function (Blueprint $table) {
            $table->dropColumn([
                'type',
                'support_type',
                'status',
                'description',
                'requested_return_date',
                'technicians_requested',
                'created_at',
                'updated_at',
            ]);
        });
    }
};
