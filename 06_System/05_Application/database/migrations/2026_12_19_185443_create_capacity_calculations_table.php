<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capacity_calculations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->decimal('available_maize_kg', 12, 1);
            $table->json('stock_snapshot');
            $table->decimal('feed_per_bird_g', 8, 2)->default(200);
            $table->decimal('maize_percentage', 5, 2);
            $table->unsignedInteger('period_days');
            $table->unsignedInteger('estimated_capacity');
            $table->dateTime('calculated_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capacity_calculations');
    }
};