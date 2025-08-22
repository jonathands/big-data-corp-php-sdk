<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Models\Response;

use BigDataCorp\SDK\Models\DTO\Company;

readonly class CompanySearchResult
{
    public function __construct(
        private array $data,
        private ?array $meta = null,
        private ?array $pagination = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            data: $data['data'] ?? [],
            meta: $data['meta'] ?? null,
            pagination: $data['pagination'] ?? null
        );
    }

    public function getData(): array
    {
        return array_map(fn (array $item) => Company::fromArray($item), $this->data);
    }

    public function getRawData(): array
    {
        return $this->data;
    }

    public function getMeta(): ?array
    {
        return $this->meta;
    }

    public function getPagination(): ?array
    {
        return $this->pagination;
    }

    public function hasData(): bool
    {
        return !empty($this->data);
    }

    public function getCount(): int
    {
        return count($this->data);
    }

    public function getFirst(): ?Company
    {
        if (empty($this->data)) {
            return null;
        }

        return Company::fromArray($this->data[0]);
    }

    public function toArray(): array
    {
        return [
            'data' => $this->data,
            'meta' => $this->meta,
            'pagination' => $this->pagination,
        ];
    }
}
