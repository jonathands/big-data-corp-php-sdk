<?php

declare(strict_types=1);

namespace BigDataCorp\SDK\Endpoints;

use BigDataCorp\SDK\Exceptions\ValidationException;

class ViewsEndpoint extends AbstractEndpoint
{
    private const ENDPOINT = 'views';

    public function create(array $viewDefinition): array
    {
        $this->validateViewDefinition($viewDefinition);

        $this->logger->info('Creating new view', [
            'name' => $viewDefinition['name'],
            'datasets_count' => count($viewDefinition['datasets'] ?? []),
        ]);

        return $this->httpClient->post(self::ENDPOINT, $viewDefinition);
    }

    public function update(string $viewId, array $viewDefinition): array
    {
        $this->validateViewId($viewId);
        $this->validateViewDefinition($viewDefinition);

        $this->logger->info('Updating view', [
            'view_id' => $viewId,
            'name' => $viewDefinition['name'],
        ]);

        return $this->httpClient->put(self::ENDPOINT . "/{$viewId}", $viewDefinition);
    }

    public function delete(string $viewId): bool
    {
        $this->validateViewId($viewId);

        $this->logger->info('Deleting view', ['view_id' => $viewId]);

        $response = $this->httpClient->delete(self::ENDPOINT . "/{$viewId}");

        return $response['success'] ?? false;
    }

    public function get(string $viewId): array
    {
        $this->validateViewId($viewId);

        return $this->httpClient->get(self::ENDPOINT . "/{$viewId}");
    }

    public function list(): array
    {
        return $this->httpClient->get(self::ENDPOINT);
    }

    public function query(string $viewId, array $params = []): array
    {
        $this->validateViewId($viewId);

        $this->logger->info('Querying view', [
            'view_id' => $viewId,
            'params' => array_keys($params),
        ]);

        return $this->httpClient->post(self::ENDPOINT . "/{$viewId}/query", $params);
    }

    protected function getAllowedDatasets(): array
    {
        return [];
    }

    private function validateViewDefinition(array $definition): void
    {
        $this->validateRequired($definition, ['name', 'datasets']);

        if (empty($definition['datasets']) || !is_array($definition['datasets'])) {
            throw new ValidationException('View must include at least one dataset');
        }

        if (strlen($definition['name']) < 3) {
            throw new ValidationException('View name must be at least 3 characters long');
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $definition['name'])) {
            throw new ValidationException('View name can only contain letters, numbers, underscores, and hyphens');
        }
    }

    private function validateViewId(string $viewId): void
    {
        if (empty($viewId)) {
            throw new ValidationException('View ID cannot be empty');
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $viewId)) {
            throw new ValidationException('Invalid view ID format');
        }
    }
}
