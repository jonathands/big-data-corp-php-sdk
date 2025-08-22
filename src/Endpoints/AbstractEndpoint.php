<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Endpoints;

use BigDataCorp\SDK\Client\HttpClient;
use BigDataCorp\SDK\Exceptions\ValidationException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

abstract class AbstractEndpoint
{
    public function __construct(
        protected readonly HttpClient $httpClient,
        protected readonly LoggerInterface $logger = new NullLogger()
    ) {}

    protected function validateRequired(array $data, array $required): void
    {
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                throw new ValidationException("Required field '{$field}' is missing or empty");
            }
        }
    }

    protected function validateCpf(string $cpf): string
    {
        $cleanCpf = preg_replace('/\D/', '', $cpf);

        if ($cleanCpf === null || strlen($cleanCpf) !== 11) {
            throw new ValidationException('CPF must have 11 digits');
        }

        if (preg_match('/(\d)\1{10}/', $cleanCpf)) {
            throw new ValidationException('Invalid CPF: all digits are the same');
        }

        if (!$this->isValidCpf($cleanCpf)) {
            throw new ValidationException('Invalid CPF checksum');
        }

        return $cleanCpf;
    }

    protected function validateCnpj(string $cnpj): string
    {
        $cleanCnpj = preg_replace('/\D/', '', $cnpj);

        if ($cleanCnpj === null || strlen($cleanCnpj) !== 14) {
            throw new ValidationException('CNPJ must have 14 digits');
        }

        if (preg_match('/(\d)\1{13}/', $cleanCnpj)) {
            throw new ValidationException('Invalid CNPJ: all digits are the same');
        }

        if (!$this->isValidCnpj($cleanCnpj)) {
            throw new ValidationException('Invalid CNPJ checksum');
        }

        return $cleanCnpj;
    }

    protected function validateEmail(string $email): string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('Invalid email format');
        }

        return $email;
    }

    protected function validateDatasets(array $datasets): array
    {
        if (empty($datasets)) {
            throw new ValidationException('At least one dataset must be specified');
        }

        $allowedDatasets = $this->getAllowedDatasets();

        foreach ($datasets as $dataset) {
            if (!in_array($dataset, $allowedDatasets, true)) {
                throw new ValidationException(
                    "Invalid dataset '{$dataset}'. Allowed datasets: " . implode(', ', $allowedDatasets)
                );
            }
        }

        return $datasets;
    }

    protected function buildQuery(array $criteria, array $datasets = []): array
    {
        $query = [];

        if (isset($criteria['q'])) {
            $query['q'] = $criteria['q'];
        }

        if (!empty($datasets)) {
            $query['Datasets'] = implode(',', $datasets);
        }

        foreach ($criteria as $key => $value) {
            if ($key !== 'q' && $value !== null && $value !== '') {
                $query[$key] = $value;
            }
        }

        return $query;
    }

    protected function formatCpf(string $cpf): string
    {
        $cleanCpf = preg_replace('/\D/', '', $cpf);
        if ($cleanCpf === null) {
            return $cpf;
        }

        return substr($cleanCpf, 0, 3) . '.' . substr($cleanCpf, 3, 3) . '.' . substr($cleanCpf, 6, 3) . '-' . substr($cleanCpf, 9, 2);
    }

    protected function formatCnpj(string $cnpj): string
    {
        $cleanCnpj = preg_replace('/\D/', '', $cnpj);
        if ($cleanCnpj === null) {
            return $cnpj;
        }

        return substr($cleanCnpj, 0, 2) . '.' . substr($cleanCnpj, 2, 3) . '.' . substr($cleanCnpj, 5, 3) . '/'
               . substr($cleanCnpj, 8, 4) . '-' . substr($cleanCnpj, 12, 2);
    }

    abstract protected function getAllowedDatasets(): array;

    private function isValidCpf(string $cpf): bool
    {
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $cpf[$i] * (10 - $i);
        }
        $remainder = $sum % 11;
        $digit1 = $remainder < 2 ? 0 : 11 - $remainder;

        if ((int) $cpf[9] !== $digit1) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += (int) $cpf[$i] * (11 - $i);
        }
        $remainder = $sum % 11;
        $digit2 = $remainder < 2 ? 0 : 11 - $remainder;

        return (int) $cpf[10] === $digit2;
    }

    private function isValidCnpj(string $cnpj): bool
    {
        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $cnpj[$i] * $weights1[$i];
        }
        $remainder = $sum % 11;
        $digit1 = $remainder < 2 ? 0 : 11 - $remainder;

        if ((int) $cnpj[12] !== $digit1) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += (int) $cnpj[$i] * $weights2[$i];
        }
        $remainder = $sum % 11;
        $digit2 = $remainder < 2 ? 0 : 11 - $remainder;

        return (int) $cnpj[13] === $digit2;
    }
}
