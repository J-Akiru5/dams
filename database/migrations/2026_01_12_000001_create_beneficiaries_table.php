<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Beneficiaries table stores all individuals who have received or are seeking
     * assistance from the 2nd Congressional District Office.
     */
    public function up(): void
    {
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            
            // Personal Information - All names stored in UPPERCASE
            $table->string('last_name', 100)->index();
            $table->string('first_name', 100)->index();
            $table->string('middle_name', 100)->nullable();
            $table->string('suffix', 10)->nullable(); // JR, SR, III, IV
            
            // Demographics
            $table->date('birthdate');
            $table->enum('sex', ['MALE', 'FEMALE']);
            
            // Address - 2nd District Municipalities
            $table->string('barangay', 100);
            $table->enum('municipality', [
                'ALIMODIAN',
                'LEGANES',
                'LEON',
                'NEW LUCENA',
                'PAVIA',
                'SAN MIGUEL',
                'SANTA BARBARA',
                'ZARRAGA',
                'OTHER' // Out-of-district (will trigger warning)
            ]);
            $table->string('municipality_other', 100)->nullable(); // Used when municipality = OTHER
            
            // Contact
            $table->string('contact_number', 11)->nullable(); // Format: 09XXXXXXXXX
            
            // Timestamps & Soft Delete
            $table->timestamps();
            $table->softDeletes();
            
            // Composite index for duplicate detection
            $table->index(['last_name', 'first_name', 'birthdate'], 'beneficiaries_duplicate_check_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beneficiaries');
    }
};
