<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formulation_calculations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('formulation_id')
                ->constrained('feed_formulations')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->decimal('maize_weight_kg', 12, 3);
            $table->decimal('total_feed_kg', 12, 3);
            $table->dateTime('calculated_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formulation_calculations');
    }
};