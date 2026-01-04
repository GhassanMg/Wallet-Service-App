<?php

namespace App\ValueObjects;

use App\Exceptions\WalletExceptions\InvalidAmountException;

class Money
{
    /**
     * Amount in minor units (cents)
     *
     * @var int
     */
    private int $amount;

    /**
     * Money constructor.
     *
     * @param int $minorUnits Amount in minor units (cents)
     * @throws InvalidAmountException
     */
    private function __construct(int $minorUnits)
    {
        if ($minorUnits < 0) {
            throw new InvalidAmountException('Amount cannot be negative.');
        }

        $this->amount = $minorUnits;
    }

    /**
     * Create Money from minor units (cents)
     *
     * @param int $cents
     * @return self
     * @throws InvalidAmountException
     */
    public static function fromMinorUnits(int $cents): self
    {
        return new self($cents);
    }

    /**
     * Create Money from major units (dollars, euros, etc.)
     *
     * @param float $units
     * @return self
     * @throws InvalidAmountException
     */
    public static function fromMajorUnits(float $units): self
    {
        // Convert to cents and round to avoid floating point issues
        $cents = (int) round($units * 100);
        return new self($cents);
    }

    /**
     * Get amount in minor units (cents)
     *
     * @return int
     */
    public function toMinorUnits(): int
    {
        return $this->amount;
    }

    /**
     * Get amount in major units (dollars, euros, etc.)
     *
     * @return float
     */
    public function toMajorUnits(): float
    {
        return $this->amount / 100;
    }

    /**
     * Add another Money amount
     *
     * @param Money $money
     * @return self
     * @throws InvalidAmountException
     */
    public function add(Money $money): self
    {
        return new self($this->amount + $money->amount);
    }

    /**
     * Subtract another Money amount
     *
     * @param Money $money
     * @return self
     * @throws InvalidAmountException
     */
    public function subtract(Money $money): self
    {
        return new self($this->amount - $money->amount);
    }

    /**
     * Multiply by a factor
     *
     * @param int|float $factor
     * @return self
     * @throws InvalidAmountException
     */
    public function multiply($factor): self
    {
        $result = (int) round($this->amount * $factor);
        return new self($result);
    }

    /**
     * Check if this amount is greater than another
     *
     * @param Money $money
     * @return bool
     */
    public function greaterThan(Money $money): bool
    {
        return $this->amount > $money->amount;
    }

    /**
     * Check if this amount is greater than or equal to another
     *
     * @param Money $money
     * @return bool
     */
    public function greaterThanOrEqual(Money $money): bool
    {
        return $this->amount >= $money->amount;
    }

    /**
     * Check if this amount is less than another
     *
     * @param Money $money
     * @return bool
     */
    public function lessThan(Money $money): bool
    {
        return $this->amount < $money->amount;
    }

    /**
     * Check if this amount equals another
     *
     * @param Money $money
     * @return bool
     */
    public function equals(Money $money): bool
    {
        return $this->amount === $money->amount;
    }

    /**
     * Check if amount is zero
     *
     * @return bool
     */
    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    /**
     * Check if amount is positive
     *
     * @return bool
     */
    public function isPositive(): bool
    {
        return $this->amount > 0;
    }

    /**
     * Validate that amount is positive and non-zero
     *
     * @return void
     * @throws InvalidAmountException
     */
    public function validateForTransaction(): void
    {
        if ($this->amount <= 0) {
            throw new InvalidAmountException('Transaction amount must be greater than zero.');
        }
    }

    /**
     * Get formatted amount with currency
     *
     * @param string $currency
     * @param int $decimals
     * @return string
     */
    public function format(string $currency = '', int $decimals = 2): string
    {
        $formatted = number_format($this->toMajorUnits(), $decimals);
        return $currency ? "{$formatted} {$currency}" : $formatted;
    }

    /**
     * Convert to string representation
     *
     * @return string
     */
    public function __toString(): string
    {
        return (string) $this->amount;
    }
}

