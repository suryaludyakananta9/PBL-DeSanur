<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SRS 5.1.1 - Tabel itinerary_items
     * id, itinerary_id FK, destination_id FK, sequence INT, planned_duration INT
     */
    public function up(): void
    {
        Schema::create('itinerary_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('itinerary_id')->constrained('itineraries')->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained('destinations')->restrictOnDelete();
            $table->integer('sequence');
            $table->integer('planned_duration');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_items');
    }
};
