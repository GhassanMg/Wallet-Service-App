<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Wallet;
use App\Models\Transaction;

class WalletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample wallets with different currencies
        $wallets = [
            [
                'owner_name' => 'John Doe',
                'currency' => 'USD',
                'balance' => 100000, // $1,000.00
            ],
            [
                'owner_name' => 'Jane Smith',
                'currency' => 'USD',
                'balance' => 50000, // $500.00
            ],
            [
                'owner_name' => 'Alice Johnson',
                'currency' => 'EUR',
                'balance' => 75000, // €750.00
            ],
            [
                'owner_name' => 'Bob Williams',
                'currency' => 'EUR',
                'balance' => 200000, // €2,000.00
            ],
            [
                'owner_name' => 'Charlie Brown',
                'currency' => 'GBP',
                'balance' => 150000, // £1,500.00
            ],
        ];

        foreach ($wallets as $walletData) {
            // Start with zero balance - TransactionSeeder will add transactions
            $wallet = Wallet::create([
                'owner_name' => $walletData['owner_name'],
                'currency' => $walletData['currency'],
                'balance' => 0,
            ]);

            // Create initial deposit transaction to set starting balance
            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_DEPOSIT,
                'amount' => $walletData['balance'],
                'balance_after' => $walletData['balance'],
                'idempotency_key' => 'seed-initial-' . $wallet->id . '-' . time(),
                'metadata' => [
                    'operation' => 'initial_deposit',
                    'note' => 'Initial balance seed',
                ],
            ]);

            // Update wallet balance
            $wallet->update(['balance' => $walletData['balance']]);
        }

        $this->command->info('Created ' . count($wallets) . ' sample wallets with initial balances.');
    }
}
