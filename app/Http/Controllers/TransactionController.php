<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Shared\BaseController;
use App\Http\Requests\DepositRequest;
use App\Http\Requests\WithdrawRequest;
use App\Http\Requests\TransferRequest;
use App\Http\Resources\WalletResource;
use App\Services\TransactionService;
use App\DTOs\DepositDTO;
use App\DTOs\WithdrawDTO;
use App\DTOs\TransferDTO;
use App\ValueObjects\Money;
use Illuminate\Http\JsonResponse;

class TransactionController extends BaseController
{
    /**
     * TransactionController constructor.
     * @param TransactionService $service
     */
    public function __construct(TransactionService $service)
    {
        parent::__construct($service);
    }

    /**
     * Deposit funds into a wallet
     * POST /wallets/{id}/deposit
     */
    public function deposit(int $id, DepositRequest $request): JsonResponse
    {
        // Convert amount from major units (dollars) to minor units (cents)
        $amountInCents = Money::fromMajorUnits($request->input('amount'))->toMinorUnits();

        $dto = new DepositDTO(
            walletId: $id,
            amount: $amountInCents,
            idempotencyKey: $request->input('idempotency_key')
        );

        $result = $this->service->deposit($dto);

        return $this->success(
            new WalletResource($result->data),
            $result->message,
            $result->statusCode
        );
    }

    /**
     * Withdraw funds from a wallet
     * POST /wallets/{id}/withdraw
     */
    public function withdraw(int $id, WithdrawRequest $request): JsonResponse
    {
        // Convert amount from major units (dollars) to minor units (cents)
        $amountInCents = Money::fromMajorUnits($request->input('amount'))->toMinorUnits();

        $dto = new WithdrawDTO(
            walletId: $id,
            amount: $amountInCents,
            idempotencyKey: $request->input('idempotency_key')
        );

        $result = $this->service->withdraw($dto);

        return $this->success(
            new WalletResource($result->data),
            $result->message,
            $result->statusCode
        );
    }

    /**
     * Transfer funds between wallets
     * POST /transfers
     */
    public function transfer(TransferRequest $request): JsonResponse
    {
        // Convert amount from major units (dollars) to minor units (cents)
        $amountInCents = Money::fromMajorUnits($request->input('amount'))->toMinorUnits();

        $dto = new TransferDTO(
            fromWalletId: $request->input('from_wallet_id'),
            toWalletId: $request->input('to_wallet_id'),
            amount: $amountInCents,
            idempotencyKey: $request->input('idempotency_key')
        );

        $result = $this->service->transfer($dto);

        return $this->success(
            $result->data,
            $result->message,
            $result->statusCode
        );
    }
}

