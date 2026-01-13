<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Assistance Logs track each instance of financial assistance provided.
     * This is the core table for enforcing the 90-day eligibility rule.
     */
    public function up(): void
    {
        Schema::create('assistance_logs', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to beneficiary
            $table->foreignId('beneficiary_id')
                ->constrained()
                ->cascadeOnDelete();
            
            // Core assistance data
            $table->enum('assistance_type', ['MEDICAL', 'BURIAL', 'EDUCATIONAL']);
            $table->decimal('amount', 10, 2);
            $table->date('availment_date'); // Used for 90-day rule calculation
            $table->text('remarks')->nullable();
            
            // MEDICAL assistance specific fields
            $table->string('hospital_name')->nullable();
            $table->string('diagnosis')->nullable();
            
            // BURIAL assistance specific fields
            $table->string('deceased_name')->nullable();
            $table->string('deceased_relationship')->nullable();
            
            // EDUCATIONAL assistance specific fields
            $table->string('student_name')->nullable();
            $table->string('school_name')->nullable();
            
            // Audit: who recorded this assistance
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnDelete();
            
            $table->timestamps();
            
            // Index for eligibility lookup (most recent availment per beneficiary)
            $table->index(['beneficiary_id', 'availment_date'], 'assistance_eligibility_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assistance_logs');
    }
};
