<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feed_calculations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('population_update_id')
                ->constrained('population_updates')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('population_snapshot');
            $table->decimal('feed_per_bird_g', 8, 2)->default(200);
            $table->decimal('maize_percentage', 5, 2);
            $table->unsignedInteger('period_days');
            $table->decimal('total_feed_kg', 12, 3);
            $table->decimal('maize_requirement_kg', 12, 3);
            $table->dateTime('calculated_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feed_calculations');
    }
};