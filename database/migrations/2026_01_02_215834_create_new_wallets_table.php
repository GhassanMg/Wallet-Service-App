<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop old wallets table if exists
        Schema::dropIfExists('wallets');
        
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->string('owner_name');
            $table->string('currency', 3); // ISO 4217 currency code (USD, EUR, etc.)
            $table->bigInteger('balance')->default(0); // Store in minor units (cents)
            $table->timestamps();
            
            // Indexes for performance
            $table->index('currency');
            $table->index('owner_name');
        });
        
        // Add check constraint for non-negative balance (works in MySQL 8.0.16+)
        DB::statement('ALTER TABLE wallets ADD CONSTRAINT check_balance_positive CHECK (balance >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
