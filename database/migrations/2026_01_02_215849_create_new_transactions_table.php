<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop old transactions table if exists
        Schema::dropIfExists('transactions');
        
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wallet_id');
            $table->enum('type', ['deposit', 'withdrawal', 'transfer_debit', 'transfer_credit']);
            $table->bigInteger('amount'); // Store in minor units (cents)
            $table->bigInteger('balance_after'); // Snapshot of balance after transaction
            $table->unsignedBigInteger('related_transaction_id')->nullable(); // For double-entry linking
            $table->unsignedBigInteger('related_wallet_id')->nullable(); // For transfers
            $table->string('idempotency_key')->unique(); // For idempotency
            $table->json('metadata')->nullable(); // Additional data
            $table->timestamps();
            
            // Foreign keys
            $table->foreign('wallet_id')
                ->references('id')
                ->on('wallets')
                ->onDelete('cascade');
                
            $table->foreign('related_wallet_id')
                ->references('id')
                ->on('wallets')
                ->onDelete('set null');
                
            $table->foreign('related_transaction_id')
                ->references('id')
                ->on('transactions')
                ->onDelete('set null');
            
            // Indexes for performance
            $table->index('wallet_id');
            $table->index('type');
            $table->index('created_at');
            $table->index('idempotency_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
