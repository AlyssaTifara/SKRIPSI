<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actual_harvest_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('planting_cycle_id')
                ->constrained('planting_cycles')
                ->restrictOnDelete();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('harvest_date');
            $table->decimal('harvest_weight_kg', 12, 1);
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actual_harvest_records');
    }
};