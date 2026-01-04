<?php

namespace App\Services;

use App\Common\SharedMessages\ApiSharedMessage;
use App\Services\Shared\BaseService;
use App\Repositories\Transaction\Eloquent\TransactionRepository;
use App\Repositories\Wallet\Eloquent\WalletRepository;
use App\DTOs\DepositDTO;
use App\DTOs\WithdrawDTO;
use App\DTOs\TransferDTO;
use App\DTOs\TransactionFilterDTO;
use App\ValueObjects\Money;
use App\Models\Transaction;
use App\Exceptions\WalletExceptions\InsufficientBalanceException;
use App\Exceptions\WalletExceptions\InvalidCurrencyException;
use App\Exceptions\WalletExceptions\SelfTransferException;
use App\Exceptions\WalletExceptions\DuplicateIdempotencyKeyException;
use App\Exceptions\WalletExceptions\WalletNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class TransactionService extends BaseService
{
    /**
     * @var string
     */
    protected string $modelName = "Transaction";

    /**
     * @var WalletRepository
     */
    protected WalletRepository $walletRepository;

    /**
     * TransactionService constructor.
     * @param TransactionRepository $repository
     * @param WalletRepository $walletRepository
     */
    public function __construct(
        TransactionRepository $repository,
        WalletRepository $walletRepository
    )
    {
        $this->walletRepository = $walletRepository;
        parent::__construct($repository);
    }

    /**
     * Deposit funds into a wallet
     *
     * @param DepositDTO $dto
     * @return ApiSharedMessage
     * @throws DuplicateIdempotencyKeyException
     * @throws WalletNotFoundException
     */
    public function deposit(DepositDTO $dto): ApiSharedMessage
    {
        // Check idempotency
        $existingTransaction = $this->repository->findByIdempotencyKey($dto->idempotencyKey);
        if ($existingTransaction) {
            Log::info("Duplicate deposit request detected", ['idempotency_key' => $dto->idempotencyKey]);
            throw new DuplicateIdempotencyKeyException();
        }

        // Validate amount
        $money = Money::fromMinorUnits($dto->amount);
        $money->validateForTransaction();

        return DB::transaction(function () use ($dto, $money) {
            try {
                // Lock wallet for update
                $wallet = $this->walletRepository->findWithLock($dto->walletId);
                
                if (!$wallet) {
                    throw new WalletNotFoundException("Wallet with ID {$dto->walletId} not found.");
                }

                // Update balance
                $newBalance = $wallet->balance + $money->toMinorUnits();
                $wallet->balance = $newBalance;
                $wallet->save();

                // Create transaction record
                $transaction = $this->repository->create([
                    'wallet_id' => $dto->walletId,
                    'type' => Transaction::TYPE_DEPOSIT,
                    'amount' => $money->toMinorUnits(),
                    'balance_after' => $newBalance,
                    'idempotency_key' => $dto->idempotencyKey,
                    'metadata' => [
                        'operation' => 'deposit',
                        'timestamp' => now()->toIso8601String(),
                    ],
                ]);

                Log::info("Deposit completed", [
                    'wallet_id' => $dto->walletId,
                    'amount' => $money->toMinorUnits(),
                    'new_balance' => $newBalance,
                ]);

                $wallet->refresh();

                return $this->successMessage(
                    'Deposit completed successfully.',
                    $wallet
                );
            } catch (ModelNotFoundException $e) {
                throw new WalletNotFoundException("Wallet with ID {$dto->walletId} not found.");
            }
        });
    }

    /**
     * Withdraw funds from a wallet
     *
     * @param WithdrawDTO $dto
     * @return ApiSharedMessage
     * @throws DuplicateIdempotencyKeyException
     * @throws InsufficientBalanceException
     * @throws WalletNotFoundException
     */
    public function withdraw(WithdrawDTO $dto): ApiSharedMessage
    {
        // Check idempotency
        $existingTransaction = $this->repository->findByIdempotencyKey($dto->idempotencyKey);
        if ($existingTransaction) {
            Log::info("Duplicate withdraw request detected", ['idempotency_key' => $dto->idempotencyKey]);
            throw new DuplicateIdempotencyKeyException();
        }

        // Validate amount
        $money = Money::fromMinorUnits($dto->amount);
        $money->validateForTransaction();

        return DB::transaction(function () use ($dto, $money) {
            try {
                // Lock wallet for update
                $wallet = $this->walletRepository->findWithLock($dto->walletId);
                
                if (!$wallet) {
                    throw new WalletNotFoundException("Wallet with ID {$dto->walletId} not found.");
                }

                // Check sufficient balance
                if ($wallet->balance < $money->toMinorUnits()) {
                    throw new InsufficientBalanceException(
                        "Insufficient balance. Available: {$wallet->balance}, Required: {$money->toMinorUnits()}"
                    );
                }

                // Update balance
                $newBalance = $wallet->balance - $money->toMinorUnits();
                $wallet->balance = $newBalance;
                $wallet->save();

                // Create transaction record
                $transaction = $this->repository->create([
                    'wallet_id' => $dto->walletId,
                    'type' => Transaction::TYPE_WITHDRAWAL,
                    'amount' => $money->toMinorUnits(),
                    'balance_after' => $newBalance,
                    'idempotency_key' => $dto->idempotencyKey,
                    'metadata' => [
                        'operation' => 'withdrawal',
                        'timestamp' => now()->toIso8601String(),
                    ],
                ]);

                Log::info("Withdrawal completed", [
                    'wallet_id' => $dto->walletId,
                    'amount' => $money->toMinorUnits(),
                    'new_balance' => $newBalance,
                ]);

                $wallet->refresh();

                return $this->successMessage(
                    'Withdrawal completed successfully.',
                    $wallet
                );
            } catch (ModelNotFoundException $e) {
                throw new WalletNotFoundException("Wallet with ID {$dto->walletId} not found.");
            }
        });
    }

    /**
     * Transfer funds between wallets
     *
     * @param TransferDTO $dto
     * @return ApiSharedMessage
     * @throws DuplicateIdempotencyKeyException
     * @throws SelfTransferException
     * @throws InvalidCurrencyException
     * @throws InsufficientBalanceException
     * @throws WalletNotFoundException
     */
    public function transfer(TransferDTO $dto): ApiSharedMessage
    {
        // Check idempotency
        $existingTransaction = $this->repository->findByIdempotencyKey($dto->idempotencyKey);
        if ($existingTransaction) {
            Log::info("Duplicate transfer request detected", ['idempotency_key' => $dto->idempotencyKey]);
            throw new DuplicateIdempotencyKeyException();
        }

        // Check self-transfer
        if ($dto->fromWalletId === $dto->toWalletId) {
            throw new SelfTransferException();
        }

        // Validate amount
        $money = Money::fromMinorUnits($dto->amount);
        $money->validateForTransaction();

        return DB::transaction(function () use ($dto, $money) {
            try {
                // Lock both wallets for update (lock in order to prevent deadlocks)
                $walletIds = [$dto->fromWalletId, $dto->toWalletId];
                sort($walletIds);
                
                $fromWallet = $this->walletRepository->findWithLock($dto->fromWalletId);
                $toWallet = $this->walletRepository->findWithLock($dto->toWalletId);

                if (!$fromWallet) {
                    throw new WalletNotFoundException("Source wallet with ID {$dto->fromWalletId} not found.");
                }

                if (!$toWallet) {
                    throw new WalletNotFoundException("Destination wallet with ID {$dto->toWalletId} not found.");
                }

                // Check currency match
                if ($fromWallet->currency !== $toWallet->currency) {
                    throw new InvalidCurrencyException(
                        "Currency mismatch. Source: {$fromWallet->currency}, Destination: {$toWallet->currency}"
                    );
                }

                // Check sufficient balance
                if ($fromWallet->balance < $money->toMinorUnits()) {
                    throw new InsufficientBalanceException(
                        "Insufficient balance in source wallet. Available: {$fromWallet->balance}, Required: {$money->toMinorUnits()}"
                    );
                }

                // Update balances
                $fromNewBalance = $fromWallet->balance - $money->toMinorUnits();
                $toNewBalance = $toWallet->balance + $money->toMinorUnits();

                $fromWallet->balance = $fromNewBalance;
                $toWallet->balance = $toNewBalance;
                
                $fromWallet->save();
                $toWallet->save();

                // Create double-entry transactions
                $debitTransaction = $this->repository->create([
                    'wallet_id' => $dto->fromWalletId,
                    'type' => Transaction::TYPE_TRANSFER_DEBIT,
                    'amount' => $money->toMinorUnits(),
                    'balance_after' => $fromNewBalance,
                    'related_wallet_id' => $dto->toWalletId,
                    'idempotency_key' => $dto->idempotencyKey,
                    'metadata' => [
                        'operation' => 'transfer_debit',
                        'timestamp' => now()->toIso8601String(),
                    ],
                ]);

                $creditTransaction = $this->repository->create([
                    'wallet_id' => $dto->toWalletId,
                    'type' => Transaction::TYPE_TRANSFER_CREDIT,
                    'amount' => $money->toMinorUnits(),
                    'balance_after' => $toNewBalance,
                    'related_wallet_id' => $dto->fromWalletId,
                    'related_transaction_id' => $debitTransaction->id,
                    'idempotency_key' => $dto->idempotencyKey . '_credit',
                    'metadata' => [
                        'operation' => 'transfer_credit',
                        'timestamp' => now()->toIso8601String(),
                    ],
                ]);

                // Update debit transaction with related_transaction_id
                $debitTransaction->related_transaction_id = $creditTransaction->id;
                $debitTransaction->save();

                Log::info("Transfer completed", [
                    'from_wallet_id' => $dto->fromWalletId,
                    'to_wallet_id' => $dto->toWalletId,
                    'amount' => $money->toMinorUnits(),
                    'from_new_balance' => $fromNewBalance,
                    'to_new_balance' => $toNewBalance,
                ]);

                return $this->successMessage(
                    'Transfer completed successfully.',
                    [
                        'from_wallet' => $fromWallet->fresh(),
                        'to_wallet' => $toWallet->fresh(),
                        'amount' => $money->toMinorUnits(),
                        'amount_major_units' => $money->toMajorUnits(),
                    ]
                );
            } catch (ModelNotFoundException $e) {
                throw new WalletNotFoundException("One or both wallets not found.");
            }
        });
    }

    /**
     * Get wallet transaction history
     *
     * @param int $walletId
     * @param TransactionFilterDTO $filters
     * @return ApiSharedMessage
     */
    public function getWalletTransactions(int $walletId, TransactionFilterDTO $filters): ApiSharedMessage
    {
        try {
            // Verify wallet exists
            $wallet = $this->walletRepository->findById($walletId);

            $transactions = $this->repository->getWalletTransactions(
                $walletId,
                $filters->toArray(),
                $filters->perPage
            );

            return $this->successMessage(
                'Transactions retrieved successfully.',
                $transactions
            );
        } catch (ModelNotFoundException $e) {
            throw new WalletNotFoundException("Wallet with ID {$walletId} not found.");
        }
    }
}
