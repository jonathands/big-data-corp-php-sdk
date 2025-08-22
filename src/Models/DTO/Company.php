<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Models\DTO;

readonly class Company
{
    public function __construct(
        private ?string $cnpj = null,
        private ?string $name = null,
        private ?string $tradeName = null,
        private ?string $foundationDate = null,
        private ?string $legalNature = null,
        private ?string $mainActivity = null,
        private ?string $status = null,
        private ?array $addresses = null,
        private ?array $phones = null,
        private ?array $emails = null,
        private ?array $partners = null,
        private ?array $financialData = null,
        private ?array $legalProcesses = null,
        private ?array $rawData = null
    ) {}

    public function __toString(): string
    {
        $parts = [];

        if ($this->getDisplayName()) {
            $parts[] = $this->getDisplayName();
        }

        if ($this->cnpj) {
            $parts[] = "CNPJ: {$this->getFormattedCnpj()}";
        }

        if ($this->status) {
            $parts[] = "Status: {$this->status}";
        }

        return implode(' | ', $parts);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            cnpj: $data['cnpj'] ?? null,
            name: $data['name'] ?? $data['razao_social'] ?? null,
            tradeName: $data['trade_name'] ?? $data['nome_fantasia'] ?? null,
            foundationDate: $data['foundation_date'] ?? $data['data_abertura'] ?? null,
            legalNature: $data['legal_nature'] ?? $data['natureza_juridica'] ?? null,
            mainActivity: $data['main_activity'] ?? $data['atividade_principal'] ?? null,
            status: $data['status'] ?? $data['situacao'] ?? null,
            addresses: $data['addresses'] ?? $data['enderecos'] ?? null,
            phones: $data['phones'] ?? $data['telefones'] ?? null,
            emails: $data['emails'] ?? null,
            partners: $data['partners'] ?? $data['socios'] ?? null,
            financialData: $data['financial_data'] ?? $data['dados_financeiros'] ?? null,
            legalProcesses: $data['legal_processes'] ?? $data['processos_judiciais'] ?? null,
            rawData: $data
        );
    }

    public function getCnpj(): ?string
    {
        return $this->cnpj;
    }

    public function getFormattedCnpj(): ?string
    {
        if ($this->cnpj === null) {
            return null;
        }

        $cnpj = preg_replace('/\D/', '', $this->cnpj);
        if ($cnpj === null) {
            return $this->cnpj;
        }

        return substr($cnpj, 0, 2) . '.' . substr($cnpj, 2, 3) . '.' . substr($cnpj, 5, 3) . '/'
               . substr($cnpj, 8, 4) . '-' . substr($cnpj, 12, 2);
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getTradeName(): ?string
    {
        return $this->tradeName;
    }

    public function getDisplayName(): string
    {
        return $this->tradeName ?? $this->name ?? 'Unknown Company';
    }

    public function getFoundationDate(): ?string
    {
        return $this->foundationDate;
    }

    public function getFoundationDateAsDateTime(): ?\DateTimeImmutable
    {
        if ($this->foundationDate === null) {
            return null;
        }

        try {
            return new \DateTimeImmutable($this->foundationDate);
        } catch (\Exception) {
            return null;
        }
    }

    public function getLegalNature(): ?string
    {
        return $this->legalNature;
    }

    public function getMainActivity(): ?string
    {
        return $this->mainActivity;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return strtolower($this->status ?? '') === 'ativa';
    }

    public function getAddresses(): array
    {
        return $this->addresses ?? [];
    }

    public function getPhones(): array
    {
        return $this->phones ?? [];
    }

    public function getEmails(): array
    {
        return $this->emails ?? [];
    }

    public function getPartners(): array
    {
        return $this->partners ?? [];
    }

    public function getFinancialData(): array
    {
        return $this->financialData ?? [];
    }

    public function getLegalProcesses(): array
    {
        return $this->legalProcesses ?? [];
    }

    public function getRawData(): array
    {
        return $this->rawData ?? [];
    }

    public function hasAddresses(): bool
    {
        return !empty($this->addresses);
    }

    public function hasPhones(): bool
    {
        return !empty($this->phones);
    }

    public function hasEmails(): bool
    {
        return !empty($this->emails);
    }

    public function hasPartners(): bool
    {
        return !empty($this->partners);
    }

    public function hasFinancialData(): bool
    {
        return !empty($this->financialData);
    }

    public function hasLegalProcesses(): bool
    {
        return !empty($this->legalProcesses);
    }

    public function getAge(): ?int
    {
        $foundationDate = $this->getFoundationDateAsDateTime();

        if ($foundationDate === null) {
            return null;
        }

        $now = new \DateTimeImmutable();

        return $now->diff($foundationDate)->y;
    }

    public function toArray(): array
    {
        return [
            'cnpj' => $this->cnpj,
            'name' => $this->name,
            'trade_name' => $this->tradeName,
            'foundation_date' => $this->foundationDate,
            'legal_nature' => $this->legalNature,
            'main_activity' => $this->mainActivity,
            'status' => $this->status,
            'addresses' => $this->addresses,
            'phones' => $this->phones,
            'emails' => $this->emails,
            'partners' => $this->partners,
            'financial_data' => $this->financialData,
            'legal_processes' => $this->legalProcesses,
        ];
    }
}
