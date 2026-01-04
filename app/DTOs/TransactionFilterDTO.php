<?php

namespace App\DTOs;

class TransactionFilterDTO
{
    /**
     * TransactionFilterDTO constructor.
     *
     * @param string|null $type
     * @param string|null $dateFrom
     * @param string|null $dateTo
     * @param int $page
     * @param int $perPage
     */
    public function __construct(
        public readonly ?string $type = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly int $page = 1,
        public readonly int $perPage = 15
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
            type: $data['type'] ?? null,
            dateFrom: $data['date_from'] ?? null,
            dateTo: $data['date_to'] ?? null,
            page: $data['page'] ?? 1,
            perPage: $data['per_page'] ?? 15
        );
    }

    /**
     * Convert DTO to array
     *
     * @return array
     */
    public function toArray(): array
    {
        return array_filter([
            'type' => $this->type,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'page' => $this->page,
            'per_page' => $this->perPage,
        ], fn($value) => $value !== null);
    }
}

