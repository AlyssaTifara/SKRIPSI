<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feed_formulation_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('formulation_id')
                ->constrained('feed_formulations')
                ->restrictOnDelete();

            $table->string('ingredient_name', 100);
            $table->decimal('percentage', 6, 3);

            $table->timestamps();

            $table->unique(
                ['formulation_id', 'ingredient_name'],
                'formulation_items_ingredient_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feed_formulation_items');
    }
};