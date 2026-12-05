<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nucleus_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nucleus_id')->constrained('nuclei')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('permission', 20)->default('basic');
            $table->boolean('is_super_admin')->default(false);
            $table->timestamps();

            $table->unique(['nucleus_id', 'user_id']);
            $table->index(['user_id', 'permission']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nucleus_members');
    }
};
