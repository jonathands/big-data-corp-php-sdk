<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Endpoints;

use BigDataCorp\SDK\Exceptions\ValidationException;
use BigDataCorp\SDK\Models\DTO\Person;
use BigDataCorp\SDK\Models\Response\PersonSearchResult;

class PessoasEndpoint extends AbstractEndpoint
{
    private const ENDPOINT = 'pessoas';

    private const ALLOWED_DATASETS = [
        'basic_data',
        'registration_data',
        'emails',
        'phones',
        'addresses',
        'vehicles',
        'financial_data',
        'legal_processes',
        'online_presence',
        'professional_data',
        'social_media',
        'academic_data',
        'business_relationships',
    ];

    public function search(array $criteria, array $datasets = ['basic_data']): PersonSearchResult
    {
        $this->validateSearchCriteria($criteria);
        $datasets = $this->validateDatasets($datasets);

        $query = $this->buildQuery($criteria, $datasets);

        $this->logger->info('Searching for people', [
            'criteria' => $this->sanitizeCriteriaForLog($criteria),
            'datasets' => $datasets,
        ]);

        $response = $this->httpClient->post(self::ENDPOINT, $query);

        return PersonSearchResult::fromArray($response);
    }

    public function getByCpf(string $cpf, array $datasets = ['basic_data']): Person
    {
        $cpf = $this->validateCpf($cpf);
        $datasets = $this->validateDatasets($datasets);

        $criteria = ['q' => "doc{{$cpf}}"];
        $result = $this->search($criteria, $datasets);

        $person = $result->getFirst();

        if ($person === null) {
            throw new ValidationException("Person with CPF {$this->formatCpf($cpf)} not found");
        }

        return $person;
    }

    public function getByEmail(string $email, array $datasets = ['basic_data']): PersonSearchResult
    {
        $email = $this->validateEmail($email);
        $datasets = $this->validateDatasets($datasets);

        $criteria = ['q' => "email{{$email}}"];

        return $this->search($criteria, $datasets);
    }

    public function getByPhone(string $phone, array $datasets = ['basic_data']): PersonSearchResult
    {
        $phone = $this->validatePhone($phone);
        $datasets = $this->validateDatasets($datasets);

        $criteria = ['q' => "phone{{$phone}}"];

        return $this->search($criteria, $datasets);
    }

    public function getByName(string $name, array $datasets = ['basic_data']): PersonSearchResult
    {
        if (empty(trim($name))) {
            throw new ValidationException('Name cannot be empty');
        }

        $datasets = $this->validateDatasets($datasets);

        $criteria = ['q' => "name{{$name}}"];

        return $this->search($criteria, $datasets);
    }

    public function searchAdvanced(array $criteria): PersonSearchResult
    {
        $this->validateAdvancedSearchCriteria($criteria);

        $query = [];

        if (isset($criteria['cpf'])) {
            $query['q'] = 'doc{' . $this->validateCpf($criteria['cpf']) . '}';
        } elseif (isset($criteria['name'])) {
            $query['q'] = 'name{' . $criteria['name'] . '}';
        } elseif (isset($criteria['email'])) {
            $query['q'] = 'email{' . $this->validateEmail($criteria['email']) . '}';
        } elseif (isset($criteria['phone'])) {
            $query['q'] = 'phone{' . $this->validatePhone($criteria['phone']) . '}';
        }

        if (isset($criteria['datasets'])) {
            $datasets = $this->validateDatasets($criteria['datasets']);
            $query['Datasets'] = implode(',', $datasets);
        }

        if (isset($criteria['limit'])) {
            $query['limit'] = min(100, max(1, (int) $criteria['limit']));
        }

        if (isset($criteria['offset'])) {
            $query['offset'] = max(0, (int) $criteria['offset']);
        }

        $response = $this->httpClient->post(self::ENDPOINT, $query);

        return PersonSearchResult::fromArray($response);
    }

    protected function getAllowedDatasets(): array
    {
        return self::ALLOWED_DATASETS;
    }

    private function validateSearchCriteria(array $criteria): void
    {
        if (empty($criteria)) {
            throw new ValidationException('Search criteria cannot be empty');
        }

        if (!isset($criteria['q']) && !isset($criteria['name']) && !isset($criteria['cpf']) && !isset($criteria['email'])) {
            throw new ValidationException('At least one search criterion must be provided (q, name, cpf, or email)');
        }

        if (isset($criteria['cpf'])) {
            $this->validateCpf($criteria['cpf']);
        }

        if (isset($criteria['email'])) {
            $this->validateEmail($criteria['email']);
        }
    }

    private function validateAdvancedSearchCriteria(array $criteria): void
    {
        $validKeys = ['cpf', 'name', 'email', 'phone', 'datasets', 'limit', 'offset'];
        $hasValidCriteria = false;

        foreach (['cpf', 'name', 'email', 'phone'] as $key) {
            if (isset($criteria[$key]) && !empty($criteria[$key])) {
                $hasValidCriteria = true;
                break;
            }
        }

        if (!$hasValidCriteria) {
            throw new ValidationException('At least one search criterion must be provided');
        }

        foreach ($criteria as $key => $value) {
            if (!in_array($key, $validKeys, true)) {
                throw new ValidationException("Invalid search criterion: {$key}");
            }
        }
    }

    private function validatePhone(string $phone): string
    {
        $cleanPhone = preg_replace('/\D/', '', $phone);

        if ($cleanPhone === null || strlen($cleanPhone) < 10 || strlen($cleanPhone) > 11) {
            throw new ValidationException('Phone must have 10 or 11 digits');
        }

        return $cleanPhone;
    }

    private function sanitizeCriteriaForLog(array $criteria): array
    {
        $sanitized = $criteria;

        if (isset($sanitized['cpf'])) {
            $sanitized['cpf'] = substr($sanitized['cpf'], 0, 3) . '***';
        }

        if (isset($sanitized['q']) && strpos($sanitized['q'], 'doc{') === 0) {
            $sanitized['q'] = 'doc{***}';
        }

        return $sanitized;
    }
}
