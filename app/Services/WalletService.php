<?php

namespace App\Services;

use App\Common\SharedMessages\ApiSharedMessage;
use App\Repositories\Wallet\Eloquent\WalletRepository;
use App\Services\Shared\BaseService;
use App\Exceptions\WalletExceptions\WalletNotFoundException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class WalletService extends BaseService
{
    /**
     * @var string
     */
    protected string $modelName = "Wallet";

    /**
     * WalletService constructor.
     * @param WalletRepository $repository
     */
    public function __construct(WalletRepository $repository)
    {
        parent::__construct($repository);
    }

    /**
     * Create a new wallet
     *
     * @param array $data
     * @return ApiSharedMessage
     */
    public function create(array $data): ApiSharedMessage
    {
        // Ensure balance starts at zero
        $data['balance'] = 0;

        $wallet = $this->repository->create($data);

        return $this->successMessage(
            'Wallet created successfully.',
            $wallet
        );
    }

    /**
     * Get wallet by ID
     *
     * @param int $id
     * @return ApiSharedMessage
     */
    public function getById(int $id): ApiSharedMessage
    {
        try {
            $wallet = $this->repository->findById($id);

            return $this->successMessage(
                'Wallet retrieved successfully.',
                $wallet
            );
        } catch (ModelNotFoundException $e) {
            throw new WalletNotFoundException("Wallet with ID {$id} not found.");
        }
    }

    /**
     * Get all wallets with optional filters
     *
     * @param array $filters
     * @param int $perPage
     * @return ApiSharedMessage
     */
    public function getAll(array $filters = [], int $perPage = 15): ApiSharedMessage
    {
        $wallets = $this->repository->getAllWithFilters($filters, $perPage);

        return $this->successMessage(
            'Wallets retrieved successfully.',
            $wallets
        );
    }

    /**
     * Get wallet balance
     *
     * @param int $id
     * @return ApiSharedMessage
     */
    public function getBalance(int $id): ApiSharedMessage
    {
        try {
            $wallet = $this->repository->findById($id);

            return $this->successMessage(
                'Balance retrieved successfully.',
                [
                    'balance' => $wallet->balance,
                    'balance_major_units' => $wallet->balance_in_major_units,
                    'currency' => $wallet->currency,
                ]
            );
        } catch (ModelNotFoundException $e) {
            throw new WalletNotFoundException("Wallet with ID {$id} not found.");
        }
    }
}
