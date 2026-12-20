<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('harvest_allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('harvest_record_id')
                ->unique()
                ->constrained('actual_harvest_records')
                ->restrictOnDelete();

            $table->foreignId('allocated_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->decimal('feed_kg', 12, 1)->default(0);
            $table->decimal('other_kg', 12, 1)->default(0);
            $table->decimal('unallocated_kg', 12, 1)->default(0);
            $table->dateTime('allocated_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harvest_allocations');
    }
};