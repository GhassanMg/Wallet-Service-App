<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DepositTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_deposit_funds()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 0,
        ]);

        $response = $this->postJson("/api/wallets/{$wallet->id}/deposit", [
            'amount' => 100.50,
        ], [
            'Idempotency-Key' => 'test-deposit-key-1',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [
                    'balance' => 10050, // $100.50 in cents
                    'balance_major_units' => 100.50,
                ],
            ]);

        $this->assertDatabaseHas('wallets', [
            'id' => $wallet->id,
            'balance' => 10050,
        ]);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $wallet->id,
            'type' => Transaction::TYPE_DEPOSIT,
            'amount' => 10050,
            'idempotency_key' => 'test-deposit-key-1',
        ]);
    }

    public function test_deposit_requires_idempotency_key()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 0,
        ]);

        $response = $this->postJson("/api/wallets/{$wallet->id}/deposit", [
            'amount' => 100.00,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Idempotency-Key header is required for this operation.',
            ]);
    }

    public function test_duplicate_deposit_is_prevented()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 0,
        ]);

        $idempotencyKey = 'test-duplicate-deposit';

        // First deposit
        $this->postJson("/api/wallets/{$wallet->id}/deposit", [
            'amount' => 100.00,
        ], [
            'Idempotency-Key' => $idempotencyKey,
        ])->assertStatus(200);

        // Second deposit with same key
        $response = $this->postJson("/api/wallets/{$wallet->id}/deposit", [
            'amount' => 100.00,
        ], [
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response->assertStatus(409);

        // Balance should only reflect one deposit
        $this->assertDatabaseHas('wallets', [
            'id' => $wallet->id,
            'balance' => 10000, // Only one deposit
        ]);
    }

    public function test_deposit_validation()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 0,
        ]);

        $response = $this->postJson("/api/wallets/{$wallet->id}/deposit", [
            'amount' => -50.00, // Negative amount
        ], [
            'Idempotency-Key' => 'test-validation',
        ]);

        $response->assertStatus(422);
    }

    public function test_deposit_updates_balance_atomically()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 5000,
        ]);

        $this->postJson("/api/wallets/{$wallet->id}/deposit", [
            'amount' => 25.50,
        ], [
            'Idempotency-Key' => 'test-atomic-1',
        ])->assertStatus(200);

        $wallet->refresh();

        $this->assertEquals(7550, $wallet->balance); // 50.00 + 25.50 = 75.50
    }
}

