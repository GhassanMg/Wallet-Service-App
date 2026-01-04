<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WalletManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_wallet()
    {
        $response = $this->postJson('/api/wallets', [
            'owner_name' => 'John Doe',
            'currency' => 'USD',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'status',
                'data' => [
                    'id',
                    'owner_name',
                    'currency',
                    'balance',
                    'balance_major_units',
                    'created_at',
                ],
                'status_code',
            ])
            ->assertJson([
                'status' => true,
                'data' => [
                    'owner_name' => 'John Doe',
                    'currency' => 'USD',
                    'balance' => 0,
                ],
            ]);

        $this->assertDatabaseHas('wallets', [
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 0,
        ]);
    }

    public function test_wallet_creation_validation()
    {
        $response = $this->postJson('/api/wallets', [
            'owner_name' => '',
            'currency' => 'INVALID',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => false,
            ])
            ->assertJsonStructure([
                'errors',
            ]);

        // Verify errors array contains validation messages
        $errors = $response->json('errors');
        $this->assertNotEmpty($errors);
    }

    public function test_can_list_wallets()
    {
        Wallet::factory()->count(3)->create();

        $response = $this->getJson('/api/wallets');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'owner_name', 'currency', 'balance'],
                ],
            ]);
    }

    public function test_can_filter_wallets_by_currency()
    {
        Wallet::create(['owner_name' => 'John', 'currency' => 'USD', 'balance' => 0]);
        Wallet::create(['owner_name' => 'Jane', 'currency' => 'EUR', 'balance' => 0]);

        $response = $this->getJson('/api/wallets?currency=USD');

        $response->assertStatus(200);
        
        // Get the data array
        $data = $response->json('data');
        
        // Check if we have data
        $this->assertNotNull($data, 'Expected wallet data but got null');
        $this->assertIsArray($data, 'Expected data to be an array');
        $this->assertNotEmpty($data, 'Expected at least one wallet');
        
        // Verify all returned wallets have USD currency
        foreach ($data as $wallet) {
            $this->assertEquals('USD', $wallet['currency']);
        }
    }

    public function test_can_get_wallet_details()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 10000,
        ]);

        $response = $this->getJson("/api/wallets/{$wallet->id}");

        $response->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [
                    'id' => $wallet->id,
                    'owner_name' => 'John Doe',
                    'currency' => 'USD',
                    'balance' => 10000,
                    'balance_major_units' => 100.00,
                ],
            ]);
    }

    public function test_get_wallet_returns_404_for_nonexistent_wallet()
    {
        $response = $this->getJson('/api/wallets/999999');

        $response->assertStatus(404);
    }

    public function test_can_get_wallet_balance()
    {
        $wallet = Wallet::create([
            'owner_name' => 'John Doe',
            'currency' => 'USD',
            'balance' => 50000,
        ]);

        $response = $this->getJson("/api/wallets/{$wallet->id}/balance");

        $response->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [
                    'balance' => 50000,
                    'balance_major_units' => 500.00,
                    'currency' => 'USD',
                ],
            ]);
    }
}

