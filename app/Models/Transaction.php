<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Transaction extends BaseModel
{
    /**
     * Transaction types constants
     */
    public const TYPE_DEPOSIT = 'deposit';
    public const TYPE_WITHDRAWAL = 'withdrawal';
    public const TYPE_TRANSFER_DEBIT = 'transfer_debit';
    public const TYPE_TRANSFER_CREDIT = 'transfer_credit';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'wallet_id',
        'type',
        'amount',
        'balance_after',
        'related_transaction_id',
        'related_wallet_id',
        'idempotency_key',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'integer',
        'balance_after' => 'integer',
        'metadata' => 'array',
    ];

    /**
     * Get the wallet that owns this transaction.
     *
     * @return BelongsTo
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Get the related wallet (for transfers).
     *
     * @return BelongsTo
     */
    public function relatedWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'related_wallet_id');
    }

    /**
     * Get the related transaction (for double-entry).
     *
     * @return BelongsTo
     */
    public function relatedTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'related_transaction_id');
    }

    /**
     * Scope a query to filter by transaction type.
     *
     * @param Builder $query
     * @param string $type
     * @return Builder
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to filter by date range.
     *
     * @param Builder $query
     * @param string|null $dateFrom
     * @param string|null $dateTo
     * @return Builder
     */
    public function scopeDateRange(Builder $query, ?string $dateFrom = null, ?string $dateTo = null): Builder
    {
        if ($dateFrom) {
            $query->where('created_at', '>=', $dateFrom);
        }
        
        if ($dateTo) {
            $query->where('created_at', '<=', $dateTo);
        }
        
        return $query;
    }

    /**
     * Get amount in major units (dollars, euros, etc.).
     *
     * @return float
     */
    public function getAmountInMajorUnitsAttribute(): float
    {
        return $this->amount / 100;
    }

    /**
     * Get balance after in major units.
     *
     * @return float
     */
    public function getBalanceAfterInMajorUnitsAttribute(): float
    {
        return $this->balance_after / 100;
    }

    /**
     * Check if this is a transfer transaction.
     *
     * @return bool
     */
    public function isTransfer(): bool
    {
        return in_array($this->type, [
            self::TYPE_TRANSFER_DEBIT,
            self::TYPE_TRANSFER_CREDIT
        ]);
    }
}
