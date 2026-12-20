<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_estimates', function (Blueprint $table) {
            $table->foreignId('prediction_run_id')
                ->unique()
                ->constrained('prediction_runs')
                ->restrictOnDelete();

            $table->decimal('area_m2', 10, 2);
            $table->decimal('estimated_production_kg', 12, 3);
            $table->dateTime('calculated_at');
        });
    }

    public function down(): void
    {
        Schema::table('production_estimates', function (Blueprint $table) {
            $table->dropForeign(['prediction_run_id']);
            $table->dropUnique(['prediction_run_id']);

            $table->dropColumn([
                'prediction_run_id',
                'area_m2',
                'estimated_production_kg',
                'calculated_at',
            ]);
        });
    }
};