<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Shared\BaseController;
use App\Http\Requests\CreateWalletRequest;
use App\Http\Requests\ListWalletsRequest;
use App\Http\Requests\TransactionHistoryRequest;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WalletCollection;
use App\Http\Resources\BalanceResource;
use App\Http\Resources\TransactionCollection;
use App\Services\WalletService;
use App\Services\TransactionService;
use App\DTOs\TransactionFilterDTO;
use Illuminate\Http\JsonResponse;

/**
 * @property WalletService $service
 */
class WalletController extends BaseController
{
    /**
     * @var TransactionService
     */
    protected TransactionService $transactionService;

    /**
     * WalletController constructor.
     * @param WalletService $service
     * @param TransactionService $transactionService
     */
    public function __construct(
        WalletService $service,
        TransactionService $transactionService
    )
    {
        $this->transactionService = $transactionService;
        parent::__construct($service);
    }

    /**
     * List all wallets
     * GET /wallets
     */
    public function index(ListWalletsRequest $request = null): JsonResponse
    {
        $request = $request ?? app(ListWalletsRequest::class);

        $filters = $request->only(['currency', 'owner']);
        $perPage = $request->input('per_page', 15);

        $result = $this->service->getAll($filters, $perPage);

        return $this->success(
            new WalletCollection($result->data),
            $result->message,
            $result->statusCode
        );
    }

    /**
     * Create a new wallet
     * POST /wallets
     */
    public function store(CreateWalletRequest $request = null): JsonResponse
    {
        $request = $request ?? app(CreateWalletRequest::class);

        $result = $this->service->create($request->validated());

        return $this->success(
            new WalletResource($result->data),
            $result->message,
            201
        );
    }

    /**
     * Get wallet details
     * GET /wallets/{id}
     */
    public function show(int $id): JsonResponse
    {
        $result = $this->service->getById($id);

        return $this->success(
            new WalletResource($result->data),
            $result->message,
            $result->statusCode
        );
    }

    /**
     * Get wallet balance
     * GET /wallets/{id}/balance
     */
    public function balance(int $id): JsonResponse
    {
        $result = $this->service->getBalance($id);

        return $this->success(
            new BalanceResource($result->data),
            $result->message,
            $result->statusCode
        );
    }

    /**
     * Get wallet transaction history
     * GET /wallets/{id}/transactions
     */
    public function transactions(int $id, TransactionHistoryRequest $request): JsonResponse
    {
        $filterDTO = TransactionFilterDTO::fromArray([
            'type' => $request->input('type'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'page' => $request->input('page', 1),
            'per_page' => $request->input('per_page', 15),
        ]);

        $result = $this->transactionService->getWalletTransactions($id, $filterDTO);

        return $this->success(
            new TransactionCollection($result->data),
            $result->message,
            $result->statusCode
        );
    }
}
