<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planting_cycles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('plot_id')
                ->constrained('plots')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('cycle_number');
            $table->date('planted_at');
            $table->date('expected_harvest_at')->nullable();
            $table->date('harvested_at')->nullable();
            $table->string('cultivation_system', 50);
            $table->string('status', 20)->default('ongoing');

            $table->timestamps();

            $table->unique(
                ['plot_id', 'cycle_number'],
                'planting_cycles_plot_cycle_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planting_cycles');
    }
};