<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('population_updates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('population');
            $table->dateTime('effective_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('population_updates');
    }
};