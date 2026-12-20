<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('land_characteristics', function (Blueprint $table) {
            $table->id();

            $table->foreignId('plot_id')
                ->unique()
                ->constrained('plots')
                ->restrictOnDelete();

            $table->decimal('elevation', 10, 2)->nullable();
            $table->decimal('slope', 8, 4)->nullable();
            $table->decimal('clay', 8, 4)->nullable();
            $table->decimal('cec', 8, 4)->nullable();
            $table->decimal('som', 8, 4)->nullable();
            $table->decimal('ph', 5, 2)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('land_characteristics');
    }
};