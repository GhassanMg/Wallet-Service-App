<?php

namespace App\DTOs;

class WithdrawDTO
{
    /**
     * WithdrawDTO constructor.
     *
     * @param int $walletId
     * @param int $amount Amount in minor units (cents)
     * @param string $idempotencyKey
     */
    public function __construct(
        public readonly int $walletId,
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
            walletId: $data['wallet_id'],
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
            'wallet_id' => $this->walletId,
            'amount' => $this->amount,
            'idempotency_key' => $this->idempotencyKey,
        ];
    }
}

