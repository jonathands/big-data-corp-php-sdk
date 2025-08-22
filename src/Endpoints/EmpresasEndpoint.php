<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Endpoints;

use BigDataCorp\SDK\Exceptions\ValidationException;
use BigDataCorp\SDK\Models\DTO\Company;
use BigDataCorp\SDK\Models\Response\CompanySearchResult;

class EmpresasEndpoint extends AbstractEndpoint
{
    private const ENDPOINT = 'empresas';

    private const ALLOWED_DATASETS = [
        'basic_data',
        'registration_data',
        'contact_information',
        'addresses',
        'financial_data',
        'legal_processes',
        'digital_presence',
        'ownership_structure',
        'certifications',
        'market_data',
        'compliance_data',
        'business_relationships',
    ];

    public function search(array $criteria, array $datasets = ['basic_data']): CompanySearchResult
    {
        $this->validateSearchCriteria($criteria);
        $datasets = $this->validateDatasets($datasets);

        $query = $this->buildQuery($criteria, $datasets);

        $this->logger->info('Searching for companies', [
            'criteria' => $this->sanitizeCriteriaForLog($criteria),
            'datasets' => $datasets,
        ]);

        $response = $this->httpClient->post(self::ENDPOINT, $query);

        return CompanySearchResult::fromArray($response);
    }

    public function getByCnpj(string $cnpj, array $datasets = ['basic_data']): Company
    {
        $cnpj = $this->validateCnpj($cnpj);
        $datasets = $this->validateDatasets($datasets);

        $criteria = ['q' => "doc{{$cnpj}}"];
        $result = $this->search($criteria, $datasets);

        $company = $result->getFirst();

        if ($company === null) {
            throw new ValidationException("Company with CNPJ {$this->formatCnpj($cnpj)} not found");
        }

        return $company;
    }

    public function getByName(string $name, array $datasets = ['basic_data']): CompanySearchResult
    {
        if (empty(trim($name))) {
            throw new ValidationException('Company name cannot be empty');
        }

        $datasets = $this->validateDatasets($datasets);

        $criteria = ['q' => "name{{$name}}"];

        return $this->search($criteria, $datasets);
    }

    public function getByTradeName(string $tradeName, array $datasets = ['basic_data']): CompanySearchResult
    {
        if (empty(trim($tradeName))) {
            throw new ValidationException('Trade name cannot be empty');
        }

        $datasets = $this->validateDatasets($datasets);

        $criteria = ['q' => "trade_name{{$tradeName}}"];

        return $this->search($criteria, $datasets);
    }

    public function getRelated(string $cnpj): array
    {
        $cnpj = $this->validateCnpj($cnpj);

        $this->logger->info('Getting related companies', [
            'cnpj' => $this->formatCnpj($cnpj),
        ]);

        return $this->httpClient->get(self::ENDPOINT . '/related', [
            'cnpj' => $cnpj,
        ]);
    }

    public function getPartners(string $cnpj): array
    {
        $cnpj = $this->validateCnpj($cnpj);

        $this->logger->info('Getting company partners', [
            'cnpj' => $this->formatCnpj($cnpj),
        ]);

        return $this->httpClient->get(self::ENDPOINT . '/partners', [
            'cnpj' => $cnpj,
        ]);
    }

    public function searchAdvanced(array $criteria): CompanySearchResult
    {
        $this->validateAdvancedSearchCriteria($criteria);

        $query = [];

        if (isset($criteria['cnpj'])) {
            $query['q'] = 'doc{' . $this->validateCnpj($criteria['cnpj']) . '}';
        } elseif (isset($criteria['name'])) {
            $query['q'] = 'name{' . $criteria['name'] . '}';
        } elseif (isset($criteria['trade_name'])) {
            $query['q'] = 'trade_name{' . $criteria['trade_name'] . '}';
        }

        if (isset($criteria['status'])) {
            $query['status'] = $criteria['status'];
        }

        if (isset($criteria['legal_nature'])) {
            $query['legal_nature'] = $criteria['legal_nature'];
        }

        if (isset($criteria['city'])) {
            $query['city'] = $criteria['city'];
        }

        if (isset($criteria['state'])) {
            $query['state'] = $criteria['state'];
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

        return CompanySearchResult::fromArray($response);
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

        if (!isset($criteria['q']) && !isset($criteria['name']) && !isset($criteria['cnpj'])) {
            throw new ValidationException('At least one search criterion must be provided (q, name, or cnpj)');
        }

        if (isset($criteria['cnpj'])) {
            $this->validateCnpj($criteria['cnpj']);
        }
    }

    private function validateAdvancedSearchCriteria(array $criteria): void
    {
        $validKeys = [
            'cnpj', 'name', 'trade_name', 'status', 'legal_nature',
            'city', 'state', 'datasets', 'limit', 'offset',
        ];
        $hasValidCriteria = false;

        foreach (['cnpj', 'name', 'trade_name'] as $key) {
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

    private function sanitizeCriteriaForLog(array $criteria): array
    {
        $sanitized = $criteria;

        if (isset($sanitized['cnpj'])) {
            $sanitized['cnpj'] = substr($sanitized['cnpj'], 0, 2) . '***';
        }

        if (isset($sanitized['q']) && strpos($sanitized['q'], 'doc{') === 0) {
            $sanitized['q'] = 'doc{***}';
        }

        return $sanitized;
    }
}
