<?php

namespace App\DTOs;

class TransferDTO
{
    /**
     * TransferDTO constructor.
     *
     * @param int $fromWalletId
     * @param int $toWalletId
     * @param int $amount Amount in minor units (cents)
     * @param string $idempotencyKey
     */
    public function __construct(
        public readonly int $fromWalletId,
        public readonly int $toWalletId,
        public readonly int $amount,
        public readonly string $idempotencyKey
    ) {
    }

    /**
     * Create DTO from array
     *
     * @param array $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            fromWalletId: $data['from_wallet_id'],
            toWalletId: $data['to_wallet_id'],
            amount: $data['amount'],
            idempotencyKey: $data['idempotency_key']
        );
    }

    /**
     * Convert DTO to array
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'from_wallet_id' => $this->fromWalletId,
            'to_wallet_id' => $this->toWalletId,
            'amount' => $this->amount,
            'idempotency_key' => $this->idempotencyKey,
        ];
    }
}

