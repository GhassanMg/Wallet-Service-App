<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_transfer_between_wallets()
    {
        $walletA = Wallet::create([
            'owner_name' => 'Alice',
            'currency' => 'USD',
            'balance' => 100000, // $1,000.00
        ]);

        $walletB = Wallet::create([
            'owner_name' => 'Bob',
            'currency' => 'USD',
            'balance' => 50000, // $500.00
        ]);

        $response = $this->postJson('/api/transfers', [
            'from_wallet_id' => $walletA->id,
            'to_wallet_id' => $walletB->id,
            'amount' => 250.00,
        ], [
            'Idempotency-Key' => 'test-transfer-key-1',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => true,
            ]);

        // Check balances
        $walletA->refresh();
        $walletB->refresh();

        $this->assertEquals(75000, $walletA->balance); // $1000 - $250
        $this->assertEquals(75000, $walletB->balance); // $500 + $250

        // Check double-entry transactions
        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $walletA->id,
            'type' => Transaction::TYPE_TRANSFER_DEBIT,
            'amount' => 25000,
            'related_wallet_id' => $walletB->id,
        ]);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $walletB->id,
            'type' => Transaction::TYPE_TRANSFER_CREDIT,
            'amount' => 25000,
            'related_wallet_id' => $walletA->id,
        ]);
    }

    public function test_transfer_fails_with_insufficient_funds()
    {
        $walletA = Wallet::create([
            'owner_name' => 'Alice',
            'currency' => 'USD',
            'balance' => 5000, // $50.00
        ]);

        $walletB = Wallet::create([
            'owner_name' => 'Bob',
            'currency' => 'USD',
            'balance' => 0,
        ]);

        $response = $this->postJson('/api/transfers', [
            'from_wallet_id' => $walletA->id,
            'to_wallet_id' => $walletB->id,
            'amount' => 100.00, // More than balance
        ], [
            'Idempotency-Key' => 'test-insufficient-transfer',
        ]);

        $response->assertStatus(400);

        // Balances should remain unchanged
        $walletA->refresh();
        $walletB->refresh();

        $this->assertEquals(5000, $walletA->balance);
        $this->assertEquals(0, $walletB->balance);
    }

    public function test_transfer_fails_with_currency_mismatch()
    {
        $walletUSD = Wallet::create([
            'owner_name' => 'Alice',
            'currency' => 'USD',
            'balance' => 100000,
        ]);

        $walletEUR = Wallet::create([
            'owner_name' => 'Bob',
            'currency' => 'EUR',
            'balance' => 50000,
        ]);

        $response = $this->postJson('/api/transfers', [
            'from_wallet_id' => $walletUSD->id,
            'to_wallet_id' => $walletEUR->id,
            'amount' => 50.00,
        ], [
            'Idempotency-Key' => 'test-currency-mismatch',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'status' => false,
            ]);
    }

    public function test_transfer_fails_for_self_transfer()
    {
        $wallet = Wallet::create([
            'owner_name' => 'Alice',
            'currency' => 'USD',
            'balance' => 100000,
        ]);

        $response = $this->postJson('/api/transfers', [
            'from_wallet_id' => $wallet->id,
            'to_wallet_id' => $wallet->id,
            'amount' => 50.00,
        ], [
            'Idempotency-Key' => 'test-self-transfer',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => false,
            ]);
    }

    public function test_transfer_is_atomic()
    {
        $walletA = Wallet::create([
            'owner_name' => 'Alice',
            'currency' => 'USD',
            'balance' => 100000,
        ]);

        $walletB = Wallet::create([
            'owner_name' => 'Bob',
            'currency' => 'USD',
            'balance' => 50000,
        ]);

        $this->postJson('/api/transfers', [
            'from_wallet_id' => $walletA->id,
            'to_wallet_id' => $walletB->id,
            'amount' => 300.00,
        ], [
            'Idempotency-Key' => 'test-atomic-transfer',
        ])->assertStatus(200);

        $walletA->refresh();
        $walletB->refresh();

        // Total balance should be conserved
        $this->assertEquals(150000, $walletA->balance + $walletB->balance);
    }
}

