<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WithdrawTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_withdraw_funds()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 100000, // $1,000.00
        ]);

        $response = $this->postJson("/api/wallets/{$wallet->id}/withdraw", [
            'amount' => 250.75,
        ], [
            'Idempotency-Key' => 'test-withdraw-key-1',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [
                    'balance' => 74925, // $1000.00 - $250.75
                ],
            ]);

        $this->assertDatabaseHas('wallets', [
            'id' => $wallet->id,
            'balance' => 74925,
        ]);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $wallet->id,
            'type' => Transaction::TYPE_WITHDRAWAL,
            'amount' => 25075,
            'idempotency_key' => 'test-withdraw-key-1',
        ]);
    }

    public function test_withdrawal_fails_with_insufficient_funds()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 5000, // $50.00
        ]);

        $response = $this->postJson("/api/wallets/{$wallet->id}/withdraw", [
            'amount' => 100.00, // More than balance
        ], [
            'Idempotency-Key' => 'test-insufficient-funds',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'status' => false,
            ]);

        // Balance should remain unchanged
        $this->assertDatabaseHas('wallets', [
            'id' => $wallet->id,
            'balance' => 5000,
        ]);
    }

    public function test_withdrawal_requires_idempotency_key()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 10000,
        ]);

        $response = $this->postJson("/api/wallets/{$wallet->id}/withdraw", [
            'amount' => 50.00,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Idempotency-Key header is required for this operation.',
            ]);
    }

    public function test_duplicate_withdrawal_is_prevented()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 100000,
        ]);

        $idempotencyKey = 'test-duplicate-withdrawal';

        // First withdrawal
        $this->postJson("/api/wallets/{$wallet->id}/withdraw", [
            'amount' => 50.00,
        ], [
            'Idempotency-Key' => $idempotencyKey,
        ])->assertStatus(200);

        // Second withdrawal with same key
        $response = $this->postJson("/api/wallets/{$wallet->id}/withdraw", [
            'amount' => 50.00,
        ], [
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $response->assertStatus(409);

        // Balance should only reflect one withdrawal
        $this->assertDatabaseHas('wallets', [
            'id' => $wallet->id,
            'balance' => 95000, // Only one withdrawal
        ]);
    }
}

