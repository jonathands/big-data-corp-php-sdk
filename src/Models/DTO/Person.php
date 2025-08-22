<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Models\DTO;

readonly class Person
{
    public function __construct(
        private ?string $cpf = null,
        private ?string $name = null,
        private ?string $birthDate = null,
        private ?string $gender = null,
        private ?string $motherName = null,
        private ?array $addresses = null,
        private ?array $phones = null,
        private ?array $emails = null,
        private ?array $vehicles = null,
        private ?array $financialData = null,
        private ?array $professionalData = null,
        private ?array $rawData = null
    ) {}

    public function __toString(): string
    {
        $parts = [];

        if ($this->name) {
            $parts[] = $this->name;
        }

        if ($this->cpf) {
            $parts[] = "CPF: {$this->getFormattedCpf()}";
        }

        if ($this->birthDate) {
            $parts[] = "Born: {$this->birthDate}";
        }

        return implode(' | ', $parts);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            cpf: $data['cpf'] ?? null,
            name: $data['name'] ?? $data['nome'] ?? null,
            birthDate: $data['birth_date'] ?? $data['data_nascimento'] ?? null,
            gender: $data['gender'] ?? $data['sexo'] ?? null,
            motherName: $data['mother_name'] ?? $data['nome_mae'] ?? null,
            addresses: $data['addresses'] ?? $data['enderecos'] ?? null,
            phones: $data['phones'] ?? $data['telefones'] ?? null,
            emails: $data['emails'] ?? null,
            vehicles: $data['vehicles'] ?? $data['veiculos'] ?? null,
            financialData: $data['financial_data'] ?? $data['dados_financeiros'] ?? null,
            professionalData: $data['professional_data'] ?? $data['dados_profissionais'] ?? null,
            rawData: $data
        );
    }

    public function getCpf(): ?string
    {
        return $this->cpf;
    }

    public function getFormattedCpf(): ?string
    {
        if ($this->cpf === null) {
            return null;
        }

        $cpf = preg_replace('/\D/', '', $this->cpf);
        if ($cpf === null) {
            return $this->cpf;
        }

        return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getBirthDate(): ?string
    {
        return $this->birthDate;
    }

    public function getBirthDateAsDateTime(): ?\DateTimeImmutable
    {
        if ($this->birthDate === null) {
            return null;
        }

        try {
            return new \DateTimeImmutable($this->birthDate);
        } catch (\Exception) {
            return null;
        }
    }

    public function getGender(): ?string
    {
        return $this->gender;
    }

    public function getMotherName(): ?string
    {
        return $this->motherName;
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

    public function getVehicles(): array
    {
        return $this->vehicles ?? [];
    }

    public function getFinancialData(): array
    {
        return $this->financialData ?? [];
    }

    public function getProfessionalData(): array
    {
        return $this->professionalData ?? [];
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

    public function hasVehicles(): bool
    {
        return !empty($this->vehicles);
    }

    public function hasFinancialData(): bool
    {
        return !empty($this->financialData);
    }

    public function hasProfessionalData(): bool
    {
        return !empty($this->professionalData);
    }

    public function getAge(): ?int
    {
        $birthDate = $this->getBirthDateAsDateTime();

        if ($birthDate === null) {
            return null;
        }

        $now = new \DateTimeImmutable();

        return $now->diff($birthDate)->y;
    }

    public function toArray(): array
    {
        return [
            'cpf' => $this->cpf,
            'name' => $this->name,
            'birth_date' => $this->birthDate,
            'gender' => $this->gender,
            'mother_name' => $this->motherName,
            'addresses' => $this->addresses,
            'phones' => $this->phones,
            'emails' => $this->emails,
            'vehicles' => $this->vehicles,
            'financial_data' => $this->financialData,
            'professional_data' => $this->professionalData,
        ];
    }
}
