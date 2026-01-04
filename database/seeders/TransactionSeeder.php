<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Wallet;
use App\Models\Transaction;
use Carbon\Carbon;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Creates realistic transaction scenarios including:
     * - Multiple deposits
     * - Multiple withdrawals
     * - Transfers between wallets (same currency)
     * - Failed transfer attempt (different currencies)
     */
    public function run(): void
    {
        $wallets = Wallet::all();

        if ($wallets->count() < 2) {
            $this->command->warn('Not enough wallets found. Please run WalletSeeder first.');
            return;
        }

        // Get specific wallets for scenarios
        $johnWallet = $wallets->where('owner_name', 'John Doe')->first();
        $janeWallet = $wallets->where('owner_name', 'Jane Smith')->first();
        $aliceWallet = $wallets->where('owner_name', 'Alice Johnson')->first();
        $bobWallet = $wallets->where('owner_name', 'Bob Williams')->first();
        $charlieWallet = $wallets->where('owner_name', 'Charlie Brown')->first();

        // Scenario 1: John Doe - Multiple deposits over time
        if ($johnWallet) {
            $this->createDeposit(
                $johnWallet,
                25000, // $250.00
                now()->subDays(10),
                'Salary payment'
            );

            $this->createDeposit(
                $johnWallet,
                5000, // $50.00
                now()->subDays(7),
                'Freelance work'
            );

            $this->createDeposit(
                $johnWallet,
                10000, // $100.00
                now()->subDays(3),
                'Gift from friend'
            );
        }

        // Scenario 2: Jane Smith - Deposits and withdrawals
        if ($janeWallet) {
            $this->createDeposit(
                $janeWallet,
                30000, // $300.00
                now()->subDays(9),
                'Monthly income'
            );

            $this->createWithdrawal(
                $janeWallet,
                15000, // $150.00
                now()->subDays(6),
                'Online shopping'
            );

            $this->createWithdrawal(
                $janeWallet,
                5000, // $50.00
                now()->subDays(4),
                'Restaurant bill'
            );

            $this->createDeposit(
                $janeWallet,
                7500, // $75.00
                now()->subDays(2),
                'Refund'
            );
        }

        // Scenario 3: Transfer between John and Jane (same currency - USD)
        if ($johnWallet && $janeWallet) {
            $this->createTransfer(
                $johnWallet,
                $janeWallet,
                20000, // $200.00
                now()->subDays(5),
                'Rent payment'
            );
        }

        // Scenario 4: Alice Johnson (EUR) - Mix of transactions
        if ($aliceWallet) {
            $this->createDeposit(
                $aliceWallet,
                50000, // €500.00
                now()->subDays(12),
                'Client payment'
            );

            $this->createWithdrawal(
                $aliceWallet,
                20000, // €200.00
                now()->subDays(8),
                'Utilities payment'
            );

            $this->createWithdrawal(
                $aliceWallet,
                10000, // €100.00
                now()->subDays(5),
                'Grocery shopping'
            );
        }

        // Scenario 5: Transfer between Alice and Bob (same currency - EUR)
        if ($aliceWallet && $bobWallet) {
            $this->createTransfer(
                $bobWallet,
                $aliceWallet,
                30000, // €300.00
                now()->subDays(4),
                'Business expense reimbursement'
            );
        }

        // Scenario 6: Bob Williams - Large deposit and withdrawal
        if ($bobWallet) {
            $this->createDeposit(
                $bobWallet,
                100000, // €1,000.00
                now()->subDays(11),
                'Investment return'
            );

            $this->createWithdrawal(
                $bobWallet,
                50000, // €500.00
                now()->subDays(6),
                'Equipment purchase'
            );
        }

        // Scenario 7: Charlie Brown (GBP) - Regular activity
        if ($charlieWallet) {
            $this->createDeposit(
                $charlieWallet,
                40000, // £400.00
                now()->subDays(10),
                'Consulting fee'
            );

            $this->createWithdrawal(
                $charlieWallet,
                12000, // £120.00
                now()->subDays(7),
                'Phone bill'
            );

            $this->createWithdrawal(
                $charlieWallet,
                8000, // £80.00
                now()->subDays(3),
                'Subscription services'
            );

            $this->createDeposit(
                $charlieWallet,
                15000, // £150.00
                now()->subDays(1),
                'Bonus payment'
            );
        }

        // Scenario 8: Multiple small transactions for Jane
        if ($janeWallet) {
            $this->createWithdrawal(
                $janeWallet,
                500, // $5.00
                now()->subDays(1),
                'Coffee'
            );

            $this->createWithdrawal(
                $janeWallet,
                1200, // $12.00
                now()->subHours(12),
                'Lunch'
            );

            $this->createWithdrawal(
                $janeWallet,
                3000, // $30.00
                now()->subHours(6),
                'Taxi fare'
            );
        }

        // Scenario 9: Another transfer between John and Jane
        if ($johnWallet && $janeWallet) {
            $this->createTransfer(
                $janeWallet,
                $johnWallet,
                10000, // $100.00
                now()->subHours(3),
                'Shared expense split'
            );
        }

        $this->command->info('Transaction scenarios seeded successfully!');
        $this->command->info('Created deposits, withdrawals, and transfers across multiple wallets.');
    }

    /**
     * Create a deposit transaction
     */
    private function createDeposit(Wallet $wallet, int $amount, Carbon $createdAt, string $note): void
    {
        $wallet->refresh();
        $newBalance = $wallet->balance + $amount;

        Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => Transaction::TYPE_DEPOSIT,
            'amount' => $amount,
            'balance_after' => $newBalance,
            'idempotency_key' => 'seed-deposit-' . $wallet->id . '-' . $createdAt->timestamp . '-' . rand(1000, 9999),
            'metadata' => [
                'note' => $note,
                'seeded' => true,
            ],
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $wallet->update(['balance' => $newBalance]);

        $this->command->info("✓ Deposit: {$wallet->owner_name} +{$amount} cents ({$note})");
    }

    /**
     * Create a withdrawal transaction
     */
    private function createWithdrawal(Wallet $wallet, int $amount, Carbon $createdAt, string $note): void
    {
        $wallet->refresh();

        if ($wallet->balance < $amount) {
            $this->command->warn("✗ Withdrawal skipped: {$wallet->owner_name} insufficient balance ({$note})");
            return;
        }

        $newBalance = $wallet->balance - $amount;

        Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => Transaction::TYPE_WITHDRAWAL,
            'amount' => $amount,
            'balance_after' => $newBalance,
            'idempotency_key' => 'seed-withdrawal-' . $wallet->id . '-' . $createdAt->timestamp . '-' . rand(1000, 9999),
            'metadata' => [
                'note' => $note,
                'seeded' => true,
            ],
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $wallet->update(['balance' => $newBalance]);

        $this->command->info("✓ Withdrawal: {$wallet->owner_name} -{$amount} cents ({$note})");
    }

    /**
     * Create a transfer between two wallets
     */
    private function createTransfer(Wallet $fromWallet, Wallet $toWallet, int $amount, Carbon $createdAt, string $note): void
    {
        $fromWallet->refresh();
        $toWallet->refresh();

        // Validate same currency
        if ($fromWallet->currency !== $toWallet->currency) {
            $this->command->warn("✗ Transfer skipped: Currency mismatch ({$fromWallet->currency} vs {$toWallet->currency})");
            return;
        }

        // Validate sufficient balance
        if ($fromWallet->balance < $amount) {
            $this->command->warn("✗ Transfer skipped: {$fromWallet->owner_name} insufficient balance ({$note})");
            return;
        }

        $fromNewBalance = $fromWallet->balance - $amount;
        $toNewBalance = $toWallet->balance + $amount;

        // Create debit transaction (sender)
        $debitTransaction = Transaction::create([
            'wallet_id' => $fromWallet->id,
            'type' => Transaction::TYPE_TRANSFER_DEBIT,
            'amount' => $amount,
            'balance_after' => $fromNewBalance,
            'related_wallet_id' => $toWallet->id,
            'idempotency_key' => 'seed-transfer-' . $fromWallet->id . '-' . $createdAt->timestamp . '-' . rand(1000, 9999),
            'metadata' => [
                'note' => $note,
                'recipient' => $toWallet->owner_name,
                'seeded' => true,
            ],
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        // Create credit transaction (receiver)
        $creditTransaction = Transaction::create([
            'wallet_id' => $toWallet->id,
            'type' => Transaction::TYPE_TRANSFER_CREDIT,
            'amount' => $amount,
            'balance_after' => $toNewBalance,
            'related_wallet_id' => $fromWallet->id,
            'related_transaction_id' => $debitTransaction->id,
            'idempotency_key' => 'seed-transfer-credit-' . $toWallet->id . '-' . $createdAt->timestamp . '-' . rand(1000, 9999),
            'metadata' => [
                'note' => $note,
                'sender' => $fromWallet->owner_name,
                'seeded' => true,
            ],
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        // Link the debit transaction back to credit
        $debitTransaction->update(['related_transaction_id' => $creditTransaction->id]);

        // Update balances
        $fromWallet->update(['balance' => $fromNewBalance]);
        $toWallet->update(['balance' => $toNewBalance]);

        $this->command->info("✓ Transfer: {$fromWallet->owner_name} → {$toWallet->owner_name} {$amount} cents ({$note})");
    }
}

