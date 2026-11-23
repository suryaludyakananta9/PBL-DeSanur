<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SRS 5.1.1 - Tabel destination_facility (pivot many-to-many)
     * destination_id FK, facility_id FK
     */
    public function up(): void
    {
        Schema::create('destination_facility', function (Blueprint $table) {
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->primary(['destination_id', 'facility_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destination_facility');
    }
};
