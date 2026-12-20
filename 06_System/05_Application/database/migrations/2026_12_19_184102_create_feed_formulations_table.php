<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feed_formulations', function (Blueprint $table) {
            $table->id();
            $table->string('formulation_name', 100);
            $table->string('source_name', 255);
            $table->year('source_year');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(
                ['formulation_name', 'version'],
                'feed_formulations_name_version_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feed_formulations');
    }
};