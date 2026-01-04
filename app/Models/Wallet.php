<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Wallet extends BaseModel
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'owner_name',
        'currency',
        'balance',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'balance' => 'integer',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array<string>
     */
    protected $hidden = [];

    /**
     * Get all transactions for this wallet.
     *
     * @return HasMany
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Scope a query to filter by currency.
     *
     * @param Builder $query
     * @param string $currency
     * @return Builder
     */
    public function scopeByCurrency(Builder $query, string $currency): Builder
    {
        return $query->where('currency', $currency);
    }

    /**
     * Scope a query to filter by owner name.
     *
     * @param Builder $query
     * @param string $ownerName
     * @return Builder
     */
    public function scopeByOwner(Builder $query, string $ownerName): Builder
    {
        return $query->where('owner_name', 'like', "%{$ownerName}%");
    }

    /**
     * Get balance in major units (dollars, euros, etc.).
     *
     * @return float
     */
    public function getBalanceInMajorUnitsAttribute(): float
    {
        return $this->balance / 100;
    }

    /**
     * Get balance formatted with currency.
     *
     * @return string
     */
    public function getFormattedBalanceAttribute(): string
    {
        return number_format($this->balance_in_major_units, 2) . ' ' . $this->currency;
    }
}
