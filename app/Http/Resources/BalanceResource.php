<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BalanceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'balance' => $this->resource['balance'], // Minor units (cents)
            'balance_major_units' => $this->resource['balance_major_units'], // Major units (dollars)
            'currency' => $this->resource['currency'],
        ];
    }
}

