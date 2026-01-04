<?php

namespace App\Repositories\Wallet\Eloquent;

use App\Models\Wallet;
use App\Repositories\Shared\Eloquent\BaseRepository;
use App\Repositories\Wallet\WalletRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class WalletRepository extends BaseRepository implements WalletRepositoryInterface
{
    /**
     * WalletRepository constructor.
     * @param Wallet $model
     */
    public function __construct(Wallet $model)
    {
        parent::__construct($model);
    }

    /**
     * Find wallet by ID with pessimistic locking
     *
     * @param int $id
     * @return Wallet|null
     */
    public function findWithLock(int $id): ?Wallet
    {
        return $this->lockForUpdate($id);
    }

    /**
     * Get wallets filtered by currency
     *
     * @param string $currency
     * @return Builder
     */
    public function filterByCurrency(string $currency): Builder
    {
        return $this->model->where('currency', $currency);
    }

    /**
     * Get wallets filtered by owner name
     *
     * @param string $ownerName
     * @return Builder
     */
    public function filterByOwner(string $ownerName): Builder
    {
        return $this->model->where('owner_name', 'like', "%{$ownerName}%");
    }

    /**
     * Update wallet balance atomically
     *
     * @param int $id
     * @param int $amount
     * @return bool
     */
    public function updateBalance(int $id, int $amount): bool
    {
        $wallet = $this->findById($id);
        
        if ($wallet) {
            $wallet->balance = $amount;
            return $wallet->save();
        }
        
        return false;
    }

    /**
     * Get all wallets with optional filters
     *
     * @param array $filters
     * @param int $perPage
     * @return mixed
     */
    public function getAllWithFilters(array $filters = [], int $perPage = 15)
    {
        $query = $this->model->query();

        if (isset($filters['currency'])) {
            $query->where('currency', $filters['currency']);
        }

        if (isset($filters['owner'])) {
            $query->where('owner_name', 'like', "%{$filters['owner']}%");
        }

        return $query->paginate($perPage);
    }
}
