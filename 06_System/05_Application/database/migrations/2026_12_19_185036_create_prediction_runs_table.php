<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_estimates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('prediction_run_id')
                ->unique()
                ->constrained('prediction_runs')
                ->restrictOnDelete();

            $table->decimal('area_m2', 10, 2);
            $table->decimal('estimated_production_kg', 12, 3);
            $table->dateTime('calculated_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_estimates');
    }
};