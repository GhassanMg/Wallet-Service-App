<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wallet_id' => $this->wallet_id,
            'type' => $this->type,
            'amount' => $this->amount, // Minor units (cents)
            'amount_major_units' => $this->amount_in_major_units, // Major units (dollars)
            'balance_after' => $this->balance_after,
            'balance_after_major_units' => $this->balance_after_in_major_units,
            'related_wallet_id' => $this->related_wallet_id,
            'related_transaction_id' => $this->related_transaction_id,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            
            // Include related wallet if loaded
            'related_wallet' => $this->whenLoaded('relatedWallet', function () {
                return [
                    'id' => $this->relatedWallet->id,
                    'owner_name' => $this->relatedWallet->owner_name,
                    'currency' => $this->relatedWallet->currency,
                ];
            }),
        ];
    }
}
