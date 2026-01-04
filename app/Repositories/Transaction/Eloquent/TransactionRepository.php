<?php

namespace App\Repositories\Transaction\Eloquent;

use App\Repositories\Shared\Eloquent\BaseRepository;
use App\Repositories\Transaction\TransactionRepositoryInterface;
use App\Models\Transaction;
use Illuminate\Pagination\LengthAwarePaginator;

class TransactionRepository extends BaseRepository implements TransactionRepositoryInterface
{
    /**
     * TransactionRepository constructor.
     * @param Transaction $model
     */
    public function __construct(Transaction $model)
    {
        parent::__construct($model);
    }

    /**
     * Find transaction by idempotency key
     *
     * @param string $key
     * @return Transaction|null
     */
    public function findByIdempotencyKey(string $key): ?Transaction
    {
        return $this->findBy('idempotency_key', $key);
    }

    /**
     * Get wallet transactions with filters and pagination
     *
     * @param int $walletId
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getWalletTransactions(int $walletId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->where('wallet_id', $walletId);

        if (isset($filters['type']) && !empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['date_from']) && !empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to']) && !empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        $query->orderBy('created_at', 'desc');

        return $query->paginate($perPage);
    }

    /**
     * Create a double-entry transaction (for transfers)
     *
     * @param array $debitData
     * @param array $creditData
     * @return array [debitTransaction, creditTransaction]
     */
    public function createDoubleEntry(array $debitData, array $creditData): array
    {
        $debitTransaction = $this->create($debitData);

        // Add related_transaction_id to credit data
        $creditData['related_transaction_id'] = $debitTransaction->id;

        // Create credit transaction
        $creditTransaction = $this->create($creditData);

        // Update debit transaction with related_transaction_id
        $debitTransaction->related_transaction_id = $creditTransaction->id;
        $debitTransaction->save();

        return [
            'debit' => $debitTransaction,
            'credit' => $creditTransaction,
        ];
    }

    /**
     * Check if idempotency key exists
     *
     * @param string $key
     * @return bool
     */
    public function idempotencyKeyExists(string $key): bool
    {
        return $this->model->where('idempotency_key', $key)->exists();
    }
}
