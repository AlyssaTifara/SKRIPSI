<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formulation_calculation_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('calculation_id')
                ->constrained('formulation_calculations')
                ->restrictOnDelete();

            $table->string('ingredient_name', 100);
            $table->decimal('percentage', 6, 3);
            $table->decimal('weight_kg', 12, 3);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formulation_calculation_items');
    }
};